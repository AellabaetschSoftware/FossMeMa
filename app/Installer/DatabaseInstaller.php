<?php

namespace App\Installer;

use App\Models\Role;
use App\Models\Template;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDOException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Connects to the database the user entered, checks what is in it and sets it up (tables and base data).
 */
class DatabaseInstaller
{
    public const CONNECTION = 'install';

    /**
     * @param  array{host?: string, port?: int|string, database: string, username?: string, password?: string|null, prefix?: string}  $db
     *
     * @throws \RuntimeException with a message for the user
     */
    public function connect(array $db, string $driver = 'mysql'): void
    {
        if ($driver === 'sqlite') {
            $config = ['driver' => 'sqlite', 'database' => $db['database'], 'prefix' => $db['prefix'] ?? '', 'foreign_key_constraints' => true];
        } else {
            $config = array_merge(config('database.connections.mysql'), [
                'host' => $db['host'] ?? '127.0.0.1',
                'port' => (int) ($db['port'] ?? 3306),
                'database' => $db['database'],
                'username' => $db['username'] ?? '',
                'password' => $db['password'] ?? '',
                'prefix' => $db['prefix'] ?? '',
            ]);
        }

        config(['database.connections.'.self::CONNECTION => $config]);
        DB::purge(self::CONNECTION);

        try {
            DB::connection(self::CONNECTION)->getPdo();
        } catch (Throwable $e) {
            throw new \RuntimeException($this->explain($e));
        }
    }

    /**
     * What the connected database holds for this application: nothing (`empty`), a complete earlier run of the
     * setup (`ours`) or something that blocks it (`foreign`). With a table prefix only tables that start with it
     * count: other applications in the same database are none of our business.
     */
    public function state(): string
    {
        $prefix = (string) config('database.connections.'.self::CONNECTION.'.prefix');
        $tables = array_column(Schema::connection(self::CONNECTION)->getTables(), 'name');

        if ($prefix !== '') {
            $tables = array_values(array_filter($tables, fn (string $table) => str_starts_with($table, $prefix)));
        }

        return match (true) {
            $tables === [] => 'empty',
            in_array($prefix.'migrations', $tables, true) && in_array($prefix.'users', $tables, true) => 'ours',
            default => 'foreign',
        };
    }

    /**
     * Creates the tables and the base data (roles, settings, templates). Safe to run again after an interrupted run.
     */
    public function install(): void
    {
        $previous = config('database.default');
        config(['database.default' => self::CONNECTION]);

        try {
            Artisan::call('migrate', ['--force' => true, '--database' => self::CONNECTION]);

            if (! Role::where('name', 'admin')->exists()) {
                $this->seed(RolesAndPermissionsSeeder::class);
            }

            $this->seed(SettingsSeeder::class);

            if (Template::query()->doesntExist()) {
                $this->seed(TemplateSeeder::class);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } finally {
            config(['database.default' => $previous]);
        }
    }

    private function seed(string $seeder): void
    {
        Artisan::call('db:seed', ['--class' => $seeder, '--force' => true, '--database' => self::CONNECTION]);
    }

    private function explain(Throwable $e): string
    {
        $cause = $e instanceof PDOException ? $e : $e->getPrevious();
        $code = $cause instanceof PDOException ? ($cause->errorInfo[1] ?? $cause->getCode()) : 0;

        return match ((int) $code) {
            1045 => 'Benutzername oder Passwort der Datenbank stimmen nicht.',
            1049 => 'Die Datenbank mit diesem Namen existiert nicht. Legen Sie sie in der Verwaltung Ihres Hosters an.',
            2002, 2006 => 'Der Datenbankserver ist unter diesem Namen und Port nicht erreichbar.',
            default => 'Die Verbindung zur Datenbank ist fehlgeschlagen. Bitte prüfen Sie Server, Port, Name, Benutzer und Passwort.',
        };
    }
}
