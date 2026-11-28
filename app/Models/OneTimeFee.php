<?php

namespace App\Models;

use App\Enums\OneTimeFeeStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OneTimeFee extends Model
{
    use HasPublicUuid;

    protected $fillable = [
        'member_id',
        'description',
        'amount',
        'fee_date',
        'due_date',
        'status',
        'invoice_id',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee_date' => 'date',
            'due_date' => 'date',
            'status' => OneTimeFeeStatus::class,
        ];
    }

    /**
     * The member, including soft-deleted ones. If the member no longer exists at all,
     * a placeholder is returned so that pages showing historic records do not fail.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed()->withDefault([
            'member_number' => '-',
            'first_name' => 'Gelöschtes',
            'last_name' => 'Mitglied',
        ]);
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
