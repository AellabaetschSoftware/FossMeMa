<?php

namespace App\Services\Correspondence;

use App\Models\Club;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Replaces placeholders such as {{mitglied.nachname}} in letter and mail texts with the data of a member.
 */
class PlaceholderResolver
{
    public function __construct(private readonly MemberFeeSummary $fees) {}

    /**
     * Replace the placeholders in the text with member data.
     *
     * The values come from user input (member and club data), so they are HTML-escaped when the
     * text is HTML (letter body). For plain text such as the subject, pass $html = false:
     * values are inserted as they are, only line breaks are removed so they cannot add mail headers.
     *
     * Only the placeholders that occur in the text are looked up (fees and invoices need queries),
     * and the text is replaced in one pass, so a value that looks like a placeholder is not expanded.
     */
    public function replace(string $text, Member $member, bool $html = true): string
    {
        $replacements = [];

        foreach ($this->definitions($member) as $placeholder => $value) {
            if (str_contains($text, $placeholder)) {
                $replacements[$placeholder] = $this->escape((string) $value(), $html);
            }
        }

        return strtr($text, $replacements);
    }

    private function escape(string $value, bool $html): string
    {
        return $html ? e($value) : (string) preg_replace('/\s*[\r\n]+\s*/', ' ', $value);
    }

    /**
     * Every placeholder with the function that produces its value.
     *
     * @return array<string, \Closure(): string>
     */
    private function definitions(Member $member): array
    {
        $club = Club::instance();
        $payment = $member->activePaymentDetail;
        $invoice = $this->lazyInvoice($member);

        return [
            // Club data
            '{{verein.name}}' => fn () => $club->name ?? '',
            '{{verein.name_kurz}}' => fn () => $club->short_name ?? $club->name ?? '',
            '{{verein.strasse}}' => fn () => trim(($club->street ?? '').' '.($club->house_number ?? '')),
            '{{verein.plz}}' => fn () => $club->zip_code ?? '',
            '{{verein.ort}}' => fn () => $club->city ?? '',
            '{{verein.email}}' => fn () => $club->email ?? '',
            '{{verein.homepage}}' => fn () => $club->website ?? '',
            '{{verein.telefon}}' => fn () => $club->phone ?? '',
            '{{verein.vorsitzender}}' => fn () => $club->chairman_name ?? '',
            '{{verein.kassenwart}}' => fn () => $club->treasurer_name ?? '',
            '{{verein.registernummer}}' => fn () => $club->registry_number ?? '',
            '{{verein.steuernummer}}' => fn () => $club->tax_number ?? '',
            '{{verein.iban}}' => fn () => $club->formatted_iban ?? '',
            '{{verein.bic}}' => fn () => $club->bic ?? '',
            '{{verein.glaeubigerid}}' => fn () => $club->creditor_id ?? '',
            '{{verein.bankname}}' => fn () => $club->bank_name ?? '',

            // Member data
            '{{mitglied.anrede}}' => fn () => $this->formatSalutation($member->salutation),
            '{{mitglied.titel}}' => fn () => $member->title ?? '',
            '{{mitglied.vorname}}' => fn () => $member->first_name ?? '',
            '{{mitglied.nachname}}' => fn () => $member->last_name ?? '',
            '{{mitglied.strasse}}' => fn () => trim(($member->street ?? '').' '.($member->house_number ?? '')),
            '{{mitglied.plz}}' => fn () => $member->zip_code ?? '',
            '{{mitglied.ort}}' => fn () => $member->city ?? '',
            '{{mitglied.email}}' => fn () => $member->email ?? '',
            '{{mitglied.telefon}}' => fn () => $member->phone ?? $member->mobile ?? '',
            '{{mitglied.mitgliedsnummer}}' => fn () => $member->member_number ?? '',
            '{{mitglied.eintrittsdatum}}' => fn () => $member->entry_date?->format('d.m.Y') ?? '',
            '{{mitglied.geburtsdatum}}' => fn () => $member->date_of_birth?->format('d.m.Y') ?? '',
            '{{mitglied.status}}' => fn () => $this->formatStatus($member->status),
            '{{mitglied.abteilungen}}' => fn () => $member->activeDepartments->pluck('name')->implode(', '),
            '{{mitglied.beitrag}}' => fn () => MemberFeeSummary::money($this->fees->recurringForOwnCycle($member)),
            '{{mitglied.beitrag_monatlich}}' => fn () => MemberFeeSummary::money($this->fees->recurring($member, 'monthly')),
            '{{mitglied.beitrag_quartalsweise}}' => fn () => MemberFeeSummary::money($this->fees->recurring($member, 'quarterly')),
            '{{mitglied.beitrag_halbjaehrlich}}' => fn () => MemberFeeSummary::money($this->fees->recurring($member, 'halfyearly')),
            '{{mitglied.beitrag_jaehrlich}}' => fn () => MemberFeeSummary::money($this->fees->recurring($member, 'yearly')),
            '{{mitglied.beitrag_details}}' => fn () => $this->fees->breakdown($member),
            '{{mitglied.zahlungsrhythmus}}' => fn () => $this->formatBillingCycle($member->billing_cycle),
            '{{mitglied.einmalbeitraege}}' => fn () => MemberFeeSummary::money($this->fees->openOneTime($member)),
            '{{mitglied.einmalbeitraege_details}}' => fn () => $this->fees->oneTimeBreakdown($member),
            '{{mitglied.beitrag_gesamt}}' => fn () => MemberFeeSummary::money($this->fees->total($member)),
            '{{mitglied.zahlungsart}}' => fn () => $this->formatPaymentMethod($payment?->payment_method),

            // SEPA-specific
            '{{sepa.mandatsreferenz}}' => fn () => $payment?->mandate_reference ?? '',
            '{{sepa.mandatsdatum}}' => fn () => $payment?->mandate_date?->format('d.m.Y') ?? '',
            '{{sepa.iban_masked}}' => fn () => $payment?->masked_iban ?? '',
            '{{sepa.kontoinhaber}}' => fn () => $payment?->account_holder ?? '',

            // System
            '{{datum.heute}}' => fn () => Carbon::now()->format('d.m.Y'),
            '{{datum.jahr}}' => fn () => Carbon::now()->format('Y'),
            '{{app.url}}' => fn () => Setting::get('app', 'app_url') ?: config('app.url'),
            '{{app.name}}' => fn () => Setting::get('app', 'app_name') ?: config('app.name'),

            // Invoice (the member's current one)
            '{{rechnung.nummer}}' => fn () => $invoice()?->invoice_number ?? '',
            '{{rechnung.betrag}}' => fn () => ($i = $invoice()) ? MemberFeeSummary::money((float) $i->total_amount) : '',
            '{{rechnung.faellig_am}}' => fn () => $invoice()?->due_date?->format('d.m.Y') ?? '',
            '{{rechnung.zeitraum}}' => fn () => $this->period($invoice()),
            '{{rechnung.positionen}}' => fn () => ($i = $invoice())
                ? $i->items->map(fn ($item) => $item->description.': '.MemberFeeSummary::money((float) $item->amount))->implode(', ')
                : '',
        ];
    }

