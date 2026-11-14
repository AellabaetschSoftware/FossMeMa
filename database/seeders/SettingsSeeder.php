<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Default settings, keyed by group and key.
     *
     * @return array<int, array{setting_group: string, key: string, value: ?string, type: string, description: string}>
     */
    public static function definitions(): array
    {
        return [
            // App
            ['setting_group' => 'app', 'key' => 'app_name', 'value' => 'FossMeMa Vereinsverwaltung', 'type' => 'string', 'description' => 'Name der Anwendung'],
            ['setting_group' => 'app', 'key' => 'app_url', 'value' => '', 'type' => 'string', 'description' => 'Oeffentliche URL der Anwendung'],
            ['setting_group' => 'app', 'key' => 'language', 'value' => 'de', 'type' => 'string', 'description' => 'Sprache'],
            ['setting_group' => 'app', 'key' => 'timezone', 'value' => 'Europe/Berlin', 'type' => 'string', 'description' => 'Zeitzone'],
            ['setting_group' => 'app', 'key' => 'date_format', 'value' => 'd.m.Y', 'type' => 'string', 'description' => 'Datumsformat'],
            ['setting_group' => 'app', 'key' => 'currency', 'value' => 'EUR', 'type' => 'string', 'description' => 'Waehrung'],

            // Member numbers
            ['setting_group' => 'member', 'key' => 'member_number_prefix', 'value' => 'M-', 'type' => 'string', 'description' => 'Praefix fuer Mitgliedsnummern'],
            ['setting_group' => 'member', 'key' => 'member_number_next', 'value' => '1', 'type' => 'integer', 'description' => 'Naechste Mitgliedsnummer'],
            ['setting_group' => 'member', 'key' => 'member_number_digits', 'value' => '5', 'type' => 'integer', 'description' => 'Anzahl Stellen der Mitgliedsnummer'],
            ['setting_group' => 'member', 'key' => 'default_billing_cycle', 'value' => 'yearly', 'type' => 'string', 'description' => 'Standard-Abrechnungszyklus'],

            // Billing
            ['setting_group' => 'billing', 'key' => 'default_due_days', 'value' => '14', 'type' => 'integer', 'description' => 'Standard Zahlungsziel in Tagen'],
            ['setting_group' => 'billing', 'key' => 'invoice_number_format', 'value' => 'RE-{YEAR}-{NUM}', 'type' => 'string', 'description' => 'Rechnungsnummern-Format'],
            ['setting_group' => 'billing', 'key' => 'invoice_number_next', 'value' => '1', 'type' => 'integer', 'description' => 'Naechste Rechnungsnummer'],

            // SEPA
            ['setting_group' => 'sepa', 'key' => 'batch_booking', 'value' => 'true', 'type' => 'boolean', 'description' => 'Sammelbuchung'],
            ['setting_group' => 'sepa', 'key' => 'sequence_type_default', 'value' => 'RCUR', 'type' => 'string', 'description' => 'Standard SEPA-Sequenztyp'],
            ['setting_group' => 'sepa', 'key' => 'pre_notification_days', 'value' => '14', 'type' => 'integer', 'description' => 'Vorabankuendigung in Tagen'],

            // Mail (SMTP). An empty host keeps the mail configuration from .env
            ['setting_group' => 'mail', 'key' => 'smtp_host', 'value' => '', 'type' => 'string', 'description' => 'SMTP-Server'],
            ['setting_group' => 'mail', 'key' => 'smtp_port', 'value' => '587', 'type' => 'integer', 'description' => 'SMTP-Port'],
            ['setting_group' => 'mail', 'key' => 'smtp_username', 'value' => '', 'type' => 'string', 'description' => 'SMTP-Benutzername'],
            ['setting_group' => 'mail', 'key' => 'smtp_password', 'value' => null, 'type' => 'encrypted', 'description' => 'SMTP-Passwort'],
            ['setting_group' => 'mail', 'key' => 'smtp_encryption', 'value' => 'tls', 'type' => 'string', 'description' => 'Verschluesselung'],
            ['setting_group' => 'mail', 'key' => 'mail_from_address', 'value' => '', 'type' => 'string', 'description' => 'Absenderadresse'],
            ['setting_group' => 'mail', 'key' => 'mail_from_name', 'value' => '', 'type' => 'string', 'description' => 'Absendername'],

            // Letter template (PDF)
            ['setting_group' => 'template', 'key' => 'letter_paper_format', 'value' => 'A4', 'type' => 'string', 'description' => 'Papierformat'],
            ['setting_group' => 'template', 'key' => 'letter_margin_top', 'value' => '25', 'type' => 'integer', 'description' => 'Rand oben (mm)'],
            ['setting_group' => 'template', 'key' => 'letter_margin_bottom', 'value' => '20', 'type' => 'integer', 'description' => 'Rand unten (mm)'],
            ['setting_group' => 'template', 'key' => 'letter_margin_left', 'value' => '25', 'type' => 'integer', 'description' => 'Rand links (mm)'],
            ['setting_group' => 'template', 'key' => 'letter_margin_right', 'value' => '20', 'type' => 'integer', 'description' => 'Rand rechts (mm)'],
            ['setting_group' => 'template', 'key' => 'letter_font_size', 'value' => '11', 'type' => 'integer', 'description' => 'Schriftgroesse (pt)'],
        ];
    }

    /**
     * Create all missing settings without touching existing values.
     */
    public function run(): void
    {
        foreach (self::definitions() as $setting) {
            Setting::firstOrCreate(
                ['setting_group' => $setting['setting_group'], 'key' => $setting['key']],
                $setting,
            );
        }
    }
}
