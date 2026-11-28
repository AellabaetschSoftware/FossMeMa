<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Club extends Model
{
    use HasPublicUuid;

    protected $table = 'club';

    protected $fillable = [
        'name',
        'short_name',
        'founding_date',
        'registry_number',
        'registry_court',
        'tax_number',
        'logo_path',
        'street',
        'house_number',
        'zip_code',
        'city',
        'state',
        'country',
        'phone',
        'fax',
        'email',
        'website',
        'chairman_name',
        'vice_chairman_name',
        'treasurer_name',
        'iban',
        'bic',
        'bank_name',
        'account_holder',
        'creditor_id',
    ];

    protected function casts(): array
    {
        return [
            'founding_date' => 'date',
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
     * Load or create the singleton instance.
     */
    public static function instance(): self
    {
        return self::firstOrCreate([], ['name' => '']);
    }
}
