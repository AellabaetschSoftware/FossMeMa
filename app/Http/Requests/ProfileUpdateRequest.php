<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->authenticatedUser()->id),
            ],
            // Changing the e-mail address (the target of password resets) needs the current password,
            // so a hijacked session cannot be turned into a permanent takeover
            'current_password' => [
                Rule::requiredIf(fn () => $this->input('email') !== $this->authenticatedUser()->email),
                'nullable',
                'current_password',
            ],
        ];
    }

    private function authenticatedUser(): User
    {
        return $this->user() ?? abort(401);
    }
}
