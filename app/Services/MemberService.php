<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Saves a member together with its payment details and department assignments.
 *
 * Everything happens in one transaction: either the whole member is saved or nothing.
 */
class MemberService
{
    /**
     * @param  array<string, mixed>  $data  validated input of the member form
     */
    public function create(array $data, User $actor): Member
    {
        return DB::transaction(function () use ($data, $actor) {
            $member = Member::create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);

            $member->paymentDetails()->create($this->paymentAttributes($data));

            foreach ($data['departments'] ?? [] as $assignment) {
                $member->departments()->attach($assignment['department_id'], $this->pivotAttributes($assignment));
            }

            return $member;
        });
    }

    /**
     * @param  array<string, mixed>  $data  validated input of the member form
     */
    public function update(Member $member, array $data, User $actor): Member
    {
        return DB::transaction(function () use ($member, $data, $actor) {
            $member->update($data + ['updated_by' => $actor->id]);

            $this->savePaymentDetails($member, $data);
            $this->syncDepartments($member, $data['departments'] ?? []);

            return $member;
        });
    }

    /**
     * Members with the same first name, last name and date of birth (case and surrounding spaces do not
     * matter). Without a date of birth nobody can be recognized, so nothing is reported. Deleted members
     * are not part of the search.
     *
     * @param  array<string, mixed>  $data  input of the member form
     * @return Collection<int, Member>
     */
    public function duplicates(array $data, ?Member $except = null): Collection
    {
        if (blank($data['date_of_birth'] ?? null)) {
            return new Collection;
        }

        $query = Member::query()
            ->whereDate('date_of_birth', (string) $data['date_of_birth'])
            ->whereRaw('LOWER(TRIM(first_name)) = ?', [mb_strtolower(trim((string) $data['first_name']))])
            ->whereRaw('LOWER(TRIM(last_name)) = ?', [mb_strtolower(trim((string) $data['last_name']))])
            ->orderBy('member_number');

        if ($except) {
            $query->whereKeyNot($except->getKey());
        }

        return $query->get();
    }

    /**
     * Whether first name, last name or date of birth differ from what is saved (only then a duplicate is checked on edit).
     *
     * @param  array<string, mixed>  $data
     */
    public function identityChanged(Member $member, array $data): bool
    {
        return mb_strtolower(trim((string) $data['first_name'])) !== mb_strtolower(trim($member->first_name))
            || mb_strtolower(trim((string) $data['last_name'])) !== mb_strtolower(trim($member->last_name))
            || ($data['date_of_birth'] ?? null) !== $member->date_of_birth?->toDateString();
    }

    /**
     * Changes the active payment detail; a member without one gets it created.
     *
     * @param  array<string, mixed>  $data
     */
    private function savePaymentDetails(Member $member, array $data): void
    {
        $attributes = $this->paymentAttributes($data);

        if ($member->activePaymentDetail) {
            $member->activePaymentDetail->update($attributes);

            return;
        }

        $member->paymentDetails()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function paymentAttributes(array $data): array
    {
        return [
            'payment_method' => $data['payment_method'],
            'account_holder' => $data['account_holder'] ?? null,
            'iban' => $data['iban'] ?? null,
            'bic' => $data['bic'] ?? null,
            'bank_name' => $data['bank_name'] ?? null,
            'mandate_reference' => $data['mandate_reference'] ?? null,
            'mandate_date' => $data['mandate_date'] ?? null,
            'mandate_status' => PaymentMethod::from($data['payment_method']) === PaymentMethod::SepaDebit ? 'active' : null,
            'is_active' => true,
        ];
    }

    /**
     * Makes the member's departments match the submitted list.
     *
     * Submitted departments are added or updated (a department the member had left becomes active
     * again). Active departments that are no longer submitted are kept as history with today as leaving
     * date; departments the member left earlier keep their original leaving date.
     *
     * @param  array<int, array<string, mixed>>  $assignments
     */
    private function syncDepartments(Member $member, array $assignments): void
    {
        $assigned = $member->departments()->withPivot('left_at')->get();
        $existingIds = $assigned->pluck('id')->map(fn ($id) => (int) $id)->all();
        $activeIds = $assigned->filter(fn ($department) => $department->pivot->left_at === null)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        $submittedIds = [];

        foreach ($assignments as $assignment) {
            $departmentId = (int) $assignment['department_id'];
            $submittedIds[] = $departmentId;

            if (in_array($departmentId, $existingIds, true)) {
                $member->departments()->updateExistingPivot($departmentId, $this->pivotAttributes($assignment) + ['left_at' => null]);
            } else {
                $member->departments()->attach($departmentId, $this->pivotAttributes($assignment));
            }
        }

        foreach (array_diff($activeIds, $submittedIds) as $removedId) {
            $member->departments()->updateExistingPivot($removedId, ['left_at' => now()->toDateString()]);
        }
    }

    /**
     * @param  array<string, mixed>  $assignment
     * @return array{fee_structure_id: mixed, joined_at: mixed}
     */
    private function pivotAttributes(array $assignment): array
    {
        return [
            'fee_structure_id' => $assignment['fee_structure_id'],
            'joined_at' => $assignment['joined_at'],
        ];
    }
}
