<?php

namespace Tests\Feature;

use App\Models\BillingRun;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Services\Correspondence\PlaceholderResolver;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrespondencePlaceholderTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private BillingRun $run;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingsSeeder::class);

        $user = User::factory()->create();

        $this->member = Member::forceCreate([
            'member_number' => 'M-00001',
            'first_name' => 'Erika',
            'last_name' => 'Muster',
            'entry_date' => '2020-01-01',
        ]);

        $this->run = BillingRun::forceCreate([
            'name' => 'Jahresbeitrag 2026',
            'billing_cycle' => 'yearly',
            'period_from' => '2026-01-01',
            'period_to' => '2026-12-31',
            'due_date' => '2026-02-01',
            'created_by' => $user->id,
        ]);
    }

    private function invoice(string $number, string $status, float $amount, string $due = '2026-02-01'): Invoice
    {
        return Invoice::forceCreate([
            'billing_run_id' => $this->run->id,
            'member_id' => $this->member->id,
            'invoice_number' => $number,
            'total_amount' => $amount,
            'status' => $status,
            'payment_method' => 'sepa_debit',
            'due_date' => $due,
        ]);
    }

    private function replace(string $body): string
    {
        return app(PlaceholderResolver::class)->replace($body, $this->member->fresh());
    }

    public function test_app_placeholders_use_settings(): void
    {
        Setting::set('app', 'app_url', 'https://verein.example.de');
        Setting::set('app', 'app_name', 'Vereinsverwaltung TSV');

        $this->assertSame(
            'Vereinsverwaltung TSV @ https://verein.example.de',
            $this->replace('{{app.name}} @ {{app.url}}'),
        );
    }

    public function test_app_url_falls_back_to_config_when_empty(): void
    {
        config(['app.url' => 'http://fallback.test']);
        Setting::set('app', 'app_url', '');

        $this->assertSame('http://fallback.test', $this->replace('{{app.url}}'));
    }

    public function test_invoice_placeholders_use_latest_unpaid_invoice(): void
    {
        $this->invoice('RE-2025-0001', 'paid', 10.00);
        $open = $this->invoice('RE-2026-0002', 'open', 120.50, '2026-03-15');
        $this->invoice('RE-2026-0003', 'cancelled', 99.00);

        InvoiceItem::forceCreate([
            'invoice_id' => $open->id,
            'type' => 'membership_fee',
            'description' => 'Abt. Fußball',
            'amount' => 100.00,
        ]);
        InvoiceItem::forceCreate([
            'invoice_id' => $open->id,
            'type' => 'one_time_fee',
            'description' => 'Aufnahmegebühr',
            'amount' => 20.50,
        ]);

        $result = $this->replace('{{rechnung.nummer}}|{{rechnung.betrag}}|{{rechnung.faellig_am}}|{{rechnung.zeitraum}}|{{rechnung.positionen}}');

        $this->assertSame(
            'RE-2026-0002|120,50 EUR|15.03.2026|01.01.2026 - 31.12.2026|Abt. Fußball: 100,00 EUR, Aufnahmegebühr: 20,50 EUR',
            $result,
        );
    }

    public function test_invoice_placeholders_fall_back_to_latest_paid_invoice(): void
    {
        $this->invoice('RE-2025-0001', 'paid', 10.00);
        $this->invoice('RE-2026-0003', 'cancelled', 99.00);

        $this->assertSame('RE-2025-0001', $this->replace('{{rechnung.nummer}}'));
    }

    public function test_invoice_placeholders_are_empty_without_invoice(): void
    {
        $this->assertSame('[||||]', $this->replace('[{{rechnung.nummer}}|{{rechnung.betrag}}|{{rechnung.faellig_am}}|{{rechnung.zeitraum}}|{{rechnung.positionen}}]'));
    }

    public function test_new_placeholders_are_listed_for_the_template_editor(): void
    {
        $placeholders = Template::availablePlaceholders();

        $this->assertArrayHasKey('{{rechnung.nummer}}', $placeholders['Rechnung']);
        $this->assertArrayHasKey('{{app.url}}', $placeholders['System']);
    }
}
