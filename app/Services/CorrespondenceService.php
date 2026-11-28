<?php

namespace App\Services;

use App\Models\Club;
use App\Models\CorrespondenceLog;
use App\Models\CorrespondenceRecipient;
use App\Models\FeeStructure;
use App\Models\Member;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class CorrespondenceService
{
    /**
     * Replace placeholders in the text with member data.
     *
     * The values come from user input (member and club data), so they are HTML-escaped when the
     * text is HTML (letter body). For plain text such as the subject, pass $html = false:
     * values are inserted as they are, only line breaks are removed so they cannot add mail headers.
     */
    public function replacePlaceholders(string $body, Member $member, bool $html = true): string
    {
        $club = Club::instance();
        $payment = $member->activePaymentDetail;

        $replacements = [
            // Club data
            '{{verein.name}}' => $club->name ?? '',
            '{{verein.name_kurz}}' => $club->short_name ?? $club->name ?? '',
            '{{verein.strasse}}' => trim(($club->street ?? '').' '.($club->house_number ?? '')),
            '{{verein.plz}}' => $club->zip_code ?? '',
            '{{verein.ort}}' => $club->city ?? '',
            '{{verein.email}}' => $club->email ?? '',
            '{{verein.homepage}}' => $club->website ?? '',
            '{{verein.telefon}}' => $club->phone ?? '',
            '{{verein.vorsitzender}}' => $club->chairman_name ?? '',
            '{{verein.kassenwart}}' => $club->treasurer_name ?? '',
            '{{verein.registernummer}}' => $club->registry_number ?? '',
            '{{verein.steuernummer}}' => $club->tax_number ?? '',
            '{{verein.iban}}' => $club->formatted_iban ?? '',
            '{{verein.bic}}' => $club->bic ?? '',
            '{{verein.glaeubigerid}}' => $club->creditor_id ?? '',
            '{{verein.bankname}}' => $club->bank_name ?? '',

            // Member data
            '{{mitglied.anrede}}' => $this->formatSalutation($member->salutation),
            '{{mitglied.titel}}' => $member->title ?? '',
            '{{mitglied.vorname}}' => $member->first_name ?? '',
            '{{mitglied.nachname}}' => $member->last_name ?? '',
            '{{mitglied.strasse}}' => trim(($member->street ?? '').' '.($member->house_number ?? '')),
            '{{mitglied.plz}}' => $member->zip_code ?? '',
            '{{mitglied.ort}}' => $member->city ?? '',
            '{{mitglied.email}}' => $member->email ?? '',
            '{{mitglied.telefon}}' => $member->phone ?? $member->mobile ?? '',
            '{{mitglied.mitgliedsnummer}}' => $member->member_number ?? '',
            '{{mitglied.eintrittsdatum}}' => $member->entry_date?->format('d.m.Y') ?? '',
            '{{mitglied.geburtsdatum}}' => $member->date_of_birth?->format('d.m.Y') ?? '',
            '{{mitglied.status}}' => $this->formatStatus($member->status),
            '{{mitglied.abteilungen}}' => $member->activeDepartments->pluck('name')->implode(', '),
            '{{mitglied.beitrag}}' => $this->calculateFeeForMemberCycle($member),
            '{{mitglied.beitrag_monatlich}}' => $this->calculateFeeForCycle($member, 'monthly'),
            '{{mitglied.beitrag_quartalsweise}}' => $this->calculateFeeForCycle($member, 'quarterly'),
            '{{mitglied.beitrag_halbjaehrlich}}' => $this->calculateFeeForCycle($member, 'halfyearly'),
            '{{mitglied.beitrag_jaehrlich}}' => $this->calculateFeeForCycle($member, 'yearly'),
            '{{mitglied.beitrag_details}}' => $this->formatFeeDetails($member),
            '{{mitglied.zahlungsrhythmus}}' => $this->formatBillingCycle($member->billing_cycle),
            '{{mitglied.einmalbeitraege}}' => $this->calculateOneTimeFees($member),
            '{{mitglied.einmalbeitraege_details}}' => $this->formatOneTimeFeeDetails($member),
            '{{mitglied.beitrag_gesamt}}' => $this->calculateTotalFees($member),
            '{{mitglied.zahlungsart}}' => $this->formatPaymentMethod($payment?->payment_method),

            // SEPA-specific
            '{{sepa.mandatsreferenz}}' => $payment?->mandate_reference ?? '',
            '{{sepa.mandatsdatum}}' => $payment?->mandate_date?->format('d.m.Y') ?? '',
            '{{sepa.iban_masked}}' => $payment?->masked_iban ?? '',
            '{{sepa.kontoinhaber}}' => $payment?->account_holder ?? '',

            // System
            '{{datum.heute}}' => Carbon::now()->format('d.m.Y'),
            '{{datum.jahr}}' => Carbon::now()->format('Y'),
            '{{app.url}}' => Setting::get('app', 'app_url') ?: config('app.url'),
            '{{app.name}}' => Setting::get('app', 'app_name') ?: config('app.name'),
        ];

        // Invoice placeholders need a query per member, so only resolve them when used
        if (str_contains($body, '{{rechnung.')) {
            $replacements += $this->invoiceReplacements($member);
        }

        $values = array_map(
            fn ($value) => $html ? e((string) $value) : preg_replace('/\s*[\r\n]+\s*/', ' ', (string) $value),
            array_values($replacements)
        );

        return str_replace(array_keys($replacements), $values, $body);
    }

    /**
     * Generate the bulk letter as PDF (all recipients in one document).
     *
     * @return array{path: string, sent: int, failed: int}
     */
    public function generateLetterPdf(CorrespondenceLog $log): array
    {
        $log->load(['recipients.member.activeDepartments', 'recipients.member.activePaymentDetail', 'recipients.member.oneTimeFees']);

        $pages = [];
        $results = ['sent' => 0, 'failed' => 0];

        foreach ($log->recipients as $recipient) {
            if ($recipient->member) {
                $pages[] = [
                    'member' => $recipient->member,
                    'content' => $this->replacePlaceholders($log->body_snapshot, $recipient->member),
                    'subject' => $log->subject ? $this->replacePlaceholders($log->subject, $recipient->member, html: false) : null,
                ];
                $recipient->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
                $results['sent']++;
            } else {
                $recipient->update([
                    'status' => 'failed',
                    'error_message' => 'Mitglied nicht gefunden.',
                ]);
                $results['failed']++;
            }
        }

        $club = Club::instance();

        File::ensureDirectoryExists((string) config('dompdf.options.chroot'));

        $pdf = Pdf::loadView('correspondence.pdf-letter', [
            'pages' => $pages,
            'club' => $club,
            'date' => Carbon::now()->format('d.m.Y'),
            'layout' => [
                'margin_top' => (int) Setting::get('template', 'letter_margin_top', 25),
                'margin_right' => (int) Setting::get('template', 'letter_margin_right', 20),
                'margin_bottom' => (int) Setting::get('template', 'letter_margin_bottom', 20),
                'margin_left' => (int) Setting::get('template', 'letter_margin_left', 25),
                'font_size' => (int) Setting::get('template', 'letter_font_size', 11),
            ],
        ]);

        $pdf->setPaper(strtolower((string) Setting::get('template', 'letter_paper_format', 'A4')));

        $fileName = 'Serienbrief_'.Carbon::now()->format('Y-m-d_His').'.pdf';
        $path = 'correspondence/'.$fileName;

        Storage::disk('local')->put($path, $pdf->output());

        $results['path'] = $path;

        return $results;
    }

    /**
     * Send emails to all recipients.
     */
    public function sendEmails(CorrespondenceLog $log): array
    {
        $log->load(['recipients.member.activeDepartments', 'recipients.member.activePaymentDetail', 'recipients.member.oneTimeFees']);

        $results = ['sent' => 0, 'failed' => 0];

        foreach ($log->recipients as $recipient) {
            if (! $recipient->member || empty($recipient->recipient_email)) {
                $recipient->update([
                    'status' => 'failed',
                    'error_message' => 'Keine E-Mail-Adresse vorhanden.',
                ]);
                $results['failed']++;

                continue;
            }

            try {
                $body = $this->replacePlaceholders($log->body_snapshot, $recipient->member);
                $subject = $log->subject ? $this->replacePlaceholders($log->subject, $recipient->member, html: false) : 'Mitteilung vom Verein';

                Mail::html($body, function ($message) use ($recipient, $subject) {
                    $message->to($recipient->recipient_email, $recipient->recipient_name)
                        ->subject($subject);
                });

                $recipient->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
                $results['sent']++;
            } catch (\Throwable $e) {
                // The mail transport error can name internal hosts; it goes to the log, not to the screen
                report($e);
                $recipient->update([
                    'status' => 'failed',
                    'error_message' => 'Versand fehlgeschlagen (Details im Anwendungsprotokoll).',
                ]);
                $results['failed']++;
            }
        }

        return $results;
    }

    /**
     * Create a correspondence entry with recipients.
     *
     * @param  array<int>  $memberIds
     */
    public function createCorrespondence(
        string $type,
        ?int $templateId,
        string $subject,
        string $body,
        array $memberIds,
        int $userId
    ): CorrespondenceLog {
        $members = Member::whereIn('id', $memberIds)->get();

        $log = CorrespondenceLog::create([
            'template_id' => $templateId,
            'type' => $type,
            'subject' => $subject,
            'body_snapshot' => $body,
            'recipient_count' => $members->count(),
            'status' => 'draft',
            'sent_by' => $userId,
        ]);

        foreach ($members as $member) {
            CorrespondenceRecipient::create([
                'correspondence_log_id' => $log->id,
                'member_id' => $member->id,
                'recipient_email' => $member->email,
                'recipient_name' => $member->full_name,
            ]);
        }

        return $log;
    }

    /**
     * Generate a preview for a single member.
     */
    public function preview(string $body, Member $member, bool $html = true): string
    {
        $member->load(['activeDepartments', 'activePaymentDetail', 'oneTimeFees']);

        return $this->replacePlaceholders($body, $member, $html);
    }

    /**
     * Placeholders for the member's current invoice.
     *
     * The current invoice is the latest unpaid one (open, partial, overdue),
     * otherwise the latest invoice that is not cancelled or refunded.
     *
     * @return array<string, string>
     */
    private function invoiceReplacements(Member $member): array
    {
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

        $run = $invoice?->billingRun;

        return [
            '{{rechnung.nummer}}' => $invoice?->invoice_number ?? '',
            '{{rechnung.betrag}}' => $invoice ? $this->formatMoney((float) $invoice->total_amount) : '',
            '{{rechnung.faellig_am}}' => $invoice?->due_date?->format('d.m.Y') ?? '',
            '{{rechnung.zeitraum}}' => $run?->period_from && $run?->period_to
                ? $run->period_from->format('d.m.Y').' - '.$run->period_to->format('d.m.Y')
                : '',
            '{{rechnung.positionen}}' => $invoice
                ? $invoice->items->map(fn ($item) => $item->description.': '.$this->formatMoney((float) $item->amount))->implode(', ')
                : '',
        ];
    }

    private function formatMoney(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' EUR';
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

    /**
     * Calculate the fee based on the member's billing cycle.
     */
    private function calculateFeeForMemberCycle(Member $member): string
    {
        $cycle = $member->billing_cycle ?? 'yearly';

        return $this->calculateFeeForCycle($member, $cycle);
    }

    /**
     * Calculate the fee for a given billing cycle (across all departments).
     */
    private function calculateFeeForCycle(Member $member, string $cycle): string
    {
        $total = 0;

        foreach ($member->activeDepartments as $dept) {
            $feeStructureId = $dept->pivot->fee_structure_id;
            if ($feeStructureId) {
                $feeStructure = FeeStructure::find($feeStructureId);
                if ($feeStructure) {
                    $total += (float) $feeStructure->amountForCycle($cycle);
                }
            }
        }

        return number_format($total, 2, ',', '.').' EUR';
    }

    /**
     * Detailed fee breakdown per department.
     */
    private function formatFeeDetails(Member $member): string
    {
        $cycle = $member->billing_cycle ?? 'yearly';
        $details = [];

        foreach ($member->activeDepartments as $dept) {
            $feeStructureId = $dept->pivot->fee_structure_id;
            if ($feeStructureId) {
                $feeStructure = FeeStructure::find($feeStructureId);
                if ($feeStructure) {
                    $amount = (float) $feeStructure->amountForCycle($cycle);
                    $details[] = $dept->name.': '.number_format($amount, 2, ',', '.').' EUR';
                }
            }
        }

        return implode(', ', $details) ?: 'Keine Beiträge';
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

    /**
     * Sum of open one-time fees.
     */
    private function calculateOneTimeFees(Member $member): string
    {
        $total = $member->oneTimeFees
            ->whereIn('status', ['pending', 'invoiced'])
            ->sum('amount');

        return number_format((float) $total, 2, ',', '.').' EUR';
    }

    /**
     * Detailed breakdown of open one-time fees.
     */
    private function formatOneTimeFeeDetails(Member $member): string
    {
        $fees = $member->oneTimeFees
            ->whereIn('status', ['pending', 'invoiced']);

        if ($fees->isEmpty()) {
            return 'Keine Einmalbeiträge';
        }

        return $fees->map(function ($fee) {
            return $fee->description.': '.number_format((float) $fee->amount, 2, ',', '.').' EUR';
        })->implode(', ');
    }

    /**
     * Total fee: regular fee (yearly) + open one-time fees.
     */
    private function calculateTotalFees(Member $member): string
    {
        $cycle = $member->billing_cycle ?? 'yearly';
        $recurringTotal = 0;

        foreach ($member->activeDepartments as $dept) {
            $feeStructureId = $dept->pivot->fee_structure_id;
            if ($feeStructureId) {
                $feeStructure = FeeStructure::find($feeStructureId);
                if ($feeStructure) {
                    $recurringTotal += (float) $feeStructure->amountForCycle($cycle);
                }
            }
        }

        $oneTimeTotal = $member->oneTimeFees
            ->whereIn('status', ['pending', 'invoiced'])
            ->sum('amount');

        $total = $recurringTotal + (float) $oneTimeTotal;

        return number_format($total, 2, ',', '.').' EUR';
    }
}
