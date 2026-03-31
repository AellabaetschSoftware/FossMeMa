# Testing SEPA Billing Module

## Overview
This skill covers E2E testing of the SEPA billing workflow in FossMeMa, including IBAN validation, SEPA XML generation, and export file management.

## Devin Secrets Needed
- `FOSSMEMA_ADMIN_EMAIL` - Admin login email for the app
- `FOSSMEMA_ADMIN_PASSWORD` - Admin login password for the app

## Environment Setup
```bash
cd /home/ubuntu/repos/FossMeMa
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000
```

## Key Testing Scenarios

### 1. IBAN Validation with International Formats
- The app displays IBANs with 4-character space formatting (e.g., `DE89 3704 0044 0532 0130 00`)
- Server-side validation runs BEFORE spaces are stripped, so `max` validation must account for spaces
- Test with long IBANs like Malta (`MT84 MALT 0110 0001 2345 MTLC AST0 01S` = 38 chars with spaces)
- IBAN validation exists in 3 places: MemberController::store, MemberController::update, ClubController::update

### 2. SEPA FRST/RCUR Sequence Types
- To test FRST vs RCUR separation, you need members with different `mandate_first_used_at` states:
  - `mandate_first_used_at = NULL` → FRST (first-time debit)
  - `mandate_first_used_at = <date>` → RCUR (recurring debit)
- Set up test data via tinker: `PaymentDetail::where('member_id', 1)->first()->update(['mandate_first_used_at' => now()->subMonths(3)])`
- **IMPORTANT**: The Sephpa library (pain.008.001.02) intentionally converts FRST→RCUR in the XML output (SepaDirectDebit00800102.php lines 112-115). This is per modern SEPA Core regulations. The separation still matters for separate PmtInf blocks and DB tracking.
- Verify separation by checking: (a) two `<PmtInf>` elements in XML, (b) different `PmtInfId` suffixes (-FRST/-RCUR), (c) correct `sequence_type` in `sepa_transactions` DB table

### 3. SEPA Export Filename Uniqueness
- Filenames include a unique messageId: `SEPA_{date}_{billingRunId}_{messageId}.xml`
- To test: generate two exports for the same billing run, verify both files exist in `storage/app/private/sepa/`
- The "SEPA-EXPORT ERSTELLEN" button remains available on executed billing runs for re-export

## Club SEPA Data Requirements
Before generating SEPA exports, the club must have:
- Name (filled during club setup)
- IBAN (e.g., `DE89 3704 0044 0532 0130 00`)
- BIC (e.g., `COBADEFFXXX`)
- Creditor ID (e.g., `DE98ZZZ09999999999`)

Navigate to Vereinsdaten → scroll to Bankverbindung section.

## Billing Run Workflow
Draft → Preview (VORSCHAU GENERIEREN) → Confirmed (BESTAETIGEN) → Executed (AUSFUEHREN) → SEPA Export (SEPA-EXPORT ERSTELLEN)

## Common Gotchas
- Seeded members may not have department assignments, which means no fee structures → no invoice items. Check that members are assigned to departments with fee structures.
- The `mandate_first_used_at` field gets updated during SEPA export (inside DB transaction). After one export, previously-FRST members become RCUR.
- SEPA XML files are stored in `storage/app/private/sepa/` (not `storage/app/sepa/`).
- The old SEPA file from previous test runs (e.g., `SEPA_2026-03-16_001.xml`) may exist without the messageId in the filename — this is from before the fix.
