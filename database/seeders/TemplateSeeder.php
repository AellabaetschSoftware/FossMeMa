<?php

namespace Database\Seeders;

use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        // The first user, if there is one (a production installation has none when the seeders run)
        $creatorId = User::query()->oldest('id')->value('id');

        $templates = [
            [
                'name' => 'Willkommensschreiben',
                'type' => 'email',
                'category' => 'welcome',
                'subject' => 'Willkommen im {{verein.name}}!',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>wir freuen uns, Sie als neues Mitglied im <strong>{{verein.name}}</strong> begrüßen zu dürfen!</p>'
                    .'<p>Ihre Mitgliedsdaten:</p>'
                    .'<ul>'
                    .'<li>Mitgliedsnummer: {{mitglied.mitgliedsnummer}}</li>'
                    .'<li>Eintrittsdatum: {{mitglied.eintrittsdatum}}</li>'
                    .'<li>Abteilung(en): {{mitglied.abteilungen}}</li>'
                    .'<li>Monatsbeitrag: {{mitglied.beitrag}}</li>'
                    .'</ul>'
                    .'<p>Bei Fragen stehen wir Ihnen gerne zur Verfügung.</p>'
                    .'<p>Mit freundlichen Grüßen<br>{{verein.vorsitzender}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => $creatorId,
                'updated_by' => $creatorId,
            ],
            [
                'name' => 'Austrittsbestätigung',
                'type' => 'email',
                'category' => 'exit',
                'subject' => 'Austrittsbestätigung - {{verein.name}}',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>hiermit bestätigen wir Ihren Austritt aus dem <strong>{{verein.name}}</strong>.</p>'
                    .'<p>Wir bedauern Ihren Entschluss und wünschen Ihnen alles Gute.</p>'
                    .'<p>Mit freundlichen Grüßen<br>{{verein.vorsitzender}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => $creatorId,
                'updated_by' => $creatorId,
            ],
            [
                'name' => 'Zahlungserinnerung',
                'type' => 'email',
                'category' => 'reminder',
                'subject' => 'Zahlungserinnerung - {{verein.name}}',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>leider konnten wir für den folgenden Zeitraum noch keinen Zahlungseingang feststellen:</p>'
                    .'<p><strong>Mitgliedsbeitrag: {{mitglied.beitrag}}</strong></p>'
                    .'<p>Bitte überweisen Sie den offenen Betrag auf folgendes Konto:</p>'
                    .'<ul>'
                    .'<li>Kontoinhaber: {{verein.name}}</li>'
                    .'<li>IBAN: {{verein.iban}}</li>'
                    .'<li>BIC: {{verein.bic}}</li>'
                    .'<li>Bank: {{verein.bankname}}</li>'
                    .'</ul>'
                    .'<p>Sollte sich die Zahlung mit diesem Schreiben überschnitten haben, bitten wir um Entschuldigung.</p>'
                    .'<p>Mit freundlichen Grüßen<br>{{verein.kassenwart}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => $creatorId,
                'updated_by' => $creatorId,
            ],
            [
                'name' => 'Serienbrief - Allgemein',
                'type' => 'letter',
                'category' => 'general',
                'subject' => 'Mitteilung',
                'body' => '<p>Sehr geehrte/r {{mitglied.anrede}} {{mitglied.titel}} {{mitglied.nachname}},</p>'
                    .'<p>[Ihr Text hier]</p>'
                    .'<p>Mit freundlichen Grüßen</p>'
                    .'<p>{{verein.vorsitzender}}<br>{{verein.name}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => $creatorId,
                'updated_by' => $creatorId,
            ],
            [
                'name' => 'SEPA-Lastschriftmandat',
                'type' => 'sepa_mandate',
                'category' => 'billing',
                'subject' => 'SEPA-Lastschriftmandat',
                'body' => '<h2>SEPA-Lastschriftmandat</h2>'
                    .'<p><strong>Gläubiger:</strong> {{verein.name}}<br>'
                    .'Gläubiger-Identifikationsnummer: {{verein.glaeubigerid}}</p>'
                    .'<p><strong>Mandatsreferenz:</strong> {{sepa.mandatsreferenz}}</p>'
                    .'<p>Ich ermächtige den {{verein.name}}, Zahlungen von meinem Konto mittels Lastschrift einzuziehen. '
                    .'Zugleich weise ich mein Kreditinstitut an, die vom {{verein.name}} auf mein Konto gezogenen Lastschriften einzulösen.</p>'
                    .'<p><strong>Kontoinhaber:</strong> {{sepa.kontoinhaber}}<br>'
                    .'<strong>IBAN:</strong> {{sepa.iban_masked}}</p>'
                    .'<p>Datum: {{datum.heute}}</p>',
                'is_default' => true,
                'is_active' => true,
                'created_by' => $creatorId,
                'updated_by' => $creatorId,
            ],
        ];

        foreach ($templates as $templateData) {
            Template::create($templateData);
        }
    }
}
