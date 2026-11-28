<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SepaExport extends Model
{
    use HasPublicUuid;

    protected $fillable = [
        'billing_run_id',
        'message_id',
        'file_name',
        'file_path',
        'file_hash',
        'collection_date',
        'total_amount',
        'transaction_count',
        'status',
        'created_by',
        'downloaded_at',
    ];

    protected function casts(): array
    {
        return [
            'collection_date' => 'date',
            'total_amount' => 'decimal:2',
            'downloaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<BillingRun, $this>
     */
    public function billingRun(): BelongsTo
    {
        return $this->belongsTo(BillingRun::class);
    }

    /**
     * @return HasMany<SepaTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(SepaTransaction::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Status as readable text.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'created' => 'Erstellt',
            'downloaded' => 'Heruntergeladen',
            'submitted' => 'Eingereicht',
            'processed' => 'Verarbeitet',
            'rejected' => 'Abgelehnt',
            default => $this->status,
        };
    }
}
