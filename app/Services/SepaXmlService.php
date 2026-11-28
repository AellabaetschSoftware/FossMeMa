<?php

namespace App\Services;

use App\Models\BillingRun;
use App\Models\Club;
use App\Models\SepaExport;
use App\Services\Sepa\DebitSelector;
use App\Services\Sepa\SepaDocumentBuilder;
use App\Services\Sepa\SepaExportRecorder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SepaXmlService
{
    public function __construct(
        private readonly DebitSelector $selector = new DebitSelector,
        private readonly SepaDocumentBuilder $builder = new SepaDocumentBuilder,
        private readonly SepaExportRecorder $recorder = new SepaExportRecorder,
    ) {}

    /**
     * Check whether all required SEPA data is set for the club.
     *
     * @return array<string> List of missing fields
     */
    public static function getMissingClubSepaData(): array
    {
        $club = Club::first();
        $missing = [];

        if (! $club) {
            return ['Vereinsdaten (kein Verein angelegt)'];
        }

        if (empty($club->iban)) {
            $missing[] = 'IBAN';
        }
        if (empty($club->bic)) {
            $missing[] = 'BIC';
        }
        if (empty($club->creditor_id)) {
            $missing[] = 'Gläubiger-ID (Creditor ID)';
        }
        if (empty($club->name) && empty($club->account_holder)) {
            $missing[] = 'Vereinsname oder Kontoinhaber';
        }

        return $missing;
    }

    /**
     * Generate the SEPA XML file for a billing run and save the export.
     *
     * @throws \RuntimeException with a message for the user when the export is not possible
     */
    public function generateSepaXml(BillingRun $billingRun): SepaExport
    {
        $this->recorder->ensureNotExported($billingRun);

        $club = Club::first();

        // Check the club's SEPA data
        $missingFields = self::getMissingClubSepaData();
        if ($club === null || ! empty($missingFields)) {
            throw new \RuntimeException(
                'SEPA-Export nicht möglich: Folgende Vereinsdaten fehlen: '.implode(', ', $missingFields)
                .'. Bitte unter Vereinsdaten ergänzen.'
            );
        }

        $messageId = 'MSG-'.now()->format('Ymd-His').'-'.Str::random(6);
        $collectionDate = $billingRun->due_date->format('Y-m-d');

        $document = $this->builder->build($club, $billingRun, $messageId, $collectionDate, $this->selector->select($billingRun));

        $fileName = 'SEPA_'.now()->format('Y-m-d').'_'.str_pad((string) $billingRun->id, 3, '0', STR_PAD_LEFT).'_'.$messageId.'.xml';
        $filePath = 'sepa/'.$fileName;

        Storage::disk('local')->put($filePath, $document->xml);

        try {
            return $this->recorder->record($billingRun, $messageId, $fileName, $filePath, hash('sha256', $document->xml), $collectionDate, $document);
        } catch (\Throwable $e) {
            // No export record, so no orphaned file either
            Storage::disk('local')->delete($filePath);

            throw $e;
        }
    }
}
