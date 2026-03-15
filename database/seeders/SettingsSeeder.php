<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // App
            ['setting_group' => 'app', 'key' => 'app_name', 'value' => 'FossMeMa Vereinsverwaltung', 'type' => 'string', 'description' => 'Name der Anwendung'],
            ['setting_group' => 'app', 'key' => 'language', 'value' => 'de', 'type' => 'string', 'description' => 'Sprache'],
            ['setting_group' => 'app', 'key' => 'timezone', 'value' => 'Europe/Berlin', 'type' => 'string', 'description' => 'Zeitzone'],
            ['setting_group' => 'app', 'key' => 'date_format', 'value' => 'd.m.Y', 'type' => 'string', 'description' => 'Datumsformat'],
            ['setting_group' => 'app', 'key' => 'currency', 'value' => 'EUR', 'type' => 'string', 'description' => 'Waehrung'],

            // Mitgliedsnummern
            ['setting_group' => 'member', 'key' => 'member_number_prefix', 'value' => 'M-', 'type' => 'string', 'description' => 'Praefix fuer Mitgliedsnummern'],
            ['setting_group' => 'member', 'key' => 'member_number_next', 'value' => '1', 'type' => 'integer', 'description' => 'Naechste Mitgliedsnummer'],
            ['setting_group' => 'member', 'key' => 'member_number_digits', 'value' => '5', 'type' => 'integer', 'description' => 'Anzahl Stellen der Mitgliedsnummer'],
            ['setting_group' => 'member', 'key' => 'default_billing_cycle', 'value' => 'yearly', 'type' => 'string', 'description' => 'Standard-Abrechnungszyklus'],

            // Abrechnung
            ['setting_group' => 'billing', 'key' => 'default_due_days', 'value' => '14', 'type' => 'integer', 'description' => 'Standard Zahlungsziel in Tagen'],
            ['setting_group' => 'billing', 'key' => 'invoice_number_format', 'value' => 'RE-{YEAR}-{NUM}', 'type' => 'string', 'description' => 'Rechnungsnummern-Format'],
            ['setting_group' => 'billing', 'key' => 'invoice_number_next', 'value' => '1', 'type' => 'integer', 'description' => 'Naechste Rechnungsnummer'],

            // SEPA
            ['setting_group' => 'sepa', 'key' => 'batch_booking', 'value' => 'true', 'type' => 'boolean', 'description' => 'Sammelbuchung'],
            ['setting_group' => 'sepa', 'key' => 'sequence_type_default', 'value' => 'RCUR', 'type' => 'string', 'description' => 'Standard SEPA-Sequenztyp'],
            ['setting_group' => 'sepa', 'key' => 'pre_notification_days', 'value' => '14', 'type' => 'integer', 'description' => 'Vorabankuendigung in Tagen'],
        ];

        foreach ($settings as $setting) {
            Setting::create($setting);
        }
    }
}
