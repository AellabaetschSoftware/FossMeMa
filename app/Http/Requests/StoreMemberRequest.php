<?php

namespace App\Http\Requests;

/**
 * Creating a member: the member number is chosen here and must be unique.
 */
class StoreMemberRequest extends MemberRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['member_number' => 'required|string|max:50|unique:members'] + $this->sharedRules();
    }
}
