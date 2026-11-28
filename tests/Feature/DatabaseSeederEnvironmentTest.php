<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A production installation must never contain an account with a known password or demo members.
 */
class DatabaseSeederEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_database_seeder_creates_no_users_or_demo_data_in_production(): void
    {
        $this->app['env'] = 'production';

        // --force: Laravel asks for a confirmation in production
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertTrue(Role::where('name', 'admin')->exists(), 'roles and permissions are still needed');
        $this->assertSame(0, User::count());
        $this->assertSame(0, Member::count());
        $this->assertDatabaseMissing('users', ['email' => 'admin@fossmema.local']);
    }

    public function test_the_database_seeder_creates_the_development_admin_locally(): void
    {
        $this->assertTrue($this->app->environment('testing'));

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@fossmema.local']);
        $this->assertGreaterThan(0, Member::count());
    }
}
