<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DarkModeController extends Controller
{
    public function toggle(Request $request): RedirectResponse
    {
        $user = $this->actor($request);
        $user->dark_mode = ! $user->dark_mode;
        $user->save();

        return redirect()->back();
    }
}
