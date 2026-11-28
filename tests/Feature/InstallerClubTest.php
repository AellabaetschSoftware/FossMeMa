<?php

namespace Tests\Feature;

use App\Models\Club;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\EnablesInstaller;
use Tests\TestCase;

class InstallerClubTest extends TestCase
{
    use EnablesInstaller;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->enableInstaller();
    }

    protected function tearDown(): void
    {
        $this->cleanUpInstaller();

        parent::tearDown();
    }

    public function test_the_club_step_is_the_current_one_once_the_tables_exist(): void
    {
        $this->get('/install/club')->assertOk()->assertSee('Ihr Verein');
        $this->get('/install/database')->assertOk();
    }

    public function test_the_club_name_is_required(): void
    {
        $this->post('/install/club', ['name' => ''])->assertSessionHasErrors('name');
        $this->assertSame('', Club::instance()->name);
    }

    public function test_optional_fields_can_stay_empty(): void
    {
        $this->post('/install/club', ['name' => 'Sportverein Musterstadt e.V.'])->assertRedirect(route('install.admin'));

        $this->assertSame('Sportverein Musterstadt e.V.', Club::instance()->name);
    }

    public function test_the_club_is_saved_with_a_cleaned_iban(): void
    {
        $this->post('/install/club', [
            'name' => 'SV Test', 'city' => 'Musterstadt', 'iban' => 'DE89 3704 0044 0532 0130 00', 'bic' => 'COBADEFFXXX', 'creditor_id' => 'DE98ZZZ09999999999',
        ])->assertRedirect(route('install.admin'));

        $club = Club::instance();
        $this->assertSame('DE89370400440532013000', $club->iban);
        $this->assertSame('Musterstadt', $club->city);
    }

    public function test_an_invalid_iban_is_refused(): void
    {
        $this->post('/install/club', ['name' => 'SV Test', 'iban' => 'DE00 1234'])->assertSessionHasErrors('iban');
    }

    public function test_the_admin_step_is_not_reachable_before_the_club_step(): void
    {
        $this->get('/install/admin')->assertRedirect(route('install.club'));
    }

    public function test_fields_outside_the_step_are_ignored(): void
    {
        $this->post('/install/club', ['name' => 'SV Test', 'treasurer_name' => 'Nicht hier'])->assertRedirect();

        $this->assertNull(Club::instance()->treasurer_name);
    }
}
