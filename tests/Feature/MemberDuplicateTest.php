<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class MemberDuplicateTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'member_number' => 'M-'.random_int(10000, 99999),
            'first_name' => 'Erika',
            'last_name' => 'Muster',
            'date_of_birth' => '1980-05-17',
            'entry_date' => '2024-03-01',
            'status' => 'active',
            'billing_cycle' => 'yearly',
            'payment_method' => 'cash',
        ], $overrides);
    }

    private function existing(): Member
    {
        return $this->member(null, ['first_name' => 'Erika', 'last_name' => 'Muster', 'date_of_birth' => '1980-05-17']);
    }

    public function test_the_same_name_and_birth_date_gives_a_warning_and_saves_nothing(): void
    {
        $existing = $this->existing();
        $count = Member::count();

        $response = $this->actingAs($this->userWithRole('board'))
            ->from(route('members.create'))
            ->post(route('members.store'), $this->payload());

        $response->assertRedirect(route('members.create'))->assertSessionHas('duplicates');
        $this->assertSame($count, Member::count());
        $this->assertSame($existing->uuid, session('duplicates')[0]['uuid']);
    }

    public function test_the_form_lists_the_existing_member_with_a_confirmation(): void
    {
        $existing = $this->existing();
        $user = $this->userWithRole('board');

        $this->actingAs($user)->from(route('members.create'))->post(route('members.store'), $this->payload());

        $this->actingAs($user)->get(route('members.create'))
            ->assertSee('Es gibt bereits ein Mitglied mit demselben Namen und Geburtsdatum')
            ->assertSee(route('members.show', $existing->uuid), false)
            ->assertSee('trotzdem speichern');
    }

    public function test_a_confirmed_duplicate_is_saved(): void
    {
        $this->existing();
        $count = Member::count();

        $this->actingAs($this->userWithRole('board'))
            ->post(route('members.store'), $this->payload(['confirm_duplicate' => '1']))
            ->assertRedirect(route('members.index'));

        $this->assertSame($count + 1, Member::count());
    }

    public function test_case_and_surrounding_spaces_do_not_matter(): void
    {
        $this->existing();

        $this->actingAs($this->userWithRole('board'))
            ->post(route('members.store'), $this->payload(['first_name' => ' ERIKA ', 'last_name' => 'muster']))
            ->assertSessionHas('duplicates');
    }

    public function test_a_different_birth_date_or_name_is_no_duplicate(): void
    {
        $this->existing();
        $user = $this->userWithRole('board');

        $this->actingAs($user)->post(route('members.store'), $this->payload(['date_of_birth' => '1980-05-18']))
            ->assertSessionMissing('duplicates')->assertRedirect(route('members.index'));
        $this->actingAs($user)->post(route('members.store'), $this->payload(['first_name' => 'Erik']))
            ->assertSessionMissing('duplicates')->assertRedirect(route('members.index'));
    }

    public function test_without_a_birth_date_nothing_is_compared(): void
    {
        $this->existing();

        $this->actingAs($this->userWithRole('board'))
            ->post(route('members.store'), $this->payload(['date_of_birth' => null]))
            ->assertSessionMissing('duplicates')->assertRedirect(route('members.index'));
    }

    public function test_a_deleted_member_is_no_duplicate(): void
    {
        $this->existing()->delete();

        $this->actingAs($this->userWithRole('board'))
            ->post(route('members.store'), $this->payload())
            ->assertSessionMissing('duplicates')->assertRedirect(route('members.index'));
    }

    public function test_editing_into_a_duplicate_warns(): void
    {
        $this->existing();
        $other = $this->member(null, ['first_name' => 'Max', 'last_name' => 'Muster', 'date_of_birth' => '1980-05-17']);

        $this->actingAs($this->userWithRole('board'))
            ->from(route('members.edit', $other))
            ->put(route('members.update', $other), $this->payload(['first_name' => 'Erika']))
            ->assertRedirect(route('members.edit', $other))->assertSessionHas('duplicates');

        $this->assertSame('Max', $other->fresh()->first_name);
    }

    public function test_editing_something_else_of_an_existing_pair_is_not_blocked(): void
    {
        $this->existing();
        $twin = $this->member(null, ['first_name' => 'Erika', 'last_name' => 'Muster', 'date_of_birth' => '1980-05-17']);

        $this->actingAs($this->userWithRole('board'))
            ->put(route('members.update', $twin), $this->payload(['city' => 'Hamburg']))
            ->assertSessionMissing('duplicates')->assertRedirect(route('members.show', $twin));
    }

    public function test_a_member_is_not_its_own_duplicate(): void
    {
        $member = $this->existing();

        $this->actingAs($this->userWithRole('board'))
            ->put(route('members.update', $member), $this->payload(['date_of_birth' => '1980-05-17', 'first_name' => 'ERIKA']))
            ->assertSessionMissing('duplicates')->assertRedirect(route('members.show', $member));
    }
}
