<?php

namespace App\Http\Controllers;

use App\Models\CorrespondenceLog;
use App\Models\Department;
use App\Models\Member;
use App\Models\Template;
use App\Services\CorrespondenceService;
use App\Services\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CorrespondenceController extends Controller
{
    public function __construct(
        private readonly CorrespondenceService $correspondenceService
    ) {}

    public function index(Request $request): View
    {
        $query = CorrespondenceLog::with(['template', 'sender']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('correspondence.index', compact('logs'));
    }

    public function create(Request $request): View
    {
        $templates = Template::active()->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        // Vorausgewaehlte Mitglieder (z.B. von Mitgliederliste)
        $preselectedMemberIds = $request->input('member_ids', []);

        $members = Member::where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        return view('correspondence.create', compact('templates', 'departments', 'members', 'preselectedMemberIds'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:email,letter',
            'template_id' => 'nullable|exists:templates,id',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'exists:members,id',
        ]);

        $sanitizedBody = HtmlSanitizer::sanitize($validated['body']);

        $log = $this->correspondenceService->createCorrespondence(
            type: $validated['type'],
            templateId: $validated['template_id'] ?? null,
            subject: $validated['subject'],
            body: $sanitizedBody,
            memberIds: $validated['member_ids'],
            userId: auth()->id()
        );

        return redirect()->route('correspondence.show', $log)
            ->with('success', 'Korrespondenz wurde erstellt. Bitte pruefen und versenden.');
    }

    public function show(CorrespondenceLog $correspondence): View
    {
        $correspondence->load(['template', 'sender', 'recipients.member']);

        return view('correspondence.show', compact('correspondence'));
    }

    /**
     * Vorschau: Platzhalter fuer ein Mitglied ersetzen.
     */
    public function preview(Request $request): View
    {
        $validated = $request->validate([
            'body' => 'required|string',
            'subject' => 'nullable|string',
            'member_id' => 'required|exists:members,id',
        ]);

        $member = Member::with(['activeDepartments', 'activePaymentDetail'])->findOrFail($validated['member_id']);
        $previewBody = $this->correspondenceService->preview($validated['body'], $member);
        $previewSubject = $validated['subject']
            ? $this->correspondenceService->preview($validated['subject'], $member)
            : null;

        return view('correspondence.preview', compact('previewBody', 'previewSubject', 'member'));
    }

    /**
     * Serienbrief als PDF generieren und versenden/herunterladen.
     */
    public function send(CorrespondenceLog $correspondence): RedirectResponse
    {
        if ($correspondence->status !== 'draft') {
            return redirect()->route('correspondence.show', $correspondence)
                ->with('error', 'Diese Korrespondenz wurde bereits verarbeitet.');
        }

        $correspondence->update(['status' => 'processing']);

        try {
            if ($correspondence->type === 'letter') {
                // PDF generieren (markiert Empfaenger einzeln als sent/failed)
                $results = $this->correspondenceService->generateLetterPdf($correspondence);

                $status = match (true) {
                    $results['failed'] === 0 => 'sent',
                    $results['sent'] === 0 => 'failed',
                    default => 'partially_sent',
                };

                $correspondence->update([
                    'status' => $status,
                    'sent_at' => now(),
                    'pdf_file_path' => $results['path'],
                ]);

                $message = 'Serienbrief wurde als PDF erstellt. Sie koennen ihn jetzt herunterladen.';
                if ($results['failed'] > 0) {
                    $message .= " {$results['failed']} Empfaenger konnten nicht verarbeitet werden.";
                }

                return redirect()->route('correspondence.show', $correspondence)
                    ->with($results['failed'] > 0 ? 'warning' : 'success', $message);
            }

            // E-Mail versenden
            $results = $this->correspondenceService->sendEmails($correspondence);

            $status = match (true) {
                $results['failed'] === 0 => 'sent',
                $results['sent'] === 0 => 'failed',
                default => 'partially_sent',
            };

            $correspondence->update([
                'status' => $status,
                'sent_at' => now(),
            ]);

            $message = "{$results['sent']} E-Mail(s) versendet.";
            if ($results['failed'] > 0) {
                $message .= " {$results['failed']} fehlgeschlagen.";
            }

            return redirect()->route('correspondence.show', $correspondence)
                ->with($results['failed'] > 0 ? 'warning' : 'success', $message);
        } catch (\Throwable $e) {
            $correspondence->update(['status' => 'failed']);

            return redirect()->route('correspondence.show', $correspondence)
                ->with('error', 'Fehler beim Versenden: '.$e->getMessage());
        }
    }

    /**
     * Serienbrief-PDF herunterladen.
     */
    public function downloadPdf(CorrespondenceLog $correspondence): BinaryFileResponse|RedirectResponse
    {
        if (! $correspondence->pdf_file_path || ! Storage::disk('local')->exists($correspondence->pdf_file_path)) {
            return redirect()->route('correspondence.show', $correspondence)
                ->with('error', 'PDF-Datei nicht gefunden.');
        }

        $fullPath = Storage::disk('local')->path($correspondence->pdf_file_path);

        return response()->download($fullPath, basename($correspondence->pdf_file_path));
    }

    /**
     * Vorlage als JSON laden (AJAX fuer Editor).
     */
    public function loadTemplate(Template $template): JsonResponse
    {
        return response()->json([
            'subject' => $template->subject,
            'body' => $template->body,
            'type' => $template->type,
        ]);
    }
}
