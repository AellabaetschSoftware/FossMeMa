<?php

namespace App\Http\Controllers;

use App\Release\LicenseInventory;
use Illuminate\View\View;

class LicenseController extends Controller
{
    public function index(): View
    {
        $page = LicenseInventory::forPage(base_path());

        $lgpl = collect($page['components'])
            ->filter(fn (array $component): bool => collect($component['licenses'])->contains(fn (string $license): bool => str_contains(strtoupper($license), 'LGPL')))
            ->pluck('name')
            ->all();

        return view('licenses.index', [
            'complete' => $page['complete'],
            'components' => $page['components'],
            'lgpl' => $lgpl,
        ]);
    }
}
