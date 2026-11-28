<?php

namespace App\Rules;

use App\Models\FeeStructure;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * For `departments.N.fee_structure_id`: the fee structure must belong to the department in
 * `departments.N.department_id`, otherwise a member could be billed with another department's fee.
 */
class FeeStructureBelongsToDepartment implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    protected array $data = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $departmentId = Arr::get($this->data, preg_replace('/fee_structure_id$/', 'department_id', $attribute));

        $matches = FeeStructure::whereKey($value)->where('department_id', $departmentId)->exists();

        if (! $matches) {
            $fail('Die gewählte Beitragsstruktur gehört nicht zur Abteilung.');
        }
    }
}
