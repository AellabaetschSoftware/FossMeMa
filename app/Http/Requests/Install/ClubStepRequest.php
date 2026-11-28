<?php

namespace App\Http\Requests\Install;

use App\Http\Requests\ClubRequest;
use Illuminate\Support\Arr;

/**
 * The part of the club data the wizard asks for; everything else can be filled in later under "Vereinsdaten".
 */
class ClubStepRequest extends ClubRequest
{
    /**
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return Arr::only(parent::rules(), ['name', 'short_name', 'street', 'house_number', 'zip_code', 'city', 'country', 'creditor_id', 'iban', 'bic', 'account_holder']);
    }
}
