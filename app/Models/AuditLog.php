<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * User who made the change.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Polymorphic relation to the changed object.
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record an audit entry for a model with the current user and request context.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public static function record(string $action, Model $model, array $oldValues = [], array $newValues = [], ?int $userId = null): self
    {
        return self::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Record a data export that is not tied to a single record (e.g. a filtered list).
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $details
     */
    public static function recordExport(string $modelClass, array $details): self
    {
        return self::create([
            'user_id' => Auth::id(),
            'action' => 'exported',
            'auditable_type' => $modelClass,
            'auditable_id' => null,
            'new_values' => $details,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Record a failed login attempt.
     *
     * Only the entered email is stored, never the password. The entry points at the
     * matching user when the email belongs to an account; otherwise auditable_id stays empty.
     */
    public static function recordFailedLogin(string $email, ?User $user = null): self
    {
        return self::create([
            'user_id' => null,
            'action' => 'login_failed',
            'auditable_type' => User::class,
            'auditable_id' => $user?->getKey(),
            'new_values' => ['email' => Str::limit($email, 255, '')],
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Human-readable action name.
     */
    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'created' => 'Erstellt',
            'updated' => 'Bearbeitet',
            'deleted' => 'Geloescht',
            'exported' => 'Exportiert',
            'login' => 'Anmeldung',
            'logout' => 'Abmeldung',
            'login_failed' => 'Anmeldung fehlgeschlagen',
            'pruned' => 'Bereinigt',
            default => $this->action,
        };
    }

    /**
     * Human-readable model type name.
     */
    public function getAuditableTypeLabelAttribute(): string
    {
        return match ($this->auditable_type) {
            'App\\Models\\Club' => 'Vereinsdaten',
            'App\\Models\\Member' => 'Mitglied',
            'App\\Models\\Department' => 'Abteilung',
            'App\\Models\\FeeStructure' => 'Beitragsstruktur',
            'App\\Models\\PaymentDetail' => 'Zahlungsdaten',
            'App\\Models\\BillingRun' => 'Abrechnungslauf',
            'App\\Models\\User' => 'Benutzer',
            'App\\Models\\OneTimeFee' => 'Einmalige Gebuehr',
            'App\\Models\\Invoice' => 'Rechnung',
            'App\\Models\\SepaExport' => 'SEPA-Export',
            'App\\Models\\AuditLog' => 'Protokoll',
            default => class_basename($this->auditable_type),
        };
    }

    /**
     * CSS class for the action.
     */
    public function getActionColorAttribute(): string
    {
        return match ($this->action) {
            'created' => 'text-green-700 bg-green-100',
            'updated' => 'text-blue-700 bg-blue-100',
            'deleted' => 'text-red-700 bg-red-100',
            'exported' => 'text-purple-700 bg-purple-100',
            'login' => 'text-gray-700 bg-gray-100',
            'logout' => 'text-gray-700 bg-gray-100',
            'login_failed' => 'text-orange-700 bg-orange-100',
            'pruned' => 'text-gray-700 bg-gray-100',
            default => 'text-gray-700 bg-gray-100',
        };
    }
}
