<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first administrator of a fresh installation.
 *
 * The seeders do not create a user outside of local development, because a user with a known
 * password must never exist in production. The password is only asked interactively so it does not
 * end up in the shell history.
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--name= : Name of the administrator} {--email= : E-mail address (login)}';

    protected $description = 'Create an administrator account (asks for the password interactively)';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Name');
        $email = $this->option('email') ?: $this->ask('E-Mail-Adresse');
        $password = $this->secret('Passwort');
        $confirmation = $this->secret('Passwort wiederholen');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // A fresh installation has no roles yet
        if (! Role::where('name', 'admin')->exists()) {
            $this->call('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $user->assignRole('admin');

        $this->info("Administrator {$email} wurde angelegt.");

        return self::SUCCESS;
    }
}
