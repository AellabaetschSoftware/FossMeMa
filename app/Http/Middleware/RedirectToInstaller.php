<?php

namespace App\Http\Middleware;

use App\Support\Installation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Until the setup wizard has finished every page leads to it; afterwards the wizard itself is gone (404).
 */
class RedirectToInstaller
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('installer.enabled')) {
            return $next($request);
        }

        $installed = Installation::isInstalled();
        $isWizard = $request->is('install', 'install/*');

        if ($installed && $isWizard) {
            abort(404);
        }

        if (! $installed && ! $isWizard && ! $request->is('build/*', 'up')) {
            return redirect()->route('install.index');
        }

        return $next($request);
    }
}
