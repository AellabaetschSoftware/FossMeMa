<?php

namespace App\Http\Requests;

use App\Rules\ValidIban;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Club master data, shared by the club form and the setup wizard.
 */
class ClubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:100',
            'founding_date' => 'nullable|date',
            'registry_number' => 'nullable|string|max:100',
            'registry_court' => 'nullable|string|max:255',
            'tax_number' => 'nullable|string|max:50',
            'street' => 'nullable|string|max:255',
            'house_number' => 'nullable|string|max:20',
            'zip_code' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:2',
            'phone' => 'nullable|string|max:50',
            'fax' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:500',
            'chairman_name' => 'nullable|string|max:255',
            'vice_chairman_name' => 'nullable|string|max:255',
            'treasurer_name' => 'nullable|string|max:255',
            'iban' => ['nullable', 'string', 'max:42', new ValidIban],
            'bic' => 'nullable|string|max:20',
            'bank_name' => 'nullable|string|max:255',
            'account_holder' => 'nullable|string|max:255',
            'creditor_id' => 'nullable|string|max:35',
        ];
    }

    /**
     * The validated data with the whitespace removed from the IBAN.
     *
     * @return array<string, mixed>
     */
    public function clubData(): array
    {
        $data = $this->validated();

        if (! empty($data['iban'])) {
            $data['iban'] = str_replace(' ', '', $data['iban']);
        }

        return $data;
    }
}
