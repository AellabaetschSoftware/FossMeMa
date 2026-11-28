<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Needed by every installation
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            TemplateSeeder::class,
        ]);

        // Demo data with a known admin password: only for development and tests, never in production.
        // A production installation creates its first admin with `php artisan app:create-admin`.
        if (app()->environment('local', 'testing')) {
            $this->call([
                AdminUserSeeder::class,
                DepartmentSeeder::class,
                FeeStructureSeeder::class,
                MemberSeeder::class,
            ]);
        }
    }
}
