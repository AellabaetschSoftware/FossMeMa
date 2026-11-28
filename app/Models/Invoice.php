<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasPublicUuid;

    protected $fillable = [
        'billing_run_id',
        'member_id',
        'invoice_number',
        'total_amount',
        'paid_amount',
        'status',
        'payment_method',
        'due_date',
        'paid_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_date' => 'date',
            'payment_method' => PaymentMethod::class,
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
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * @return HasMany<SepaTransaction, $this>
     */
    public function sepaTransactions(): HasMany
    {
        return $this->hasMany(SepaTransaction::class);
    }

    /**
     * Status as readable text.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open' => 'Offen',
            'paid' => 'Bezahlt',
            'partial' => 'Teilbezahlt',
            'overdue' => 'Überfällig',
            'cancelled' => 'Storniert',
            'refunded' => 'Erstattet',
            default => $this->status,
        };
    }

    /**
     * Payment method as readable text.
     */
    public function getPaymentMethodLabelAttribute(): string
    {
        return $this->payment_method->label();
    }

    /**
     * Outstanding amount.
     */
    public function getOpenAmountAttribute(): string
    {
        return number_format((float) $this->total_amount - (float) $this->paid_amount, 2, '.', '');
    }

    /**
     * Generate the invoice number.
     */
    public static function generateInvoiceNumber(): string
    {
        $format = Setting::get('billing', 'invoice_number_format', 'RE-{YEAR}-{NUM}');
        $next = (int) Setting::get('billing', 'invoice_number_next', 1);

        $number = str_replace(
            ['{YEAR}', '{NUM}'],
            [date('Y'), str_pad((string) $next, 4, '0', STR_PAD_LEFT)],
            $format
        );

        Setting::set('billing', 'invoice_number_next', (string) ($next + 1));

        return $number;
    }
}
