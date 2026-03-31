<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    /**
     * Dokument hochladen (fuer ein Mitglied).
     */
    public function store(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,gif,zip', // Max 10 MB
            'description' => 'nullable|string|max:500',
        ]);

        $file = $request->file('file');
        $path = $file->store('documents/members/'.$member->id, 'local');

        $member->documents()->create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'description' => $validated['description'],
            'uploaded_by' => auth()->id(),
        ]);

        return redirect()->route('members.show', $member)
            ->with('success', 'Dokument wurde hochgeladen.');
    }

    /**
     * Dokument herunterladen.
     */
    public function download(Document $document): BinaryFileResponse|RedirectResponse
    {
        if (! Storage::disk('local')->exists($document->file_path)) {
            return redirect()->back()
                ->with('error', 'Datei nicht gefunden.');
        }

        $fullPath = Storage::disk('local')->path($document->file_path);

        return response()->download($fullPath, $document->file_name);
    }

    /**
     * Dokument loeschen.
     */
    public function destroy(Document $document): RedirectResponse
    {
        $member = $document->documentable;

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        if ($member) {
            return redirect()->route('members.show', $member)
                ->with('success', 'Dokument wurde geloescht.');
        }

        return redirect()->route('members.index')
            ->with('success', 'Dokument wurde geloescht.');
    }
}
