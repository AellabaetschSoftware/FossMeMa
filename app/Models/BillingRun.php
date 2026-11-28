<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class BillingRun extends Model
{
    use HasPublicUuid;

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
            'billing_cycle' => BillingCycle::class,
            'total_amount' => 'decimal:2',
            'total_sepa_amount' => 'decimal:2',
            'total_cash_amount' => 'decimal:2',
            'total_transfer_amount' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<SepaExport, $this>
     */
    public function sepaExports(): HasMany
    {
        return $this->hasMany(SepaExport::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Billing cycle as readable text.
     */
    public function getBillingCycleLabelAttribute(): string
    {
        return $this->billing_cycle->label();
    }

    /**
     * Status as readable text.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Entwurf',
            'preview' => 'Vorschau',
            'confirmed' => 'Bestätigt',
            'executed' => 'Ausgeführt',
            'cancelled' => 'Storniert',
            default => $this->status,
        };
    }

    /**
     * Status color for badges.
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

    /**
     * Move the run to a new status, but only if it is still in one of the expected states.
     *
     * The state is read again under a row lock, so two concurrent requests (e.g. a double click)
     * cannot both pass the same transition. Returns false if the run was in another state.
     *
     * @param  array<int, string>  $from
     * @param  array<string, mixed>  $attributes  further attributes to save together with the status
     */
    public function transitionTo(string $to, array $from, array $attributes = []): bool
    {
        $moved = DB::transaction(function () use ($to, $from, $attributes) {
            $current = static::whereKey($this->getKey())->lockForUpdate()->first();

            if (! $current || ! in_array($current->status, $from, true)) {
                return false;
            }

            $current->update(['status' => $to] + $attributes);

            return true;
        });

        $this->refresh();

        return $moved;
    }
}
