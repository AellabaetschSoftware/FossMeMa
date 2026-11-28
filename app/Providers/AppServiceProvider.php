<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\BillingRun;
use App\Models\Club;
use App\Models\Department;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\OneTimeFee;
use App\Models\PaymentDetail;
use App\Models\SepaExport;
use App\Models\Setting;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Update\ExitHandler;
use App\Update\PhpExitHandler;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ExitHandler::class, PhpExitHandler::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // dompdf may only read local files from this folder (default: the whole project, including .env)
        config(['dompdf.options.chroot' => storage_path('app/pdf-assets')]);

        // Passwords: at least 12 characters with upper and lower case and a digit. Not "uncompromised()",
        // because that would send password hash prefixes to a third party.
        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers());

        // Safety net: roles and permissions created through Spatie's own classes (seeders, tinker) also get a UUID
        SpatieRole::creating(function (SpatieRole $role) {
            $role->setAttribute('uuid', $role->getAttribute('uuid') ?? (string) Str::uuid());
        });
        SpatiePermission::creating(function (SpatiePermission $permission) {
            $permission->setAttribute('uuid', $permission->getAttribute('uuid') ?? (string) Str::uuid());
        });

        // Audit observer for automatic logging
        Club::observe(AuditObserver::class);
        Member::observe(AuditObserver::class);
        Department::observe(AuditObserver::class);
        FeeStructure::observe(AuditObserver::class);
        PaymentDetail::observe(AuditObserver::class);
        BillingRun::observe(AuditObserver::class);
        User::observe(AuditObserver::class);
        OneTimeFee::observe(AuditObserver::class);
        Invoice::observe(AuditObserver::class);
        SepaExport::observe(AuditObserver::class);

        // Audit failed login attempts (entered email only, never the password)
        Event::listen(Failed::class, function (Failed $event) {
            $email = $event->credentials['email'] ?? null;

            if (is_string($email) && $email !== '') {
                AuditLog::recordFailedLogin($email, $event->user instanceof User ? $event->user : null);
            }
        });

        $this->applyMailSettings();
    }

    /**
     * Override the SMTP configuration with the values stored in the settings table.
     * Without a configured SMTP host the mail configuration from .env stays active.
     */
    private function applyMailSettings(): void
    {
        try {
            $host = Setting::get('mail', 'smtp_host');
            if (blank($host)) {
                return;
            }

            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $host,
                'mail.mailers.smtp.port' => (int) Setting::get('mail', 'smtp_port', 587),
                'mail.mailers.smtp.username' => Setting::get('mail', 'smtp_username') ?: null,
                'mail.mailers.smtp.password' => Setting::get('mail', 'smtp_password') ?: null,
                'mail.mailers.smtp.scheme' => Setting::get('mail', 'smtp_encryption') === 'ssl' ? 'smtps' : null,
            ]);

            if (filled($address = Setting::get('mail', 'mail_from_address'))) {
                config(['mail.from.address' => $address]);
            }
            if (filled($name = Setting::get('mail', 'mail_from_name'))) {
                config(['mail.from.name' => $name]);
            }
        } catch (Throwable) {
            // Settings table is not available yet (e.g. before the first migration)
        }
    }
}
