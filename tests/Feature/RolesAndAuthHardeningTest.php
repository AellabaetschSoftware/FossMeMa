<?php

namespace Tests\Feature;

use App\Enums\CorrespondenceType;
use App\Enums\RecipientStatus;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;
use App\Services\CorrespondenceService;
use App\Support\RoleHierarchy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * Regression tests for part 2 of the security review: privilege escalation, last administrator,
 * password and login hardening, scoped routes and exception messages.
 */
class RolesAndAuthHardeningTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    private const STRONG = 'Ein-sicheres-Passwort-2026';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    /** A user who may manage users, but has no administrator rights. */
    private function userManager(): User
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo(['users.view', 'users.create', 'users.edit', 'users.delete']);

        return $manager;
    }

    // ---- privilege escalation ------------------------------------------------------------------

    public function test_a_user_manager_cannot_create_an_administrator(): void
    {
        $manager = $this->userManager();

        $this->actingAs($manager)->post(route('users.store'), [
            'name' => 'Neuer Admin', 'email' => 'neu@example.org', 'role' => 'admin',
            'password' => self::STRONG, 'password_confirmation' => self::STRONG,
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'neu@example.org']);
    }

    public function test_the_role_list_only_offers_roles_within_reach(): void
    {
        $manager = $this->userManager();

        $this->actingAs($manager)->get(route('users.create'))
            ->assertOk()
            ->assertDontSee('value="admin"', false)
            ->assertSee('value="readonly"', false);

        $this->actingAs($this->userWithRole('admin'))->get(route('users.create'))->assertSee('value="admin"', false);
    }

    public function test_a_user_manager_cannot_take_over_an_administrator_account(): void
    {
        $manager = $this->userManager();
        $admin = $this->userWithRole('admin');

        $this->actingAs($manager)->get(route('users.edit', $admin))->assertForbidden();
        $this->actingAs($manager)->put(route('users.update', $admin), [
            'name' => 'x', 'email' => 'takeover@example.org', 'role' => 'admin',
            'password' => self::STRONG, 'password_confirmation' => self::STRONG,
        ])->assertForbidden();
        $this->actingAs($manager)->delete(route('users.destroy', $admin))->assertForbidden();

        $this->assertNotSame('takeover@example.org', $admin->fresh()->email);
        $this->assertNull($admin->fresh()->deleted_at);
    }

    public function test_the_user_list_hides_actions_for_accounts_out_of_reach(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($this->userManager())->get(route('users.index'))->assertOk()->assertDontSee(route('users.edit', $admin));
        $this->actingAs($this->userWithRole('admin'))->get(route('users.index'))->assertSee(route('users.edit', $admin));
    }

    public function test_the_administrator_role_cannot_be_changed(): void
    {
        $admin = $this->userWithRole('admin');
        $role = Role::findByName('admin');
        $count = $role->permissions()->count();

        $this->actingAs($admin)->get(route('roles.edit', $role))->assertRedirect(route('roles.index'))->assertSessionHas('error');
        $this->actingAs($admin)->put(route('roles.update', $role), ['permissions' => ['members.view']])->assertSessionHas('error');

        $this->assertSame($count, $role->fresh()->permissions()->count());
    }

    public function test_nobody_can_grant_permissions_they_do_not_have(): void
    {
        $manager = $this->userManager();
        $role = Role::findByName('readonly');

        // The manager holds users.view but not billing.run
        $this->actingAs($manager)->put(route('roles.update', $role), ['permissions' => ['users.view', 'billing.run']])
            ->assertSessionHasErrors('permissions');
        $this->assertFalse($role->fresh()->hasPermissionTo('billing.run'));

        $this->actingAs($manager)->put(route('roles.update', $role), ['permissions' => ['users.view']])->assertSessionHasNoErrors();
        $this->assertTrue($role->fresh()->hasPermissionTo('users.view'));
    }

    // ---- last administrator ----------------------------------------------------------------------

    public function test_the_last_active_administrator_cannot_be_deactivated_or_demoted(): void
    {
        $admin = $this->userWithRole('admin');
        $this->assertTrue(RoleHierarchy::isLastActiveAdmin($admin));

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'admin',
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'board', 'is_active' => 1,
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_with_a_second_administrator_the_first_can_be_demoted(): void
    {
        $first = $this->userWithRole('admin');
        $this->userWithRole('admin');
        $this->assertFalse(RoleHierarchy::isLastActiveAdmin($first));

        $this->actingAs($first)->put(route('users.update', $first), [
            'name' => $first->name, 'email' => $first->email, 'role' => 'board', 'is_active' => 1,
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->assertTrue($first->fresh()->hasRole('board'));
    }

    public function test_the_last_administrator_cannot_delete_their_own_account(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNull($admin->fresh()->deleted_at);
    }

    // ---- sessions ---------------------------------------------------------------------------------

    public function test_sessions_of_a_user_end_when_the_password_is_changed_by_an_administrator(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->userWithRole('admin');
        $user = User::factory()->create();
        $user->assignRole('readonly');
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'role' => 'readonly', 'is_active' => 1,
            'password' => self::STRONG, 'password_confirmation' => self::STRONG,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'abc']);
    }

    // ---- passwords --------------------------------------------------------------------------------

    public function test_passwords_need_twelve_characters_with_mixed_case_and_a_digit(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['Kurz1Ab', 'nurkleinbuchstaben123', 'NURGROSSBUCHSTABEN123', 'OhneZahlenImPasswort'] as $weak) {
            $this->actingAs($admin)->post(route('users.store'), [
                'name' => 'T', 'email' => 't@example.org', 'role' => 'readonly',
                'password' => $weak, 'password_confirmation' => $weak,
            ])->assertSessionHasErrors('password');
        }

        $this->assertDatabaseMissing('users', ['email' => 't@example.org']);
    }

    public function test_users_created_by_an_administrator_must_change_their_password(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Neu', 'email' => 'neu@example.org', 'role' => 'readonly',
            'password' => self::STRONG, 'password_confirmation' => self::STRONG,
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'neu@example.org')->firstOrFail();
        $this->assertTrue($user->must_change_password);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('profile.edit'));
        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('neues Passwort');

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => self::STRONG,
            'password' => 'Mein-eigenes-Passwort-7', 'password_confirmation' => 'Mein-eigenes-Passwort-7',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
    }

    public function test_the_administrator_can_leave_the_password_change_off(): void
    {
        $this->actingAs($this->userWithRole('admin'))->post(route('users.store'), [
            'name' => 'Neu', 'email' => 'neu@example.org', 'role' => 'readonly', 'must_change_password' => '0',
            'password' => self::STRONG, 'password_confirmation' => self::STRONG,
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::where('email', 'neu@example.org')->firstOrFail()->must_change_password);
    }

    public function test_changing_the_email_address_needs_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neuer Name', 'email' => $user->email])->assertSessionHasNoErrors();
        $this->assertSame('Neuer Name', $user->fresh()->name);

        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neuer Name', 'email' => 'neu@example.org'])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neuer Name', 'email' => 'neu@example.org', 'current_password' => 'falsch'])->assertSessionHasErrors('current_password');
        $this->assertNotSame('neu@example.org', $user->fresh()->email);

        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Neuer Name', 'email' => 'neu@example.org', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('neu@example.org', $user->fresh()->email);
    }

    // ---- login and reset -------------------------------------------------------------------------

    public function test_the_reset_request_answers_the_same_for_known_and_unknown_addresses(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $message = __('passwords.sent_generic');

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status', $message)->assertSessionHasNoErrors();
        $this->post('/forgot-password', ['email' => 'unbekannt@example.org'])->assertSessionHas('status', $message)->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_deactivated_accounts_get_no_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->inactive()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status', __('passwords.sent_generic'));

        Notification::assertNothingSent();
    }

    public function test_reset_requests_are_rate_limited(): void
    {
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'a@example.org'])->assertSessionHasNoErrors();
        }

        $this->post('/forgot-password', ['email' => 'a@example.org'])->assertStatus(429);
    }

    public function test_the_unused_verification_and_confirmation_routes_are_gone(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/verify-email')->assertNotFound();
        $this->actingAs($user)->get('/confirm-password')->assertNotFound();
    }

    // ---- scoped routes and fee structures -----------------------------------------------------------

    public function test_nested_routes_only_resolve_children_of_the_given_parent(): void
    {
        $admin = $this->userWithRole('admin');
        $a = $this->department('A-Abteilung');
        $b = $this->department('B-Abteilung');
        $feeOfB = $this->feeStructure($b);

        $this->actingAs($admin)->get(route('departments.fee-structures.edit', [$b, $feeOfB]))->assertOk();
        $this->actingAs($admin)->get(route('departments.fee-structures.edit', [$a, $feeOfB]))->assertNotFound();

        $runA = $this->billingRun();
        $runB = $this->billingRun();
        $member = $this->member();
        $invoice = Invoice::create([
            'billing_run_id' => $runB->id, 'member_id' => $member->id, 'invoice_number' => 'RE-1',
            'total_amount' => 10, 'status' => 'open', 'payment_method' => 'cash', 'due_date' => '2026-02-01',
        ]);

        $this->actingAs($admin)->get(route('billing-runs.invoice-detail', [$runB, $invoice]))->assertOk();
        $this->actingAs($admin)->get(route('billing-runs.invoice-detail', [$runA, $invoice]))->assertNotFound();
    }

    public function test_a_member_cannot_get_the_fee_structure_of_another_department(): void
    {
        $admin = $this->userWithRole('admin');
        $a = $this->department('A-Abteilung');
        $b = $this->department('B-Abteilung');
        $feeOfB = $this->feeStructure($b);

        $this->actingAs($admin)->post(route('members.store'), [
            'member_number' => 'M-9000', 'first_name' => 'Anna', 'last_name' => 'Test',
            'entry_date' => '2026-01-01', 'status' => 'active', 'billing_cycle' => 'yearly', 'payment_method' => 'cash',
            'departments' => [['department_id' => $a->id, 'fee_structure_id' => $feeOfB->id, 'joined_at' => '2026-01-01']],
        ])->assertSessionHasErrors('departments.0.fee_structure_id');

        $this->assertDatabaseMissing('members', ['member_number' => 'M-9000']);

        $this->actingAs($admin)->post(route('members.store'), [
            'member_number' => 'M-9001', 'first_name' => 'Anna', 'last_name' => 'Test',
            'entry_date' => '2026-01-01', 'status' => 'active', 'billing_cycle' => 'yearly', 'payment_method' => 'cash',
            'departments' => [['department_id' => $b->id, 'fee_structure_id' => $feeOfB->id, 'joined_at' => '2026-01-01']],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('members', ['member_number' => 'M-9001']);
    }

    // ---- exception messages ---------------------------------------------------------------------------

    public function test_a_failed_mail_does_not_show_the_transport_error(): void
    {
        $member = $this->member(null, ['email' => 'empfaenger@example.org']);
        $log = app(CorrespondenceService::class)->createCorrespondence(CorrespondenceType::Email, null, 'Betreff', '<p>Text</p>', [$member->id], User::factory()->create()->id);
        Mail::shouldReceive('html')->andThrow(new \RuntimeException('Connection to smtp.intern.example:587 refused'));

        $response = $this->actingAs($this->userWithRole('board'))->post(route('correspondence.send', $log));

        $response->assertSessionMissing('error');
        $recipient = $log->recipients()->firstOrFail();
        $this->assertSame(RecipientStatus::Failed, $recipient->status);
        $this->assertStringNotContainsString('smtp.intern', (string) $recipient->error_message);
        $this->assertStringNotContainsString('smtp.intern', (string) json_encode(session()->all()));
    }
}
