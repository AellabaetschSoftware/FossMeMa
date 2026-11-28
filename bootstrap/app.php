<?php

use App\Http\Middleware\EnsureInstallStep;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUpdateFinished;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RedirectToInstaller;
use App\Http\Middleware\SecurityHeaders;
use App\Support\LocalConfig;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

// Settings written by the setup wizard become environment variables before the framework reads its configuration
LocalConfig::load();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'install.step' => EnsureInstallStep::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->web(prepend: [
            RedirectToInstaller::class,
        ], append: [
            // After the session middleware: it needs to know who is signed in
            EnsureUpdateFinished::class,
            EnsureUserIsActive::class,
            EnsurePasswordIsChanged::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
