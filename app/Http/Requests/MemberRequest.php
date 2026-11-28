<?php

namespace App\Http\Requests;

use App\Enums\BillingCycle;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Rules\FeeStructureBelongsToDepartment;
use App\Rules\ValidIban;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Input of the member form: the rules that are the same for creating and editing a member.
 */
abstract class MemberRequest extends FormRequest
{
    /**
     * Who may save members is decided by the permission middleware of the routes
     * (members.create / members.edit), not here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The IBAN is saved without spaces.
     */
    protected function prepareForValidation(): void
    {
        if (filled($this->input('iban'))) {
            $this->merge(['iban' => str_replace(' ', '', (string) $this->input('iban'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function sharedRules(): array
    {
        return [
            'salutation' => 'nullable|string|max:20',
            'title' => 'nullable|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:m,f,d',
            'street' => 'nullable|string|max:255',
            'house_number' => 'nullable|string|max:20',
            'zip_code' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:2',
            'phone' => 'nullable|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'entry_date' => 'required|date',
            'status' => ['required', Rule::enum(MemberStatus::class)],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'notes' => 'nullable|string',
            // Payment details
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'account_holder' => 'nullable|string|max:255',
            'iban' => ['nullable', 'string', 'max:42', new ValidIban],
            'bic' => 'nullable|string|max:11',
            'bank_name' => 'nullable|string|max:255',
            'mandate_reference' => 'nullable|string|max:35',
            'mandate_date' => 'nullable|date',
            // Departments
            'departments' => 'nullable|array',
            'departments.*.department_id' => 'required|exists:departments,id',
            'departments.*.fee_structure_id' => ['required', 'exists:fee_structures,id', new FeeStructureBelongsToDepartment],
            'departments.*.joined_at' => 'required|date',
        ];
    }
}
