<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class InstallerLayout extends Component
{
    public function __construct(public string $current = 'requirements') {}

    public function render(): View
    {
        return view('layouts.installer');
    }
}
