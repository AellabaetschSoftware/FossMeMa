<?php

namespace App\Http\Controllers;

use App\Http\Requests\Install\AdminRequest;
use App\Http\Requests\Install\ClubStepRequest;
use App\Http\Requests\Install\DatabaseRequest;
use App\Installer\AdminCreator;
use App\Installer\DatabaseInstaller;
use App\Installer\LocalConfigWriter;
use App\Installer\Requirements;
use App\Installer\SelfCheck;
use App\Models\Club;
use App\Support\Installation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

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
        return view('install.database', ['port' => 3306]);
    }

    public function storeDatabase(DatabaseRequest $request, DatabaseInstaller $installer): RedirectResponse|View
    {
        /** @var array{host: string, port: int, database: string, username: string, password: string|null} $db */
        $db = $request->validated() + ['prefix' => (string) config('installer.table_prefix')];
        $driver = (string) config('installer.database_driver');

        try {
            $installer->connect($db, $driver);

            if ($installer->state() === 'foreign') {
                return back()->withInput($request->except('password'))
                    ->withErrors(['database' => 'Die Datenbank enthält bereits Tabellen mit dem Präfix „'.config('installer.table_prefix').'“, die nicht zu einer vollständigen FossMeMa-Installation gehören. Bitte wählen Sie eine andere Datenbank.']);
            }
        } catch (\RuntimeException $e) {
            return back()->withInput($request->except('password'))->withErrors(['host' => $e->getMessage()]);
        }

        $values = $this->configValues($request, $db, $driver);
        $writer = new LocalConfigWriter((string) config('installer.config_path'));

        if (! $writer->write($values)) {
            return view('install.config-manual', [
                'content' => $writer->render($values),
                'path' => 'storage/app/config.php',
            ]);
        }

        return $this->setUpDatabase($installer);
    }

    /**
     * The settings file could not be written by the wizard: the user uploaded it by hand and continues here.
     */
    public function confirmManualConfig(DatabaseInstaller $installer): RedirectResponse|View
    {
        $path = (string) config('installer.config_path');
        $values = is_file($path) ? include $path : null;

        if (! is_array($values) || ! isset($values['DB_DATABASE'])) {
            return back()->withErrors(['config' => 'Die Datei storage/app/config.php wurde nicht gefunden oder ist unvollständig.']);
        }

        try {
            $installer->connect([
                'host' => $values['DB_HOST'] ?? '127.0.0.1',
                'port' => $values['DB_PORT'] ?? 3306,
                'database' => $values['DB_DATABASE'],
                'username' => $values['DB_USERNAME'] ?? '',
                'password' => $values['DB_PASSWORD'] ?? '',
                'prefix' => (string) ($values['DB_PREFIX'] ?? ''),
            ], (string) config('installer.database_driver'));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['config' => $e->getMessage()]);
        }

        return $this->setUpDatabase($installer);
    }

    public function club(): View
    {
        return view('install.club', ['club' => Club::instance()]);
    }

    public function storeClub(ClubStepRequest $request): RedirectResponse
    {
        Club::instance()->update($request->clubData());

        return redirect()->route('install.admin');
    }

    public function admin(): View
    {
        return view('install.admin');
    }

    /**
     * Creates the administrator and finishes the setup. The result page is the response of this request: the wizard
     * is gone afterwards (404), and a session could not be carried over because the application then switches
     * from file to database sessions.
     */
    public function storeAdmin(AdminRequest $request, AdminCreator $creator, SelfCheck $selfCheck): View
    {
        $creator->create($request->validated('name'), $request->validated('email'), $request->validated('password'));

        Installation::markInstalled();
        @unlink((string) config('installer.key_path'));

        return view('install.finish', [
            'checks' => $selfCheck->run($request),
            'cron' => '* * * * * php '.base_path('artisan').' schedule:run >> /dev/null 2>&1',
        ]);
    }

    private function setUpDatabase(DatabaseInstaller $installer): RedirectResponse
    {
        try {
            $installer->install();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('install.database')
                ->withErrors(['database' => 'Die Datenbank konnte nicht eingerichtet werden. Details stehen in storage/logs.']);
        }

        return redirect()->route('install.club');
    }

    /**
     * @param  array<string, mixed>  $db
     * @return array<string, bool|int|string|null>
     */
    private function configValues(Request $request, array $db, string $driver): array
    {
        return [
            'APP_NAME' => 'FossMeMa',
            'APP_ENV' => 'production',
            'APP_DEBUG' => false,
            'APP_KEY' => Installation::installerKey(),
            'APP_URL' => rtrim($request->getSchemeAndHttpHost().$request->getBasePath(), '/'),
            'APP_LOCALE' => 'de',
            'LOG_STACK' => 'daily',
            'LOG_LEVEL' => 'warning',
            'DB_CONNECTION' => $driver,
            'DB_HOST' => $db['host'],
            'DB_PORT' => (string) $db['port'],
            'DB_DATABASE' => $db['database'],
            'DB_USERNAME' => $db['username'],
            'DB_PASSWORD' => $db['password'] ?? '',
            'DB_PREFIX' => $db['prefix'] ?? '',
            'SESSION_DRIVER' => 'database',
            'SESSION_ENCRYPT' => true,
            'SESSION_HTTP_ONLY' => true,
            'SESSION_SAME_SITE' => 'lax',
            'SESSION_SECURE_COOKIE' => $request->isSecure(),
            'CACHE_STORE' => 'database',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'log',
        ];
    }
}
