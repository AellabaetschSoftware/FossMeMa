<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class PaymentDetail extends Model
{
    use HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'member_id',
        'payment_method',
        'account_holder',
        'iban',
        'bic',
        'bank_name',
        'mandate_reference',
        'mandate_date',
        'mandate_status',
        'mandate_first_used_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'mandate_date' => 'date',
            'mandate_first_used_at' => 'datetime',
            'is_active' => 'boolean',
            'payment_method' => PaymentMethod::class,
        ];
    }

    /**
     * Store the IBAN encrypted.
     */
    public function setIbanAttribute(?string $value): void
    {
        $this->attributes['iban'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * Read the IBAN decrypted.
     */
    public function getIbanAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Store the BIC encrypted.
     */
    public function setBicAttribute(?string $value): void
    {
        $this->attributes['bic'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * Read the BIC decrypted.
     */
    public function getBicAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * IBAN formatted in blocks of four (z.B. DE89 3704 0044 0532 0130 00).
     */
    public function getFormattedIbanAttribute(): ?string
    {
        $iban = $this->iban;
        if ($iban === null) {
            return null;
        }

        return trim(chunk_split($iban, 4, ' '));
    }

    /**
     * Masked IBAN in blocks of four (z.B. DE89 **** **** **** **** 3000).
     */
    public function getMaskedIbanAttribute(): ?string
    {
        $iban = $this->iban;
        if ($iban === null || strlen($iban) < 8) {
            return $iban;
        }

        $masked = substr($iban, 0, 4).str_repeat('*', strlen($iban) - 8).substr($iban, -4);

        return trim(chunk_split($masked, 4, ' '));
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
}
