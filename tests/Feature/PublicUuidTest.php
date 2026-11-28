<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * URLs must not contain guessable sequential ids: every routable record is addressed by a random UUID.
 */
class PublicUuidTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    public function test_every_model_bound_in_a_route_uses_the_uuid_as_route_key(): void
    {
        $models = [];

        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('uses');

            if (! is_string($action) || ! str_contains($action, '@')) {
                continue;
            }

            [$controller, $method] = explode('@', $action);

            foreach ((new ReflectionMethod($controller, $method))->getParameters() as $parameter) {
                $type = $parameter->getType();

                if ($type instanceof ReflectionNamedType && is_a($type->getName(), Model::class, true)) {
                    $models[$type->getName()] = true;
                }
            }
        }

        $this->assertNotEmpty($models);

        foreach (array_keys($models) as $class) {
            $this->assertSame('uuid', (new $class)->getRouteKeyName(), $class.' is bound in a route but does not use the uuid');
        }
    }

    public function test_new_records_get_a_random_uuid_and_the_route_uses_it(): void
    {
        $member = $this->member();

        $this->assertTrue(Str::isUuid($member->uuid));
        $this->assertSame($member->uuid, $member->getRouteKey());
        $this->assertStringContainsString($member->uuid, route('members.show', $member));
    }

    public function test_urls_with_the_integer_id_are_not_found(): void
    {
        $admin = $this->userWithRole('admin');
        $member = $this->member();

        $this->actingAs($admin)->get('/members/'.$member->id)->assertNotFound();
        $this->actingAs($admin)->get('/members/'.$member->uuid)->assertOk();
        $this->actingAs($admin)->get('/members/'.$member->id.'/edit')->assertNotFound();
    }

    public function test_roles_are_addressed_by_uuid(): void
    {
        $admin = $this->userWithRole('admin');
        $role = Role::findByName('readonly');

        $this->assertTrue(Str::isUuid($role->uuid));
        $this->actingAs($admin)->get(route('roles.edit', $role))->assertOk();
        $this->actingAs($admin)->get('/roles/'.$role->id.'/edit')->assertNotFound();
    }

    public function test_filters_in_the_query_string_use_uuids(): void
    {
        $admin = $this->userWithRole('admin');
        $fee = $this->feeStructure($this->department('Tennis'));
        $other = $this->feeStructure($this->department('Judo'));
        $member = $this->member($fee, ['last_name' => 'Im-Tennis']);
        $this->member($other, ['last_name' => 'Im-Judo']);

        $this->actingAs($admin)
            ->get(route('members.index', ['department' => $fee->department->uuid]))
            ->assertSee('Im-Tennis')
            ->assertDontSee('Im-Judo');

        $this->actingAs($admin)
            ->get(route('one-time-fees.index', ['member' => $member->uuid]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('audit-logs.index', ['user' => $admin->uuid]))
            ->assertOk();
    }
}
