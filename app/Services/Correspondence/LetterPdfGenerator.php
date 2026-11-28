<?php

namespace App\Services\Correspondence;

use App\Enums\RecipientStatus;
use App\Models\Club;
use App\Models\CorrespondenceLog;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Creates the bulk letter of a correspondence entry as one PDF (a page per recipient).
 */
class LetterPdfGenerator
{
    public function __construct(private readonly PlaceholderResolver $placeholders) {}

    /**
     * Generate the bulk letter as PDF (all recipients in one document).
     *
     * @return array{path: string, sent: int, failed: int}
     */
    public function generate(CorrespondenceLog $log): array
    {
        $log->loadRecipientData();

        $pages = [];
        $results = ['sent' => 0, 'failed' => 0];

        foreach ($log->recipients as $recipient) {
            if ($recipient->member) {
                $pages[] = [
                    'member' => $recipient->member,
                    'content' => $this->placeholders->replace((string) $log->body_snapshot, $recipient->member),
                    'subject' => $log->subject ? $this->placeholders->replace($log->subject, $recipient->member, html: false) : null,
                ];
                $recipient->update([
                    'status' => RecipientStatus::Sent,
                    'sent_at' => now(),
                ]);
                $results['sent']++;
            } else {
                $recipient->update([
                    'status' => RecipientStatus::Failed,
                    'error_message' => 'Mitglied nicht gefunden.',
                ]);
                $results['failed']++;
            }
        }

        $club = Club::instance();

        File::ensureDirectoryExists((string) config('dompdf.options.chroot'));

        $pdf = Pdf::loadView('correspondence.pdf-letter', [
            'pages' => $pages,
            'club' => $club,
            'date' => Carbon::now()->format('d.m.Y'),
            'layout' => [
                'margin_top' => (int) Setting::get('template', 'letter_margin_top', 25),
                'margin_right' => (int) Setting::get('template', 'letter_margin_right', 20),
                'margin_bottom' => (int) Setting::get('template', 'letter_margin_bottom', 20),
                'margin_left' => (int) Setting::get('template', 'letter_margin_left', 25),
                'font_size' => (int) Setting::get('template', 'letter_font_size', 11),
            ],
        ]);

        $pdf->setPaper(strtolower((string) Setting::get('template', 'letter_paper_format', 'A4')));

        $fileName = 'Serienbrief_'.Carbon::now()->format('Y-m-d_His').'.pdf';
        $path = 'correspondence/'.$fileName;

        Storage::disk('local')->put($path, $pdf->output());

        $results['path'] = $path;

        return $results;
    }
}
