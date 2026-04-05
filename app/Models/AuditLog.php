<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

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
     * Benutzer, der die Aenderung vorgenommen hat.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Polymorphe Beziehung zum geaenderten Objekt.
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Lesbarer Name der Aktion.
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
            default => $this->action,
        };
    }

    /**
     * Lesbarer Name des Model-Typs.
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
            default => class_basename($this->auditable_type),
        };
    }

    /**
     * CSS-Klasse fuer die Aktion.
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
            default => 'text-gray-700 bg-gray-100',
        };
    }
}
