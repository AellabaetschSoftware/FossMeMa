<?php

namespace App\Installer;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first administrator, for the setup wizard and for `php artisan app:create-admin`.
 */
class AdminCreator
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function create(string $name, string $email, string $password): User
    {
        // A fresh installation has no roles yet
        if (! Role::where('name', 'admin')->exists()) {
            app(RolesAndPermissionsSeeder::class)->run();
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $user->assignRole('admin');

        return $user;
    }
}
