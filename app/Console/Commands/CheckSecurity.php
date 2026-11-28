<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Checks the configuration that matters for a production installation.
 * Run it after every deployment: `php artisan app:security-check` (exit code 1 on a failed check).
 */
class CheckSecurity extends Command
{
    protected $signature = 'app:security-check';

    protected $description = 'Check the security-relevant configuration of this installation';

    public function handle(): int
    {
        $production = app()->environment('production');

        $checks = [
            ['APP_ENV is production', $production, 'Set APP_ENV=production.'],
            ['APP_DEBUG is off', ! config('app.debug'), 'Set APP_DEBUG=false: debug pages show code, settings and secrets.'],
            ['APP_KEY is set', filled(config('app.key')), 'Run php artisan key:generate (and back the key up: it encrypts IBANs and the SMTP password).'],
            ['APP_URL uses https', Str::startsWith((string) config('app.url'), 'https://'), 'Set APP_URL to the https address.'],
            ['Session cookie is sent over https only', config('session.secure') === true, 'Set SESSION_SECURE_COOKIE=true.'],
            ['Session cookie is not readable by scripts', config('session.http_only') === true, 'Set SESSION_HTTP_ONLY=true.'],
            ['Session cookie is not sent cross-site', in_array(config('session.same_site'), ['lax', 'strict'], true), 'Set SESSION_SAME_SITE=lax or strict.'],
            ['Mail is really sent (no log/array mailer)', ! in_array(config('mail.default'), ['log', 'array'], true) || $this->smtpConfiguredInSettings(), 'Configure SMTP in .env or under Einstellungen, otherwise reset links and letters are not delivered.'],
            ['No development admin account', ! $this->developmentAdminExists(), 'Delete admin@fossmema.local or change its password; create your own admin with php artisan app:create-admin.'],
        ];

        $failed = 0;

        foreach ($checks as [$name, $passed, $hint]) {
            if ($passed) {
                $this->line("<info>OK</info>    {$name}");

                continue;
            }

            $failed++;
            $this->line("<error>FAIL</error>  {$name}");
            $this->line("        {$hint}");
        }

        $this->newLine();
        $this->line($failed === 0
            ? 'All checks passed.'
            : "{$failed} check(s) failed.".($production ? '' : ' (This is not a production environment, so some failures are expected.)'));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function developmentAdminExists(): bool
    {
        return User::where('email', 'admin@fossmema.local')->exists();
    }

    private function smtpConfiguredInSettings(): bool
    {
        return filled(Setting::get('mail', 'smtp_host'));
    }
}
