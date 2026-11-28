<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class ConfirmDialogTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    public function test_every_page_of_the_app_carries_the_shared_dialog_once(): void
    {
        $html = $this->actingAs($this->userWithRole('admin'))->get(route('dashboard'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="confirm-dialog"'));
        $this->assertStringContainsString('data-confirm-cancel', $html);
        foreach (['primary', 'danger', 'success'] as $variant) {
            $this->assertStringContainsString('data-confirm-accept="'.$variant.'"', $html);
        }
        $this->assertSame(1, substr_count($html, '<h1'), 'the dialog title is not a second h1');
    }

    public function test_the_billing_run_actions_ask_with_their_own_wording(): void
    {
        $admin = $this->userWithRole('admin');
        $run = $this->billingRun(['status' => 'confirmed']);

        $html = $this->actingAs($admin)->get(route('billing-runs.show', $run))->assertOk()->getContent();

        $this->assertStringContainsString('data-confirm-title="Abrechnungslauf ausführen"', $html);
        $this->assertStringContainsString('data-confirm-button="Ausführen"', $html);
        $this->assertStringContainsString('data-confirm-variant="danger"', $html);
        $this->assertStringContainsString('data-confirm-title="Abrechnungslauf stornieren"', $html);
    }

    public function test_deleting_asks_with_a_danger_button(): void
    {
        $this->member();

        $html = $this->actingAs($this->userWithRole('admin'))->get(route('members.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-confirm-title="Mitglied löschen"', $html);
        $this->assertStringContainsString('data-confirm-button="Löschen"', $html);
        $this->assertStringContainsString('data-confirm-variant="danger"', $html);
    }
}
