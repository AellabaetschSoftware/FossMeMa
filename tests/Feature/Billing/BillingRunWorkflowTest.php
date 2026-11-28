<?php

namespace Tests\Feature\Billing;

use App\Enums\BillingRunStatus;
use App\Models\BillingRun;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class BillingRunWorkflowTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jahresbeitrag 2026',
            'billing_cycle' => 'yearly',
            'period_from' => '2026-01-01',
            'period_to' => '2026-12-31',
            'due_date' => '2026-02-01',
            'include_one_time_fees' => '1',
        ], $overrides);
    }

    public function test_store_creates_a_draft_for_the_current_user(): void
    {
        $user = $this->userWithRole('board');

        $response = $this->actingAs($user)->post(route('billing-runs.store'), $this->validPayload());

        $run = BillingRun::first();
        $response->assertRedirect(route('billing-runs.show', $run));
        $this->assertSame(BillingRunStatus::Draft, $run->status);
        $this->assertSame($user->id, $run->created_by);
        $this->assertTrue($run->include_one_time_fees);
    }

    public function test_store_validates_the_input(): void
    {
        $this->actingAs($this->userWithRole('board'))
            ->post(route('billing-runs.store'), $this->validPayload([
                'name' => '',
                'billing_cycle' => 'weekly',
                'period_to' => '2025-12-31',
                'due_date' => '2025-12-01',
            ]))
            ->assertSessionHasErrors(['name', 'billing_cycle', 'period_to', 'due_date']);

        $this->assertSame(0, BillingRun::count());
    }

    public function test_full_workflow_from_draft_to_executed(): void
    {
        $fee = $this->feeStructure($this->department());
        $this->member($fee);
        $user = $this->userWithRole('board');
        $run = $this->billingRun();

        $this->actingAs($user)->post(route('billing-runs.preview', $run))->assertRedirect();
        $run->refresh();
        $this->assertSame(BillingRunStatus::Preview, $run->status);
        $this->assertEquals(120, $run->total_amount);
        $this->assertSame(1, $run->total_members);

        $this->actingAs($user)->post(route('billing-runs.confirm', $run))->assertRedirect();
        $run->refresh();
        $this->assertSame(BillingRunStatus::Confirmed, $run->status);
        $this->assertSame($user->id, $run->confirmed_by);

        $this->actingAs($user)->post(route('billing-runs.execute', $run))->assertRedirect();
        $run->refresh();
        $this->assertSame(BillingRunStatus::Executed, $run->status);
        $this->assertSame(1, Invoice::count());
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $this->member($this->feeStructure($this->department()));
        $user = $this->userWithRole('board');
        $draft = $this->billingRun(['status' => 'draft']);

        // draft cannot be confirmed or executed directly
        $this->actingAs($user)->post(route('billing-runs.confirm', $draft))->assertSessionHas('error');
        $this->actingAs($user)->post(route('billing-runs.execute', $draft))->assertSessionHas('error');
        $this->assertSame(BillingRunStatus::Draft, $draft->fresh()->status);

        // a preview cannot be executed without confirmation
        $preview = $this->billingRun(['status' => 'preview']);
        $this->actingAs($user)->post(route('billing-runs.execute', $preview))->assertSessionHas('error');
        $this->assertSame(BillingRunStatus::Preview, $preview->fresh()->status);

        $this->assertSame(0, Invoice::count());
    }

    public function test_an_executed_run_cannot_be_executed_again(): void
    {
        $this->member($this->feeStructure($this->department()));
        $user = $this->userWithRole('board');
        $run = $this->billingRun(['status' => 'confirmed']);

        $this->actingAs($user)->post(route('billing-runs.execute', $run));
        $this->actingAs($user)->post(route('billing-runs.execute', $run))->assertSessionHas('error');

        $this->assertSame(1, Invoice::count());
    }

    public function test_preview_is_only_possible_for_drafts(): void
    {
        $run = $this->billingRun(['status' => 'confirmed']);

        $this->actingAs($this->userWithRole('board'))
            ->post(route('billing-runs.preview', $run))
            ->assertSessionHas('error');

        $this->assertSame(BillingRunStatus::Confirmed, $run->fresh()->status);
    }

    public function test_open_runs_can_be_cancelled_but_finished_ones_not(): void
    {
        $user = $this->userWithRole('board');

        foreach (['draft', 'preview', 'confirmed'] as $status) {
            $run = $this->billingRun(['status' => $status]);
            $this->actingAs($user)->post(route('billing-runs.cancel', $run))->assertSessionHas('success');
            $this->assertSame(BillingRunStatus::Cancelled, $run->fresh()->status, "$status should be cancellable");
        }

        foreach (['executed', 'cancelled'] as $status) {
            $run = $this->billingRun(['status' => $status]);
            $this->actingAs($user)->post(route('billing-runs.cancel', $run))->assertSessionHas('error');
            $this->assertSame(BillingRunStatus::from($status), $run->fresh()->status);
        }
    }

    public function test_confirmation_needs_its_own_permission(): void
    {
        $run = $this->billingRun(['status' => 'preview']);
        $planner = $this->userWithRole('department_head');
        $planner->givePermissionTo(['billing.view', 'billing.run']);

        $this->actingAs($planner)->post(route('billing-runs.confirm', $run))->assertForbidden();
        $this->assertSame(BillingRunStatus::Preview, $run->fresh()->status);

        $planner->givePermissionTo('billing.confirm');
        $this->actingAs($planner->fresh())->post(route('billing-runs.confirm', $run))->assertRedirect();
        $this->assertSame(BillingRunStatus::Confirmed, $run->fresh()->status);
    }

    public function test_users_without_billing_permissions_are_blocked(): void
    {
        $run = $this->billingRun(['status' => 'confirmed']);
        $user = $this->userWithRole('department_head');

        $this->actingAs($user)->get(route('billing-runs.index'))->assertForbidden();
        $this->actingAs($user)->get(route('billing-runs.show', $run))->assertForbidden();
        $this->actingAs($user)->post(route('billing-runs.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($user)->post(route('billing-runs.execute', $run))->assertForbidden();
        $this->actingAs($user)->post(route('billing-runs.cancel', $run))->assertForbidden();

        $this->assertSame(0, Invoice::count());
        $this->assertSame(BillingRunStatus::Confirmed, $run->fresh()->status);
    }

    public function test_run_pages_render_for_a_user_with_billing_permissions(): void
    {
        $fee = $this->feeStructure($this->department());
        $this->member($fee);
        $user = $this->userWithRole('board');
        $draft = $this->billingRun();

        $this->actingAs($user)->get(route('billing-runs.index'))->assertOk()->assertSee('Jahresbeitrag 2026');
        $this->actingAs($user)->get(route('billing-runs.create'))->assertOk();
        $this->actingAs($user)->get(route('billing-runs.show', $draft))->assertOk();

        $this->actingAs($user)->post(route('billing-runs.execute', $this->billingRun(['status' => 'confirmed'])));
        $executed = BillingRun::where('status', 'executed')->first();
        $invoice = $executed->invoices()->first();

        $this->actingAs($user)->get(route('billing-runs.invoices', $executed))->assertOk()->assertSee($invoice->invoice_number);
        $this->actingAs($user)->get(route('billing-runs.invoice-detail', [$executed, $invoice]))->assertOk();
    }
}
