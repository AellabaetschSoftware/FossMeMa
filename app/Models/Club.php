<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Club extends Model
{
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
     * IBAN verschluesselt speichern.
     */
    public function setIbanAttribute(?string $value): void
    {
        $this->attributes['iban'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * IBAN entschluesselt lesen.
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
     * Singleton-Instanz laden oder erstellen.
     */
    public static function instance(): self
    {
        return self::firstOrCreate([], ['name' => '']);
    }
}
