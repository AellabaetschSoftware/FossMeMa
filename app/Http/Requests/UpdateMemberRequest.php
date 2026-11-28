<?php

namespace App\Http\Requests;

/**
 * Editing a member: the member number stays as it is, the exit data can be set.
 */
class UpdateMemberRequest extends MemberRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->sharedRules() + [
            'exit_date' => 'nullable|date|after_or_equal:entry_date',
            'exit_reason' => 'nullable|string|max:500',
        ];
    }
}
