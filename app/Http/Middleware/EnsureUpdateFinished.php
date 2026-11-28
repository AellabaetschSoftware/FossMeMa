<?php

namespace App\Http\Middleware;

use App\Support\Installation;
use App\Update\UpdateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the code on disk is newer than the installed version (update swapped in or uploaded by FTP, not finished),
 * administrators are led to the finishing page and everybody else sees a maintenance notice.
 */
class EnsureUpdateFinished
{
    public function __construct(private readonly UpdateService $updates) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('installer.enabled') || ! Installation::isInstalled() || ! $this->updates->pending()) {
            return $next($request);
        }

        if ($request->routeIs('update.finish', 'update.finish.run') || $request->is('login', 'logout', 'up')) {
            return $next($request);
        }

        if ($request->user()?->hasRole('admin')) {
            return redirect()->route('update.finish');
        }

        abort(503, 'Die Anwendung wird gerade aktualisiert. Bitte versuchen Sie es in einigen Minuten erneut.');
    }
}
