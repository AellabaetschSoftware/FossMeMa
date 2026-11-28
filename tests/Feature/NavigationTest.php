<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    /**
     * @return array<string, array<int, string>> group label => item labels (empty for plain links)
     */
    private function outline(User $user, string $route = 'dashboard'): array
    {
        $outline = [];
        foreach (Navigation::for($user, $route) as $group) {
            $outline[$group['label']] = $group['href'] ? [] : array_column($group['items'], 'label');
        }

        return $outline;
    }

    public function test_admin_sees_all_groups_and_links(): void
    {
        $this->assertSame([
            'Übersicht' => [],
            'Mitglieder' => ['Mitglieder', 'Abteilungen', 'Einmalige Gebühren'],
            'Abrechnung' => ['Abrechnungsläufe', 'SEPA-Exporte'],
            'Kommunikation' => ['Korrespondenz', 'Vorlagen'],
            'Verwaltung' => ['Vereinsdaten', 'Einstellungen', 'Benutzer', 'Rollen', 'Protokoll', 'System-Update'],
        ], $this->outline($this->userWithRole('admin')));
    }

    public function test_board_member_sees_no_user_or_settings_links(): void
    {
        $outline = $this->outline($this->userWithRole('board'));

        $this->assertSame(['Vereinsdaten', 'Protokoll'], $outline['Verwaltung']);
        $this->assertContains('Abrechnungsläufe', $outline['Abrechnung']);
    }

    public function test_department_head_sees_only_what_the_role_allows(): void
    {
        $outline = $this->outline($this->userWithRole('department_head'));

        $this->assertSame(['Übersicht' => [], 'Mitglieder' => ['Mitglieder', 'Abteilungen'], 'Kommunikation' => ['Korrespondenz', 'Vorlagen']], $outline);
    }

    public function test_user_without_permissions_only_sees_the_overview(): void
    {
        $this->assertSame(['Übersicht' => []], $this->outline($this->userWithRole('readonly')));
    }

    public function test_a_group_with_a_single_link_becomes_a_plain_link(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('club.edit');

        $groups = collect(Navigation::for($user, 'dashboard'))->keyBy('label');

        // "Verwaltung" would only contain "Vereinsdaten", so the link takes over its own label
        $this->assertArrayHasKey('Vereinsdaten', $groups);
        $this->assertArrayNotHasKey('Verwaltung', $groups);
        $this->assertSame(route('club.edit'), $groups['Vereinsdaten']['href']);
    }

    public function test_the_active_group_and_link_follow_the_current_route(): void
    {
        $groups = collect(Navigation::for($this->userWithRole('admin'), 'sepa-exports.show'))->keyBy('label');

        $this->assertTrue($groups['Abrechnung']['active']);
        $this->assertFalse($groups['Mitglieder']['active']);
        $this->assertSame(
            ['Abrechnungsläufe' => false, 'SEPA-Exporte' => true],
            collect($groups['Abrechnung']['items'])->pluck('active', 'label')->all(),
        );
    }

    public function test_every_navigation_link_points_to_an_existing_route(): void
    {
        foreach (Navigation::for($this->userWithRole('admin'), 'dashboard') as $group) {
            foreach ($group['items'] as $item) {
                $this->assertStringStartsWith('http', $item['href'], $item['label']);
            }
        }

        $this->assertTrue(Route::has('dashboard'));
    }

    public function test_the_rendered_navigation_marks_the_current_page(): void
    {
        $response = $this->actingAs($this->userWithRole('admin'))->get(route('members.index'));

        $response->assertOk()
            ->assertSee('aria-label="Hauptnavigation"', false)
            ->assertSee('Abrechnungsläufe')
            ->assertSee('aria-current="page"', false);
    }

    public function test_the_user_menu_shows_the_role_and_a_german_theme_toggle(): void
    {
        $user = $this->userWithRole('board');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Vorstand')
            ->assertSee('Dunkler Modus')->assertSee('aria-checked="false"', false)
            ->assertDontSee('Dark Mode')
            ->assertDontSee('Light Mode');

        $user->update(['dark_mode' => true]);
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertSee('aria-checked="true"', false);
    }
}
