<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * Creating and editing a member share one form partial; these tests look at what differs between the two modes.
 */
class MemberFormViewsTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    public function test_the_create_form_has_defaults_and_no_exit_fields(): void
    {
        $html = $this->actingAs($this->admin())->get(route('members.create'))->assertOk()->getContent();

        $this->assertStringContainsString('action="'.route('members.store').'"', $html);
        $this->assertStringNotContainsString('name="_method"', $html);
        $this->assertStringContainsString('name="member_number"', $html);
        $this->assertStringContainsString('name="notes"', $html);
        $this->assertStringNotContainsString('name="exit_date"', $html);
        $this->assertStringNotContainsString('name="exit_reason"', $html);
        $this->assertStringContainsString('value="DE"', $html);
        $this->assertStringContainsString('value="'.date('Y-m-d').'"', $html);
        $this->assertStringContainsString('Erstellen', $html);
        $this->assertStringNotContainsString('value="exited"', $html, 'a new member can only be active or passive');
        $this->assertMatchesRegularExpression('/<option value="yearly"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="sepa_debit"\s+selected/', $html);
    }

    public function test_the_edit_form_shows_saved_values_exit_fields_and_the_departments(): void
    {
        $department = $this->department('Fussball');
        $fee = $this->feeStructure($department);
        $member = $this->member($fee, ['first_name' => 'Erika', 'title' => 'Dr.', 'notes' => 'Notiz', 'exit_reason' => 'Umzug']);
        $this->sepaPayment($member, ['account_holder' => 'Erika Muster', 'mandate_reference' => 'MANDAT-X']);
        $member->departments()->syncWithoutDetaching([$department->id => ['fee_structure_id' => $fee->id, 'joined_at' => '2024-02-02']]);

        $html = $this->actingAs($this->admin())->get(route('members.edit', $member))->assertOk()->getContent();

        $this->assertStringContainsString('action="'.route('members.update', $member).'"', $html);
        $this->assertStringContainsString('name="_method" value="PUT"', $html);
        $this->assertStringNotContainsString('name="member_number"', $html, 'the number is shown, not editable');
        $this->assertStringContainsString($member->member_number, $html);
        foreach (['value="Erika"', 'value="Dr."', '>Notiz</textarea>', 'value="Umzug"', 'value="Erika Muster"', 'value="MANDAT-X"', 'name="exit_date"'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringContainsString('"joined_at":"2024-02-02', $html, 'the department assignment is handed to the form');
        $this->assertStringContainsString('Speichern', $html);
        $this->assertStringContainsString('href="'.route('members.show', $member).'"', $html);
    }

    public function test_rejected_input_comes_back_into_the_create_form(): void
    {
        $this->actingAs($this->admin())->from(route('members.create'))
            ->post(route('members.store'), ['member_number' => 'X1', 'first_name' => 'Behalten', 'payment_method' => 'cash', 'status' => 'passive', 'entry_date' => '2020-01-01'])
            ->assertSessionHasErrors('last_name');

        $html = $this->actingAs($this->admin())->get(route('members.create'))->getContent();
        $this->assertStringContainsString('value="Behalten"', $html);
        $this->assertStringContainsString('value="X1"', $html);
        $this->assertMatchesRegularExpression('/<option value="passive"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="cash"\s+selected/', $html);
    }
}
