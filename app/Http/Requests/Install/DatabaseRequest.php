<?php

namespace App\Http\Requests\Install;

use App\Support\LocalConfig;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class DatabaseRequest extends FormRequest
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
        $representable = function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! LocalConfig::isRepresentable($value)) {
                $fail('Dieser Wert darf nicht mit einem Anführungszeichen beginnen und enden.');
            }
        };

        return [
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', $representable],
            'password' => ['nullable', 'string', 'max:255', $representable],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'host' => 'Server',
            'port' => 'Port',
            'database' => 'Datenbankname',
            'username' => 'Benutzername',
            'password' => 'Passwort',
        ];
    }
}
