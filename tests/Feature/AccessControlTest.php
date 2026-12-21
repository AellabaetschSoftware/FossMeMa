<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    /**
     * Routes that are reachable without being logged in.
     * There is deliberately no self-registration: users are created by admins (users.create).
     */
    private const PUBLIC_URIS = [
        '/', 'up', 'login', 'forgot-password', 'reset-password', 'reset-password/{token}', 'storage/{path}', 'lizenzen',
    ];

    /**
     * State-changing routes of logged-in users that need no permission
     * because they only affect the user's own account or session.
     */
    private const SELF_SERVICE_URIS = [
        'logout', 'dark-mode/toggle', 'profile', 'password', 'confirm-password', 'email/verification-notification',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function routes(): array
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            $routes[] = [
                'uri' => $route->uri(),
                'methods' => array_diff($route->methods(), ['HEAD']),
                'name' => $route->getName(),
                'auth' => in_array('auth', $middleware, true),
                // The update's finishing step is bound to the admin role: it must work before the new permission exists
                'permission' => collect($middleware)->first(fn ($m) => is_string($m) && (str_starts_with($m, 'permission:') || $m === 'role:admin')),
            ];
        }

        return $routes;
    }

    public function test_every_route_requires_login_except_the_public_ones(): void
    {
        $unprotected = collect($this->routes())
            // The setup wizard has no login by nature; once the installation is finished it answers 404 (InstallerBootstrapTest)
            ->reject(fn ($r) => $r['auth'] || in_array($r['uri'], self::PUBLIC_URIS, true) || $r['uri'] === 'install' || str_starts_with($r['uri'], 'install/'))
            ->map(fn ($r) => implode('|', $r['methods']).' '.$r['uri'])
            ->values()
            ->all();

        $this->assertSame([], $unprotected, 'Routes without the auth middleware');
    }

    public function test_every_state_changing_route_needs_a_permission(): void
    {
        $unprotected = collect($this->routes())
            ->filter(fn ($r) => $r['auth'] && array_diff($r['methods'], ['GET']))
            ->reject(fn ($r) => $r['permission'] || in_array($r['uri'], self::SELF_SERVICE_URIS, true) || str_starts_with($r['uri'], 'verify-email'))
            ->map(fn ($r) => implode('|', $r['methods']).' '.$r['uri'])
            ->values()
            ->all();

        $this->assertSame([], $unprotected, 'State-changing routes without a permission middleware');
    }

    public function test_viewing_a_list_does_not_allow_editing_roles(): void
    {
        $routes = collect($this->routes())->keyBy('name');

        $this->assertSame('permission:users.view', $routes['roles.index']['permission']);
        $this->assertSame('permission:users.edit', $routes['roles.edit']['permission']);
        $this->assertSame('permission:users.edit', $routes['roles.update']['permission']);
    }

    public function test_self_registration_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Eindringling',
            'email' => 'eindringling@example.com',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
        ])->assertStatus(404);

        $this->assertNull(User::where('email', 'eindringling@example.com')->first());
        $this->assertFalse(Route::has('register'));
    }

    public function test_only_users_with_the_create_permission_can_add_users(): void
    {
        $payload = [
            'name' => 'Neu',
            'email' => 'neu@example.com',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'role' => 'readonly',
        ];

        foreach (['board', 'department_head', 'readonly'] as $role) {
            $this->actingAs($this->userWithRole($role))->post(route('users.store'), $payload)->assertForbidden();
        }
        $this->assertNull(User::where('email', 'neu@example.com')->first());

        $delegate = User::factory()->create();
        $delegate->givePermissionTo('users.create');
        $this->actingAs($delegate)->post(route('users.store'), $payload)->assertRedirect(route('users.index'));
        $this->assertNotNull(User::where('email', 'neu@example.com')->first());
    }

    public function test_guests_are_redirected_to_the_login(): void
    {
        foreach (['dashboard', 'members.index', 'billing-runs.index', 'users.index', 'settings.edit', 'audit-logs.index', 'profile.edit'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }

        $this->post(route('billing-runs.store'), [])->assertRedirect(route('login'));
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{0: string, 1: array<string, int>}> route => expected status per role
     */
    public static function listPages(): array
    {
        // role order: admin, board, department_head, readonly
        return [
            'dashboard' => ['dashboard', [200, 200, 200, 200]],
            'members' => ['members.index', [200, 200, 200, 403]],
            'member create' => ['members.create', [200, 200, 200, 403]],
            'member export' => ['members.export', [200, 200, 403, 403]],
            'departments' => ['departments.index', [200, 200, 200, 403]],
            'department create' => ['departments.create', [200, 403, 403, 403]],
            'one-time fees' => ['one-time-fees.index', [200, 200, 403, 403]],
            'billing runs' => ['billing-runs.index', [200, 200, 403, 403]],
            'billing run create' => ['billing-runs.create', [200, 200, 403, 403]],
            'sepa exports' => ['sepa-exports.index', [200, 200, 403, 403]],
            'correspondence' => ['correspondence.index', [200, 200, 200, 403]],
            'templates' => ['templates.index', [200, 200, 200, 403]],
            'template create' => ['templates.create', [200, 403, 403, 403]],
            'club data' => ['club.edit', [200, 200, 403, 403]],
            'settings' => ['settings.edit', [200, 403, 403, 403]],
            'users' => ['users.index', [200, 403, 403, 403]],
            'roles' => ['roles.index', [200, 403, 403, 403]],
            'audit log' => ['audit-logs.index', [200, 200, 403, 403]],
        ];
    }

    /**
     * @param  array<int, int>  $expected
     */
    #[DataProvider('listPages')]
    public function test_role_permission_matrix(string $routeName, array $expected): void
    {
        $this->completeClub();

        foreach (['admin', 'board', 'department_head', 'readonly'] as $i => $role) {
            $status = $this->actingAs($this->userWithRole($role))->get(route($routeName))->getStatusCode();

            $this->assertSame($expected[$i], $status, "$role on $routeName");
        }
    }

    public function test_a_user_who_may_only_view_users_cannot_change_roles(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo('users.view');
        $role = Role::findByName('readonly');

        $this->actingAs($viewer)->get(route('roles.index'))->assertOk();
        $this->actingAs($viewer)->get(route('roles.edit', $role))->assertForbidden();
        $this->actingAs($viewer)->put(route('roles.update', $role), ['permissions' => ['users.delete']])->assertForbidden();

        $this->assertCount(0, $role->fresh()->permissions);
    }

    public function test_admin_can_change_role_permissions(): void
    {
        $role = Role::findByName('readonly');

        $this->actingAs($this->userWithRole('admin'))
            ->put(route('roles.update', $role), ['permissions' => ['members.view']])
            ->assertRedirect(route('roles.index'));

        $this->assertSame(['members.view'], $role->fresh()->permissions->pluck('name')->all());
    }

    public function test_deactivated_users_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, AuditLog::where('action', 'login_failed')->count());
        $this->assertSame(0, AuditLog::where('action', 'login')->count());
    }

    public function test_a_user_who_is_deactivated_while_logged_in_is_logged_out(): void
    {
        $user = $this->userWithRole('admin');
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->update(['is_active' => false]);

        $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_reactivated_users_can_log_in_again(): void
    {
        $user = User::factory()->inactive()->create();
        $user->update(['is_active' => true]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_delete_themselves(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertSessionHas('error');

        $this->assertNotNull($admin->fresh());
    }

    public function test_admin_can_create_update_and_delete_users(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Neu Benutzer',
            'email' => 'neu@example.com',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'role' => 'board',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $created = User::where('email', 'neu@example.com')->first();
        $this->assertTrue($created->hasRole('board'));
        $this->assertTrue($created->is_active);

        $this->actingAs($admin)->put(route('users.update', $created), [
            'name' => 'Neu Benutzer',
            'email' => 'neu@example.com',
            'role' => 'readonly',
        ])->assertRedirect(route('users.index'));

        $created->refresh();
        $this->assertTrue($created->hasRole('readonly'));
        $this->assertFalse($created->hasRole('board'));
        $this->assertFalse($created->is_active, 'An unchecked "active" box deactivates the user');

        $this->actingAs($admin)->delete(route('users.destroy', $created))->assertRedirect(route('users.index'));
        $this->assertNull(User::find($created->id));
    }

    public function test_user_creation_rejects_unknown_roles_and_weak_passwords(): void
    {
        $this->actingAs($this->userWithRole('admin'))->post(route('users.store'), [
            'name' => 'X',
            'email' => 'x@example.com',
            'password' => '123',
            'password_confirmation' => '123',
            'role' => 'superuser',
        ])->assertSessionHasErrors(['password', 'role']);

        $this->assertNull(User::where('email', 'x@example.com')->first());
    }

    public function test_files_on_the_local_disk_are_not_publicly_downloadable(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('sepa/secret.xml', '<xml>iban</xml>');

        $status = $this->get('/storage/sepa/secret.xml')->getStatusCode();

        $this->assertContains($status, [403, 404]);
    }

    public function test_settings_page_is_only_changeable_with_the_edit_permission(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo('settings.view');

        $this->actingAs($viewer)->get(route('settings.edit'))->assertOk();
        $this->actingAs($viewer)->put(route('settings.update'), [])->assertForbidden();
        $this->assertSame('de', Setting::get('app', 'language'));
    }
}
