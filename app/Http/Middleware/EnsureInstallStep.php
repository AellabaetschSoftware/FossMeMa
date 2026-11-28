<?php

namespace App\Http\Middleware;

use App\Installer\Steps;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A wizard step can only be opened while it is the current one; everything else leads to the current step.
 * The database step may also be repeated while the club data is still missing (resuming after an interruption).
 */
class EnsureInstallStep
{
    public function handle(Request $request, Closure $next, string $step): Response
    {
        $current = Steps::current();

        $allowed = $step === $current || ($step === 'database' && $current === 'club');

        if (! $allowed) {
            return redirect()->route('install.'.$current);
        }

        return $next($request);
    }
}
