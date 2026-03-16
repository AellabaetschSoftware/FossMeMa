<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingRun extends Model
{
    protected $fillable = [
        'name',
        'description',
        'billing_cycle',
        'period_from',
        'period_to',
        'due_date',
        'execution_date',
        'status',
        'include_one_time_fees',
        'total_amount',
        'total_members',
        'total_sepa_amount',
        'total_cash_amount',
        'total_transfer_amount',
        'notes',
        'created_by',
        'confirmed_by',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'due_date' => 'date',
            'execution_date' => 'date',
            'include_one_time_fees' => 'boolean',
            'total_amount' => 'decimal:2',
            'total_sepa_amount' => 'decimal:2',
            'total_cash_amount' => 'decimal:2',
            'total_transfer_amount' => 'decimal:2',
        ];
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function sepaExports(): HasMany
    {
        return $this->hasMany(SepaExport::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Abrechnungszyklus als lesbarer Text.
     */
    public function getBillingCycleLabelAttribute(): string
    {
        return match ($this->billing_cycle) {
            'monthly' => 'Monatlich',
            'quarterly' => 'Quartalsweise',
            'halfyearly' => 'Halbjaehrlich',
            'yearly' => 'Jaehrlich',
            default => $this->billing_cycle,
        };
    }

    /**
     * Status als lesbarer Text.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Entwurf',
            'preview' => 'Vorschau',
            'confirmed' => 'Bestaetigt',
            'executed' => 'Ausgefuehrt',
            'cancelled' => 'Storniert',
            default => $this->status,
        };
    }

    /**
     * Status-Farbe fuer Badges.
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'preview' => 'yellow',
            'confirmed' => 'blue',
            'executed' => 'green',
            'cancelled' => 'red',
            default => 'gray',
        };
    }
}
