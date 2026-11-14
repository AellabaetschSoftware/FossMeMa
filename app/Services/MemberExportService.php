<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Streams the member list as XLSX or CSV.
 *
 * Bank details (IBAN/BIC) are deliberately not part of the export.
 */
class MemberExportService
{
    public const FORMATS = ['xlsx', 'csv'];

    private const CHUNK_SIZE = 500;

    private const STATUS_LABELS = [
        'active' => 'Aktiv',
        'passive' => 'Passiv',
        'exited' => 'Ausgetreten',
        'deceased' => 'Verstorben',
    ];

    private const BILLING_CYCLE_LABELS = [
        'monthly' => 'Monatlich',
        'quarterly' => 'Quartalsweise',
        'halfyearly' => 'Halbjaehrlich',
        'yearly' => 'Jaehrlich',
    ];

    private const PAYMENT_METHOD_LABELS = [
        'sepa_debit' => 'SEPA-Lastschrift',
        'bank_transfer' => 'Ueberweisung',
        'cash' => 'Bar',
    ];

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Mitgliedsnummer', 'Anrede', 'Titel', 'Vorname', 'Nachname', 'Geburtsdatum',
            'Strasse', 'Hausnummer', 'PLZ', 'Ort', 'Land',
            'Telefon', 'Mobil', 'E-Mail',
            'Eintrittsdatum', 'Austrittsdatum', 'Status', 'Abrechnungszyklus', 'Zahlungsart', 'Abteilungen',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function row(Member $member): array
    {
        return array_map($this->sanitize(...), [
            $member->member_number,
            $member->salutation,
            $member->title,
            $member->first_name,
            $member->last_name,
            $member->date_of_birth?->format('d.m.Y'),
            $member->street,
            $member->house_number,
            $member->zip_code,
            $member->city,
            $member->country,
            $member->phone,
            $member->mobile,
            $member->email,
            $member->entry_date?->format('d.m.Y'),
            $member->exit_date?->format('d.m.Y'),
            self::STATUS_LABELS[$member->status] ?? $member->status,
            self::BILLING_CYCLE_LABELS[$member->billing_cycle] ?? $member->billing_cycle,
            self::PAYMENT_METHOD_LABELS[$member->activePaymentDetail?->payment_method] ?? $member->activePaymentDetail?->payment_method,
            $member->activeDepartments->pluck('name')->implode(', '),
        ]);
    }

    /**
     * Write all members of the query to the output stream.
     *
     * @param  Builder<Member>  $query
     */
    public function write(Builder $query, string $format): void
    {
        if ($format === 'csv') {
            // Semicolon + BOM so that German Excel opens the file correctly
            $options = new CsvOptions;
            $options->FIELD_DELIMITER = ';';
            $options->SHOULD_ADD_BOM = true;
            $writer = new CsvWriter($options);
        } else {
            $writer = new XlsxWriter;
        }

        $writer->openToFile('php://output');
        $writer->addRow(Row::fromValues($this->headings(), (new Style)->setFontBold()));

        $query->with(['activeDepartments', 'activePaymentDetail'])
            ->chunk(self::CHUNK_SIZE, function ($members) use ($writer) {
                foreach ($members as $member) {
                    $writer->addRow(Row::fromValues($this->row($member)));
                }
            });

        $writer->close();
    }

    /**
     * Neutralize spreadsheet formula injection: cells that start with a formula
     * trigger character are prefixed so that Excel/LibreOffice treat them as text.
     */
    private function sanitize(mixed $value): string
    {
        $value = (string) ($value ?? '');

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
