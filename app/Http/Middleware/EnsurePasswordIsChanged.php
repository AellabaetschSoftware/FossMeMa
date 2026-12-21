<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users whose password was set by an administrator can only change their password until they did.
 */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs('profile.edit', 'password.update', 'logout', 'licenses')) {
            return redirect()->route('profile.edit')
                ->with('warning', 'Bitte vergeben Sie ein neues Passwort, bevor Sie weiterarbeiten.');
        }

        return $next($request);
    }
}
