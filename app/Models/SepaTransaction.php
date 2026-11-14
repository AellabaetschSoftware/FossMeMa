<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SepaTransaction extends Model
{
    protected $fillable = [
        'sepa_export_id',
        'invoice_id',
        'member_id',
        'amount',
        'mandate_reference',
        'mandate_date',
        'sequence_type',
        'end_to_end_id',
        'remittance_info',
        'status',
        'return_reason',
        'return_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'mandate_date' => 'date',
            'return_date' => 'date',
        ];
    }

    public function sepaExport(): BelongsTo
    {
        return $this->belongsTo(SepaExport::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Sequence type as readable text.
     */
    public function getSequenceTypeLabelAttribute(): string
    {
        return match ($this->sequence_type) {
            'FRST' => 'Erstlastschrift',
            'RCUR' => 'Folgelastschrift',
            'OOFF' => 'Einmallastschrift',
            'FNAL' => 'Letzte Lastschrift',
            default => $this->sequence_type,
        };
    }
}
