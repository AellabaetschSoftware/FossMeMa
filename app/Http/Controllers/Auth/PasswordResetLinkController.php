<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Deactivated accounts get no link. The answer is always the same, so nobody can find out
        // which e-mail addresses have an account (also not through the "throttled" answer).
        Password::sendResetLink([
            'email' => $request->input('email'),
            'is_active' => true,
        ]);

        return back()->with('status', __('passwords.sent_generic'));
    }
}
