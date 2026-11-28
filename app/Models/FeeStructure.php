<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeStructure extends Model
{
    use HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'department_id',
        'name',
        'description',
        'amount_monthly',
        'amount_quarterly',
        'amount_halfyearly',
        'amount_yearly',
        'valid_from',
        'valid_to',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount_monthly' => 'decimal:2',
            'amount_quarterly' => 'decimal:2',
            'amount_halfyearly' => 'decimal:2',
            'amount_yearly' => 'decimal:2',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Amount for a given billing cycle.
     */
    public function amountForCycle(string $cycle): string
    {
        return match ($cycle) {
            'monthly' => $this->amount_monthly,
            'quarterly' => $this->amount_quarterly,
            'halfyearly' => $this->amount_halfyearly,
            'yearly' => $this->amount_yearly,
            default => '0.00',
        };
    }
}
