<?php

namespace Tests\Feature\Sepa;

use App\Enums\SepaSequenceType;
use App\Enums\SepaTransactionStatus;
use App\Models\Member;
use App\Models\SepaExport;
use App\Models\SepaTransaction;
use App\Services\BillingService;
use App\Services\SepaXmlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * Pins the exact result of a SEPA export: the XML file and what is stored in the database.
 *
 * The file goes to the bank, so it must not change by accident, e.g. when the code that builds it is restructured.
 * To change the expected file on purpose, run the test once with UPDATE_SEPA_FIXTURE=1 and review the diff.
 */
class SepaExportGoldenTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    private const FIXTURE = __DIR__.'/../../Fixtures/sepa/export-expected.xml';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-02-01 09:30:00');
        Storage::fake('local');
        $this->seedBaseData();
        $this->completeClub();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Members: a first debit (umlauts, special characters), a recurring one, one without mandate date,
     * one with a decimal fee, and three that must not appear (cash, no IBAN, transfer).
     *
     * @return array<string, Member>
     */
    private function scenario(): array
    {
        $fee = fn (string $department, string $yearly) => $this->feeStructure($this->department($department), ['amount_yearly' => $yearly]);

        $first = $this->member($fee('Fußball', '120.00'), ['first_name' => 'Jürgen', 'last_name' => 'Müller-Lüdenscheid & Söhne']);
        $this->sepaPayment($first, ['mandate_reference' => 'MANDAT-0001', 'mandate_date' => '2024-01-15']);

        $recurring = $this->member($fee('Tennis', '60.50'), ['first_name' => 'Erika', 'last_name' => 'Mustermann']);
        $this->sepaPayment($recurring, ['iban' => 'DE12500105170648489890', 'bic' => 'INGDDEFFXXX', 'mandate_reference' => 'MANDAT-0002', 'mandate_date' => '2023-06-01', 'mandate_first_used_at' => '2025-06-01 10:00:00']);

        $noDate = $this->member($fee('Judo', '19.99'), ['first_name' => 'Åsa', 'last_name' => 'Ölund']);
        $this->sepaPayment($noDate, ['mandate_reference' => 'MANDAT-0003', 'mandate_date' => null]);

        $cash = $this->member($fee('Schach', '30.00'), ['last_name' => 'Barzahler']);
        $this->payment($cash, 'cash');

        $noIban = $this->member($fee('Tischtennis', '30.00'), ['last_name' => 'OhneIban']);
        $this->sepaPayment($noIban, ['iban' => null, 'bic' => null]);

        $transfer = $this->member($fee('Volleyball', '30.00'), ['last_name' => 'Ueberweiser']);
        $this->payment($transfer, 'bank_transfer');

        return compact('first', 'recurring', 'noDate', 'cash', 'noIban', 'transfer');
    }

    /** Removes what differs between runs: the random message id and the creation time. */
    private function normalize(string $xml): string
    {
        $xml = preg_replace('/MSG-\d{8}-\d{6}-[A-Za-z0-9]{6}/', 'MSG-NORMALIZED', $xml);

        return (string) preg_replace('#<CreDtTm>[^<]*</CreDtTm>#', '<CreDtTm>NORMALIZED</CreDtTm>', $xml);
    }

    public function test_the_export_matches_the_reference_file_and_the_database_state(): void
    {
        $members = $this->scenario();
        $run = $this->billingRun(['status' => 'confirmed', 'name' => 'Jahresbeitrag 2026 '.str_repeat('Langer Name ', 14)]);
        app(BillingService::class)->execute($run);

        $export = app(SepaXmlService::class)->generateSepaXml($run->fresh());

        // ---- the file ----
        $xml = Storage::disk('local')->get($export->file_path);
        $normalized = $this->normalize($xml);

        if (getenv('UPDATE_SEPA_FIXTURE') === '1') {
            file_put_contents(self::FIXTURE, $normalized);
        }

        $this->assertStringEqualsFile(self::FIXTURE, $normalized, 'The SEPA XML differs from the reference file.');
        $this->assertSame(hash('sha256', $xml), $export->file_hash);
        $this->assertMatchesRegularExpression('#^SEPA_2026-02-01_'.str_pad((string) $run->id, 3, '0', STR_PAD_LEFT).'_MSG-20260201-093000-[A-Za-z0-9]{6}\.xml$#', $export->file_name);
        $this->assertSame('sepa/'.$export->file_name, $export->file_path);

        // ---- the export record ----
        $this->assertSame(3, $export->transaction_count);
        $this->assertSame('200.49', number_format((float) $export->total_amount, 2, '.', ''));
        $this->assertSame('2026-02-01', $export->collection_date->toDateString());
        $this->assertMatchesRegularExpression('/^MSG-20260201-093000-[A-Za-z0-9]{6}$/', $export->message_id);

        // ---- the transactions ----
        $transactions = SepaTransaction::where('sepa_export_id', $export->id)->orderBy('end_to_end_id')->get();
        $this->assertCount(3, $transactions);
        $this->assertSame(
            [
                [SepaSequenceType::First, '120.00', 'MANDAT-0001'],
                [SepaSequenceType::Recurring, '60.50', 'MANDAT-0002'],
                [SepaSequenceType::First, '19.99', 'MANDAT-0003'],
            ],
            $transactions->map(fn ($t) => [$t->sequence_type, (string) $t->amount, $t->mandate_reference])->sortBy(fn ($row) => $row[2])->values()->all()
        );
        foreach ($transactions as $transaction) {
            $this->assertSame(SepaTransactionStatus::Pending, $transaction->status);
            $this->assertStringStartsWith('E2E-', $transaction->end_to_end_id);
            $this->assertLessThanOrEqual(140, strlen($transaction->remittance_info));
            $this->assertStringStartsWith('TV Jahresbeitrag 2026', $transaction->remittance_info);
        }
        $this->assertSame(140, strlen($transactions->first()->remittance_info), 'a long run name is cut at 140 characters');
        $this->assertSame('2026-02-01', $transactions->firstWhere('mandate_reference', 'MANDAT-0003')->mandate_date->toDateString(), 'a missing mandate date becomes today');

        // ---- first use of the mandate ----
        foreach (['first', 'noDate'] as $key) {
            $this->assertNotNull($members[$key]->activePaymentDetail()->first()->mandate_first_used_at, "$key: the mandate is now in use");
        }
        $this->assertSame('2025-06-01', $members['recurring']->activePaymentDetail()->first()->mandate_first_used_at->toDateString(), 'an earlier first use stays');
        $this->assertNull($members['cash']->activePaymentDetail()->first()->mandate_first_used_at);
        $this->assertNull($members['noIban']->activePaymentDetail()->first()->mandate_first_used_at);

        $this->assertSame(1, SepaExport::count());
    }
}
