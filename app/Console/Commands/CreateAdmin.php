<?php

namespace App\Console\Commands;

use App\Installer\AdminCreator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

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
            AdminCreator::rules(),
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        app(AdminCreator::class)->create($name, $email, $password);

        $this->info("Administrator {$email} wurde angelegt.");

        return self::SUCCESS;
    }
}
