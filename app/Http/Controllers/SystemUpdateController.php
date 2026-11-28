<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUploadRequest;
use App\Update\ExitHandler;
use App\Update\UpdateException;
use App\Update\UpdateRequirements;
use App\Update\UpdateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemUpdateController extends Controller
{
    public function __construct(
        private readonly UpdateService $updates,
        private readonly UpdateRequirements $requirements,
    ) {}

    public function index(): View
    {
        return view('system-update.index', [
            'version' => $this->updates->installedVersion(),
            'checks' => $this->requirements->check(),
            'passes' => $this->requirements->passes(),
            'rolledBack' => $this->updates->takeResult(),
        ]);
    }

    public function upload(UpdateUploadRequest $request): RedirectResponse
    {
        if (! $this->requirements->passes()) {
            return redirect()->route('system-update.index')->with('error', 'Die Voraussetzungen für ein Update per Upload sind nicht erfüllt.');
        }

        // Unpacking and hashing thousands of files can take a while on slow hosting
        @set_time_limit(300);

        try {
            $candidate = $this->updates->prepare($request->file('package')?->getRealPath() ?: '');
        } catch (UpdateException $e) {
            return redirect()->route('system-update.index')->with('error', $e->getMessage());
        }

        return redirect()->route('system-update.preview', $candidate->id);
    }

    public function preview(string $id): View|RedirectResponse
    {
        $candidate = $this->updates->candidate($id);

        if (! $candidate) {
            return redirect()->route('system-update.index')->with('error', 'Das Update-Paket wurde nicht gefunden. Bitte laden Sie es erneut hoch.');
        }

        return view('system-update.preview', ['candidate' => $candidate]);
    }

    public function apply(Request $request, string $id, ExitHandler $exit): RedirectResponse
    {
        $request->validate(['backup_confirmed' => 'accepted'], [], ['backup_confirmed' => 'Bestätigung der Datenbanksicherung']);

        @set_time_limit(300);

        try {
            $this->updates->apply($id, $exit);
        } catch (UpdateException $e) {
            return redirect()->route('system-update.index')->with('error', $e->getMessage());
        }

        // Only reached when the exit handler does not end the request (tests)
        return redirect()->route('update.finish');
    }

    public function discard(string $id): RedirectResponse
    {
        $this->updates->discard($id);

        return redirect()->route('system-update.index')->with('success', 'Das Update-Paket wurde verworfen.');
    }

    public function finishForm(): View|RedirectResponse
    {
        if (! $this->updates->pending()) {
            return redirect()->route('dashboard');
        }

        return view('system-update.finish', [
            'from' => $this->updates->installedVersion(),
            'to' => $this->updates->codeVersion(),
        ]);
    }

    public function finish(ExitHandler $exit): RedirectResponse
    {
        if (! $this->updates->pending()) {
            return redirect()->route('dashboard');
        }

        @set_time_limit(300);

        try {
            $this->updates->finish($exit, route('system-update.index'));
        } catch (UpdateException $e) {
            return redirect()->route('update.finish')->with('error', $e->getMessage());
        }

        return redirect()->route('dashboard')->with('success', 'Die Anwendung wurde auf Version '.$this->updates->codeVersion().' aktualisiert.');
    }
}
