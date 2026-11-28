<?php

namespace App\Http\Controllers;

use App\Installer\Requirements;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InstallController extends Controller
{
    public function requirements(Requirements $requirements): View
    {
        return view('install.requirements', [
            'checks' => $requirements->check(),
            'passes' => $requirements->passes(),
        ]);
    }

    public function acceptRequirements(Requirements $requirements): RedirectResponse
    {
        if (! $requirements->passes()) {
            return redirect()->route('install.index');
        }

        return redirect()->route('install.database');
    }

    public function database(): View
    {
        return view('install.database');
    }
}