    /**
     * Looks up the current invoice on first use only (one query per text, none if it has no invoice placeholder).
     *
     * The current invoice is the latest unpaid one (open, partial, overdue), otherwise the latest
     * invoice that is not cancelled or refunded.
     *
     * @return \Closure(): ?Invoice
     */
    private function lazyInvoice(Member $member): \Closure
    {
        $loaded = false;
        $invoice = null;

        return function () use ($member, &$loaded, &$invoice): ?Invoice {
            if (! $loaded) {
                $invoice = $member->invoices()
                    ->with(['billingRun', 'items'])
                    ->whereIn('status', ['open', 'partial', 'overdue'])
                    ->latest('id')
                    ->first()
                    ?? $member->invoices()
                        ->with(['billingRun', 'items'])
                        ->whereNotIn('status', ['cancelled', 'refunded'])
                        ->latest('id')
                        ->first();
                $loaded = true;
            }

            return $invoice;
        };
    }

    private function period(?Invoice $invoice): string
    {
        $run = $invoice?->billingRun;

        return $run?->period_from && $run?->period_to
            ? $run->period_from->format('d.m.Y').' - '.$run->period_to->format('d.m.Y')
            : '';
    }

    private function formatSalutation(?string $salutation): string
    {
        return match ($salutation) {
            'herr' => 'Herr',
            'frau' => 'Frau',
            'divers' => '',
            default => '',
        };
    }

    private function formatStatus(?string $status): string
    {
        return match ($status) {
            'active' => 'Aktiv',
            'passive' => 'Passiv',
            'exited' => 'Ausgetreten',
            'deceased' => 'Verstorben',
            default => $status ?? '',
        };
    }

    private function formatPaymentMethod(?string $method): string
    {
        return match ($method) {
            'sepa_debit' => 'SEPA-Lastschrift',
            'bank_transfer' => 'Überweisung',
            'cash' => 'Bar',
            default => $method ?? '',
        };
    }

    private function formatBillingCycle(?string $cycle): string
    {
        return match ($cycle) {
            'monthly' => 'Monatlich',
            'quarterly' => 'Quartalsweise',
            'halfyearly' => 'Halbjährlich',
            'yearly' => 'Jährlich',
            default => $cycle ?? '',
        };
    }
}
