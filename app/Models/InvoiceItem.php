<?php

namespace App\Models;

use App\Enums\InvoiceItemType;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasPublicUuid;

    protected $fillable = [
        'invoice_id',
        'type',
        'description',
        'amount',
        'department_id',
        'fee_structure_id',
        'one_time_fee_id',
        'period_from',
        'period_to',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'period_from' => 'date',
            'period_to' => 'date',
            'type' => InvoiceItemType::class,
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<FeeStructure, $this>
     */
    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    /**
     * @return BelongsTo<OneTimeFee, $this>
     */
    public function oneTimeFee(): BelongsTo
    {
        return $this->belongsTo(OneTimeFee::class);
    }
}
