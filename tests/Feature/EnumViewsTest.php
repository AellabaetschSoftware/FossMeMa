<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * Status, billing cycle and payment method are enums. A view that still compared them with strings would
 * show nothing instead of failing, so these tests look at what the pages really display.
 */
class EnumViewsTest extends TestCase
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

    public function test_the_member_list_shows_status_badge_and_payment_method(): void
    {
        $active = $this->member(null, ['last_name' => 'Aktiver']);
        $this->sepaPayment($active);
        $exited = $this->member(null, ['last_name' => 'Ausgetretener', 'status' => 'exited']);
        $this->payment($exited, 'cash');

        $response = $this->actingAs($this->admin())->get(route('members.index'))->assertOk();

        $response->assertSeeInOrder(['Aktiver', 'Aktiv', 'SEPA-Lastschrift']);
        $response->assertSeeInOrder(['Ausgetretener', 'Ausgetreten', 'Bar']);
    }

    public function test_the_member_page_shows_status_cycle_and_payment_details(): void
    {
        $sepa = $this->member(null, ['billing_cycle' => 'quarterly', 'status' => 'passive']);
        $this->sepaPayment($sepa, ['mandate_reference' => 'MANDAT-4711']);

        $this->actingAs($this->admin())->get(route('members.show', $sepa))
            ->assertOk()
            ->assertSee('Passiv')
            ->assertSee('Quartalsweise')
            ->assertSee('SEPA-Lastschrift')
            ->assertSee('MANDAT-4711')
            ->assertSee('Kontoinhaber');

        $cash = $this->member(null, ['billing_cycle' => 'monthly']);
        $this->payment($cash, 'cash');

        $this->actingAs($this->admin())->get(route('members.show', $cash))
            ->assertOk()
            ->assertSee('Monatlich')
            ->assertSee('Bar')
            ->assertDontSee('Kontoinhaber')
            ->assertDontSee('Mandatsreferenz');
    }

    public function test_the_edit_form_preselects_the_saved_values(): void
    {
        $member = $this->member(null, ['billing_cycle' => 'halfyearly', 'status' => 'exited']);
        $this->payment($member, 'bank_transfer');

        $html = $this->actingAs($this->admin())->get(route('members.edit', $member))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="exited"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="halfyearly"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="bank_transfer"\s+selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="active"\s+selected/', $html);
        $this->assertStringContainsString("method: 'bank_transfer'", $html);
    }

    public function test_the_create_form_offers_all_choices_with_sensible_defaults(): void
    {
        $html = $this->actingAs($this->admin())->get(route('members.create'))->assertOk()->getContent();

        foreach (BillingCycle::cases() as $cycle) {
            $this->assertStringContainsString('value="'.$cycle->value.'"', $html);
            $this->assertStringContainsString($cycle->label(), $html);
        }
        foreach (PaymentMethod::cases() as $method) {
            $this->assertStringContainsString($method->label(), $html);
        }

        $this->assertMatchesRegularExpression('/<option value="active"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="yearly"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="sepa_debit"\s+selected/', $html);
        // A new member can be active or passive; leaving and death are recorded later
        $this->assertStringContainsString('value="passive"', $html);
        $this->assertStringNotContainsString('value="exited"', $html);
        $this->assertStringNotContainsString('value="deceased"', $html);
    }

    public function test_the_member_filter_keeps_the_selected_status_and_cycle(): void
    {
        $html = $this->actingAs($this->admin())->get(route('members.index', ['status' => 'passive', 'billing_cycle' => 'monthly']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="passive"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="monthly"\s+selected/', $html);
    }

    public function test_the_new_billing_run_form_lists_the_cycles(): void
    {
        $this->actingAs($this->admin())->get(route('billing-runs.create'))
            ->assertOk()
            ->assertSee('Monatlich')
            ->assertSee('Quartalsweise')
            ->assertSee('Halbjährlich')
            ->assertSee('Jährlich');
    }

    public function test_the_billing_run_preview_shows_the_payment_method_of_each_member(): void
    {
        $fee = $this->feeStructure($this->department());
        $member = $this->member($fee, ['last_name' => 'Lastschrift']);
        $this->sepaPayment($member);
        $cash = $this->member($fee, ['last_name' => 'Barzahler']);
        $this->payment($cash, 'cash');
        $run = $this->billingRun(['status' => 'preview']);

        $this->actingAs($this->admin())->get(route('billing-runs.show', $run))
            ->assertOk()
            ->assertSeeInOrder(['Lastschrift', 'SEPA-Lastschrift'])
            ->assertSeeInOrder(['Barzahler', 'Bar']);
    }

    public function test_the_attributes_are_enums_and_invalid_input_is_rejected(): void
    {
        $member = $this->member(null, ['billing_cycle' => 'yearly']);

        $this->assertSame(MemberStatus::Active, $member->fresh()->status);
        $this->assertSame(BillingCycle::Yearly, $member->fresh()->billing_cycle);

        $this->actingAs($this->admin())->put(route('members.update', $member), [
            'first_name' => 'A', 'last_name' => 'B', 'entry_date' => '2024-01-01',
            'status' => 'inactive', 'billing_cycle' => 'weekly', 'payment_method' => 'paypal',
        ])->assertSessionHasErrors(['status', 'billing_cycle', 'payment_method']);

        $this->assertInstanceOf(Member::class, $member->fresh());
        $this->assertSame(MemberStatus::Active, $member->fresh()->status);
    }
}
