<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Willkommensschreiben',
                'type' => 'email',
                'category' => 'welcome',
                'subject' => 'Willkommen im {{verein.name}}!',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>wir freuen uns, Sie als neues Mitglied im <strong>{{verein.name}}</strong> begrueszen zu duerfen!</p>'
                    .'<p>Ihre Mitgliedsdaten:</p>'
                    .'<ul>'
                    .'<li>Mitgliedsnummer: {{mitglied.mitgliedsnummer}}</li>'
                    .'<li>Eintrittsdatum: {{mitglied.eintrittsdatum}}</li>'
                    .'<li>Abteilung(en): {{mitglied.abteilungen}}</li>'
                    .'<li>Monatsbeitrag: {{mitglied.beitrag}}</li>'
                    .'</ul>'
                    .'<p>Bei Fragen stehen wir Ihnen gerne zur Verfuegung.</p>'
                    .'<p>Mit freundlichen Grueszen<br>{{verein.vorsitzender}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => 1,
                'updated_by' => 1,
            ],
            [
                'name' => 'Austrittsbestaetigung',
                'type' => 'email',
                'category' => 'exit',
                'subject' => 'Austrittsbestaetigung - {{verein.name}}',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>hiermit bestaetigen wir Ihren Austritt aus dem <strong>{{verein.name}}</strong>.</p>'
                    .'<p>Wir bedauern Ihren Entschluss und wuenschen Ihnen alles Gute.</p>'
                    .'<p>Mit freundlichen Grueszen<br>{{verein.vorsitzender}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => 1,
                'updated_by' => 1,
            ],
            [
                'name' => 'Zahlungserinnerung',
                'type' => 'email',
                'category' => 'reminder',
                'subject' => 'Zahlungserinnerung - {{verein.name}}',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>leider konnten wir fuer den folgenden Zeitraum noch keinen Zahlungseingang feststellen:</p>'
                    .'<p><strong>Mitgliedsbeitrag: {{mitglied.beitrag}}</strong></p>'
                    .'<p>Bitte ueberweisen Sie den offenen Betrag auf folgendes Konto:</p>'
                    .'<ul>'
                    .'<li>Kontoinhaber: {{verein.name}}</li>'
                    .'<li>IBAN: {{verein.iban}}</li>'
                    .'<li>BIC: {{verein.bic}}</li>'
                    .'<li>Bank: {{verein.bankname}}</li>'
                    .'</ul>'
                    .'<p>Sollte sich die Zahlung mit diesem Schreiben ueberschnitten haben, bitten wir um Entschuldigung.</p>'
                    .'<p>Mit freundlichen Grueszen<br>{{verein.kassenwart}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => 1,
                'updated_by' => 1,
            ],
            [
                'name' => 'Serienbrief - Allgemein',
                'type' => 'letter',
                'category' => 'general',
                'subject' => 'Mitteilung',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>[Ihr Text hier]</p>'
                    .'<p>Mit freundlichen Grueszen</p>'
                    .'<p>{{verein.vorsitzender}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => 1,
                'updated_by' => 1,
            ],
            [
                'name' => 'SEPA-Lastschriftmandat',
                'type' => 'sepa_mandate',
                'category' => 'billing',
                'subject' => 'SEPA-Lastschriftmandat',
                'body' => '<h2>SEPA-Lastschriftmandat</h2>'
                    .'<p><strong>Glaeubiger:</strong> {{verein.name}}<br>'
                    .'Glaeubiger-Identifikationsnummer: {{verein.glaeubigerid}}</p>'
                    .'<p><strong>Mandatsreferenz:</strong> {{sepa.mandatsreferenz}}</p>'
                    .'<p>Ich ermaechtige den {{verein.name}}, Zahlungen von meinem Konto mittels Lastschrift einzuziehen. '
                    .'Zugleich weise ich mein Kreditinstitut an, die vom {{verein.name}} auf mein Konto gezogenen Lastschriften einzuloesen.</p>'
                    .'<p><strong>Kontoinhaber:</strong> {{sepa.kontoinhaber}}<br>'
                    .'<strong>IBAN:</strong> {{sepa.iban_masked}}</p>'
                    .'<p>Datum: {{datum.heute}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => 1,
                'updated_by' => 1,
            ],
        ];

        foreach ($templates as $templateData) {
            Template::create($templateData);
        }
    }
}
