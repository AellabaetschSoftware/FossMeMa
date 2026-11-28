<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Member;
use App\Models\User;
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
