<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Services\Correspondence\PlaceholderResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * The placeholder replacement of letters and mails: what it queries and what it never expands.
 */
class PlaceholderResolverTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
        $this->completeClub();
    }

    /**
     * @return array<int, string> the SQL statements that ran while the callback was executed
     */
    private function queriesDuring(callable $callback): array
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $callback();

        return $queries;
    }

    private function selectsFrom(array $queries, string $table): int
    {
        return count(array_filter($queries, fn ($sql) => str_starts_with(strtolower($sql), 'select') && str_contains($sql, $table)));
    }

    /** A member in three departments with a fee each, billed yearly. */
    private function memberInThreeDepartments(): Member
    {
        $member = $this->member($this->feeStructure($this->department('Fußball'), ['amount_yearly' => 120]));

        foreach (['Tennis', 'Judo'] as $name) {
            $fee = $this->feeStructure($this->department($name), ['amount_yearly' => 60]);
            $member->departments()->attach($fee->department_id, ['fee_structure_id' => $fee->id, 'joined_at' => '2020-01-01']);
        }

        $this->sepaPayment($member);

        return $member->fresh(['activeDepartments', 'activePaymentDetail', 'oneTimeFees']);
    }

    public function test_fees_and_invoices_are_only_looked_up_when_the_text_uses_them(): void
    {
        $member = $this->memberInThreeDepartments();
        $resolver = app(PlaceholderResolver::class);

        $queries = $this->queriesDuring(fn () => $resolver->replace('<p>Hallo {{mitglied.nachname}}, {{verein.name}}</p>', $member));

        $this->assertSame(0, $this->selectsFrom($queries, 'fee_structures'));
        $this->assertSame(0, $this->selectsFrom($queries, 'invoices'));
        $this->assertSame(0, $this->selectsFrom($queries, 'one_time_fees'));
    }

    public function test_every_fee_structure_is_loaded_at_most_once(): void
    {
        $member = $this->memberInThreeDepartments();
        $resolver = app(PlaceholderResolver::class);
        $text = '{{mitglied.beitrag}} {{mitglied.beitrag_monatlich}} {{mitglied.beitrag_quartalsweise}} '
            .'{{mitglied.beitrag_halbjaehrlich}} {{mitglied.beitrag_jaehrlich}} {{mitglied.beitrag_details}} {{mitglied.beitrag_gesamt}}';

        $first = $this->queriesDuring(fn () => $resolver->replace($text, $member));
        $second = $this->queriesDuring(fn () => $resolver->replace($text, $member));

        $this->assertLessThanOrEqual(3, $this->selectsFrom($first, 'fee_structures'), 'one query per department, not one per placeholder');
        $this->assertSame(0, $this->selectsFrom($second, 'fee_structures'), 'the next letter of the same run reuses them');
    }

    public function test_the_fee_figures_are_still_calculated_correctly(): void
    {
        $member = $this->memberInThreeDepartments();

        $result = app(PlaceholderResolver::class)->replace('{{mitglied.beitrag_jaehrlich}} | {{mitglied.beitrag_details}} | {{mitglied.beitrag_gesamt}}', $member);

        $this->assertSame('240,00 EUR | Fußball: 120,00 EUR, Tennis: 60,00 EUR, Judo: 60,00 EUR | 240,00 EUR', $result);
    }

    public function test_a_value_that_looks_like_a_placeholder_is_not_expanded(): void
    {
        $member = $this->memberInThreeDepartments();
        $member->update(['first_name' => '{{sepa.iban_masked}}', 'last_name' => '{{verein.name}}']);

        $result = app(PlaceholderResolver::class)->replace('{{mitglied.vorname}} {{mitglied.nachname}}', $member->fresh(['activeDepartments', 'activePaymentDetail', 'oneTimeFees']));

        $this->assertSame('{{sepa.iban_masked}} {{verein.name}}', $result);
    }

    public function test_unknown_placeholders_stay_as_they_are(): void
    {
        $member = $this->memberInThreeDepartments();

        $this->assertSame('{{mitglied.gibtesnicht}} und {{etwas}}', app(PlaceholderResolver::class)->replace('{{mitglied.gibtesnicht}} und {{etwas}}', $member));
    }
}
