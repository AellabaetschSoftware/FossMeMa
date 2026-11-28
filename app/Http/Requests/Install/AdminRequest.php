<?php

namespace App\Http\Requests\Install;

use App\Installer\AdminCreator;
use Illuminate\Foundation\Http\FormRequest;

class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return AdminCreator::rules();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'Name', 'email' => 'E-Mail-Adresse', 'password' => 'Passwort'];
    }
}
