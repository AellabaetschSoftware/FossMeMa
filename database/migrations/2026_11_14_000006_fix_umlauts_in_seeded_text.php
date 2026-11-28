<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Words that were stored with ae/oe/ue/ss instead of umlauts and sharp s.
     * Only whole words are replaced; placeholders like {{verein.strasse}} stay as they are.
     *
     * @var array<string, string>
     */
    private const WORDS = [
        'Abrechnungslaeufe' => 'Abrechnungsläufe',
        'Aenderungen' => 'Änderungen',
        'Aktivitaeten' => 'Aktivitäten',
        'Aufnahmegebuehr' => 'Aufnahmegebühr',
        'Aufzaehlung' => 'Aufzählung',
        'Ausfuehren' => 'Ausführen',
        'Ausfuehrung' => 'Ausführung',
        'Ausgefuehrt' => 'Ausgeführt',
        'Austrittsbestaetigung' => 'Austrittsbestätigung',
        'Beitraege' => 'Beiträge',
        'Beitrittserkaerung' => 'Beitrittserklärung',
        'Bestaetigen' => 'Bestätigen',
        'Bestaetigt' => 'Bestätigt',
        'Einmalbeitraege' => 'Einmalbeiträge',
        'Einmalgebuehren' => 'Einmalgebühren',
        'Eintraege' => 'Einträge',
        'Einzuege' => 'Einzüge',
        'Empfaenger' => 'Empfänger',
        'Entwuerfe' => 'Entwürfe',
        'Faellig' => 'Fällig',
        'Faelligkeitsdatum' => 'Fälligkeitsdatum',
        'Fuer' => 'Für',
        'Fussball' => 'Fußball',
        'Fussballabteilung' => 'Fußballabteilung',
        'Gebuehr' => 'Gebühr',
        'Gebuehrdatum' => 'Gebührdatum',
        'Gebuehren' => 'Gebühren',
        'Geloescht' => 'Gelöscht',
        'Glaeubiger' => 'Gläubiger',
        'Groesse' => 'Größe',
        'Gruendungsdatum' => 'Gründungsdatum',
        'Grueszen' => 'Grüßen',
        'Gueltig' => 'Gültig',
        'Gueltigkeit' => 'Gültigkeit',
        'Halbjaehrlich' => 'Halbjährlich',
        'Hauptstrasse' => 'Hauptstraße',
        'Jaehrlich' => 'Jährlich',
        'Jugendstrasse' => 'Jugendstraße',
        'Kuerzel' => 'Kürzel',
        'Linksbuendig' => 'Linksbündig',
        'Loeschen' => 'Löschen',
        'Maennlich' => 'Männlich',
        'Mueller' => 'Müller',
        'Musterstrasse' => 'Musterstraße',
        'Naechste' => 'Nächste',
        'Oeffentliche' => 'Öffentliche',
        'Persoenliche' => 'Persönliche',
        'Praefix' => 'Präfix',
        'Protokolleintraege' => 'Protokolleinträge',
        'Rechtsbuendig' => 'Rechtsbündig',
        'Rueckgabe' => 'Rückgabe',
        'Schluesselgebuehr' => 'Schlüsselgebühr',
        'Schriftgroesse' => 'Schriftgröße',
        'Statusuebergang' => 'Statusübergang',
        'Strasse' => 'Straße',
        'Ueberfaellig' => 'Überfällig',
        'Ueberschrift' => 'Überschrift',
        'Uebersicht' => 'Übersicht',
        'Ueberweisung' => 'Überweisung',
        'Ungueltiger' => 'Ungültiger',
        'Verfuegbare' => 'Verfügbare',
        'Verfuegung' => 'Verfügung',
        'Verschluesselung' => 'Verschlüsselung',
        'Vorabankuendigung' => 'Vorabankündigung',
        'Waehlen' => 'Wählen',
        'Waehrung' => 'Währung',
        'Zurueck' => 'Zurück',
        'Zurueckgewiesen' => 'Zurückgewiesen',
        'Zuruecksetzen' => 'Zurücksetzen',
        'aelter' => 'älter',
        'ausfuehren' => 'ausführen',
        'ausgefuehrt' => 'ausgeführt',
        'ausgefuehrte' => 'ausgeführte',
        'ausgewaehlt' => 'ausgewählt',
        'auswaehlen' => 'auswählen',
        'begrueszen' => 'begrüßen',
        'bestaetigen' => 'bestätigen',
        'bestaetigt' => 'bestätigt',
        'bestaetigte' => 'bestätigte',
        'duerfen' => 'dürfen',
        'einzuloesen' => 'einzulösen',
        'ergaenzen' => 'ergänzen',
        'ermaechtige' => 'ermächtige',
        'faehigen' => 'fähigen',
        'faellig' => 'fällig',
        'fuer' => 'für',
        'geloescht' => 'gelöscht',
        'hinzufuegen' => 'hinzufügen',
        'koennen' => 'können',
        'loeschen' => 'löschen',
        'moeglich' => 'möglich',
        'pruefen' => 'prüfen',
        'rueckgaengig' => 'rückgängig',
        'uebergefuehrt' => 'überführt',
        'ueberschnitten' => 'überschnitten',
        'uebersprungen' => 'übersprungen',
        'ueberweisen' => 'überweisen',
        'ungueltig' => 'ungültig',
        'waehlen' => 'wählen',
        'wuenschen' => 'wünschen',
    ];

    /**
     * Seeded letter templates by their current name; the old name is matched after the same replacement.
     */
    private const SEEDED_TEMPLATES = [
        'Willkommensschreiben', 'Austrittsbestätigung', 'Zahlungserinnerung', 'Serienbrief - Allgemein', 'SEPA-Lastschriftmandat',
    ];

    /**
     * Rewrite the texts that the seeders stored with the old spelling:
     * permission and role labels, setting descriptions and the seeded letter templates.
     * Templates with other names are user content and stay untouched.
     */
    public function up(): void
    {
        foreach (RolesAndPermissionsSeeder::permissionDefinitions() as $definition) {
            DB::table('permissions')->where('name', $definition['name'])->update([
                'display_name' => $definition['display_name'],
                'group_name' => $definition['group_name'],
            ]);
        }

        foreach (SettingsSeeder::definitions() as $setting) {
            DB::table('settings')
                ->where('setting_group', $setting['setting_group'])
                ->where('key', $setting['key'])
                ->update(['description' => $setting['description']]);
        }

        foreach (DB::table('templates')->get() as $template) {
            $name = $this->fix($template->name);

            if (! in_array($name, self::SEEDED_TEMPLATES, true)) {
                continue;
            }

            DB::table('templates')->where('id', $template->id)->update([
                'name' => $name,
                'subject' => $template->subject === null ? null : $this->fix($template->subject),
                'body' => $this->fix($template->body),
            ]);
        }
    }

    public function down(): void
    {
        // The old spelling is not restored.
    }

    private function fix(string $text): string
    {
        $parts = preg_split('/(\{\{[a-z_]+(?:\.[a-z_]+)+\}\})/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

        foreach ($parts as $i => $part) {
            // Odd indexes hold the captured placeholders
            if ($i % 2 === 0) {
                $parts[$i] = preg_replace_callback(
                    '/[A-Za-zÄÖÜäöüß]+/u',
                    fn (array $m) => self::WORDS[$m[0]] ?? $m[0],
                    $part,
                );
            }
        }

        return implode('', $parts);
    }
};
