<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class AuditLogDetailsTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    private function login(User $user): AuditLog
    {
        return AuditLog::create([
            'user_id' => $user->id,
            'action' => 'login',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip_address' => '203.0.113.7',
            'user_agent' => self::CHROME,
        ]);
    }

    public function test_the_detail_page_shows_ip_browser_and_user_agent_of_a_login(): void
    {
        $admin = $this->userWithRole('admin');
        $log = $this->login($admin);

        $this->actingAs($admin)->get(route('audit-logs.show', $log))
            ->assertOk()
            ->assertSee('Protokolleintrag #'.$log->id)
            ->assertSee('203.0.113.7')
            ->assertSee('Chrome 120 auf Windows')
            ->assertSee(self::CHROME)
            ->assertSee('Anmeldung')
            ->assertSee($admin->email)
            ->assertSee('hat sich angemeldet');
    }

    public function test_the_detail_page_shows_before_and_after_values(): void
    {
        $admin = $this->userWithRole('admin');
        $log = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'updated',
            'auditable_type' => Member::class,
            'auditable_id' => 8,
            'old_values' => ['first_name' => 'Hans', 'is_active' => true],
            'new_values' => ['first_name' => 'Johann', 'is_active' => false],
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)->get(route('audit-logs.show', $log))
            ->assertOk()
            ->assertSee('Vorname')
            ->assertSee('Hans')
            ->assertSee('Johann')
            ->assertSee('Ja')
            ->assertSee('Nein')
            ->assertSee('Mitglied #8');
    }

    public function test_entries_without_origin_data_are_still_readable(): void
    {
        $admin = $this->userWithRole('admin');
        $log = AuditLog::create(['action' => 'pruned', 'auditable_type' => AuditLog::class, 'new_values' => ['deleted' => 5, 'older_than' => '2024-11-14']]);

        $this->actingAs($admin)->get(route('audit-logs.show', $log))
            ->assertOk()
            ->assertSee('Nicht erfasst')
            ->assertSee('Gelöschte Einträge')
            ->assertSee('System')
            ->assertSee('Unbekannt');
    }

    public function test_the_list_shows_the_ip_address_and_links_every_entry_to_its_details(): void
    {
        $admin = $this->userWithRole('admin');
        $log = $this->login($admin);

        $this->actingAs($admin)->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('IP-Adresse')
            ->assertSee('203.0.113.7')
            ->assertSee(route('audit-logs.show', $log), false);
    }

    public function test_list_entries_with_list_values_do_not_break_the_page(): void
    {
        $admin = $this->userWithRole('admin');
        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'created',
            'auditable_type' => User::class,
            'auditable_id' => 1,
            'new_values' => ['roles' => ['Vorstand', 'Abteilungsleiter'], 'filters' => ['status' => 'active']],
        ]);

        $this->actingAs($admin)->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Vorstand, Abteilungsleiter')
            ->assertSee('status: active');
    }

    public function test_only_users_with_the_audit_permission_can_open_details(): void
    {
        $admin = $this->userWithRole('admin');
        $log = $this->login($admin);

        $this->actingAs($this->userWithRole('board'))->get(route('audit-logs.show', $log))->assertOk();
        $this->actingAs($this->userWithRole('department_head'))->get(route('audit-logs.show', $log))->assertForbidden();
        $this->actingAs($this->userWithRole('readonly'))->get(route('audit-logs.show', $log))->assertForbidden();
    }

    public function test_guests_and_unknown_entries_are_handled(): void
    {
        $log = $this->login($this->userWithRole('admin'));

        $this->get(route('audit-logs.show', $log))->assertRedirect(route('login'));
        $this->actingAs($this->userWithRole('admin'))->get(route('audit-logs.show', 999999))->assertNotFound();
    }

    public function test_changes_are_normalised_for_display(): void
    {
        $log = new AuditLog([
            'action' => 'updated',
            'old_values' => ['last_name' => 'Alt', 'notes' => null],
            'new_values' => ['last_name' => 'Neu', 'notes' => 'Text', 'flags' => ['a' => 1, 'b' => 2]],
        ]);

        $changes = collect($log->present()->changes())->keyBy('label');

        $this->assertSame('Alt', $changes['Nachname']['old']);
        $this->assertSame('Neu', $changes['Nachname']['new']);
        $this->assertNull($changes['Notizen']['old']);
        $this->assertSame('Text', $changes['Notizen']['new']);
        $this->assertSame('a: 1, b: 2', $changes['flags']['new'], 'unknown fields keep their raw name');
    }

    public function test_the_list_filters_by_action_and_shows_label_and_badge(): void
    {
        $admin = $this->userWithRole('admin');
        $this->login($admin);
        AuditLog::query()->where('action', '!=', 'login')->delete();
        AuditLog::create(['user_id' => $admin->id, 'action' => 'deleted', 'auditable_type' => Member::class, 'auditable_id' => 5]);

        $html = $this->actingAs($admin)->get(route('audit-logs.index', ['action' => 'deleted']))->assertOk()->getContent();

        foreach (AuditAction::cases() as $action) {
            $this->assertStringContainsString('value="'.$action->value.'"', $html);
        }
        $this->assertStringContainsString('<option value="deleted" selected', $html);
        $this->assertStringContainsString('Gelöscht', $html);
        $this->assertStringContainsString('bg-red-100', $html);
        $this->assertStringNotContainsString('Anmeldung</span>', $html, 'the filter is applied');

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('hat sich angemeldet');
    }
}
