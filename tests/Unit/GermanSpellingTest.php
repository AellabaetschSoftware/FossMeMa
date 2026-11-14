<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * UI text must use real umlauts and ß. Code identifiers stay ASCII English;
 * only German words that were once written as ae/oe/ue/ss are checked here.
 */
class GermanSpellingTest extends TestCase
{
    private const TRANSLITERATED_WORDS = [
        'Abrechnungslaeufe',
        'Aenderungen',
        'Aktivitaeten',
        'Aufnahmegebuehr',
        'Aufzaehlung',
        'Ausfuehren',
        'Ausfuehrung',
        'Ausgefuehrt',
        'Austrittsbestaetigung',
        'Beitraege',
        'Beitrittserkaerung',
        'Bestaetigen',
        'Bestaetigt',
        'Einmalbeitraege',
        'Einmalgebuehren',
        'Eintraege',
        'Einzuege',
        'Empfaenger',
        'Entwuerfe',
        'Faellig',
        'Faelligkeitsdatum',
        'Fuer',
        'Fussball',
        'Fussballabteilung',
        'Gebuehr',
        'Gebuehrdatum',
        'Gebuehren',
        'Geloescht',
        'Glaeubiger',
        'Groesse',
        'Gruendungsdatum',
        'Grueszen',
        'Gueltig',
        'Gueltigkeit',
        'Halbjaehrlich',
        'Hauptstrasse',
        'Jaehrlich',
        'Jugendstrasse',
        'Kuerzel',
        'Linksbuendig',
        'Loeschen',
        'Maennlich',
        'Mueller',
        'Musterstrasse',
        'Naechste',
        'Oeffentliche',
        'Persoenliche',
        'Praefix',
        'Protokolleintraege',
        'Rechtsbuendig',
        'Rueckgabe',
        'Schluesselgebuehr',
        'Schriftgroesse',
        'Statusuebergang',
        'Strasse',
        'Ueberfaellig',
        'Ueberschrift',
        'Uebersicht',
        'Ueberweisung',
        'Ungueltiger',
        'Verfuegbare',
        'Verfuegung',
        'Verschluesselung',
        'Vorabankuendigung',
        'Waehlen',
        'Waehrung',
        'Zurueck',
        'Zurueckgewiesen',
        'Zuruecksetzen',
        'aelter',
        'ausfuehren',
        'ausgefuehrt',
        'ausgefuehrte',
        'ausgewaehlt',
        'auswaehlen',
        'begrueszen',
        'bestaetigen',
        'bestaetigt',
        'bestaetigte',
        'duerfen',
        'einzuloesen',
        'ergaenzen',
        'ermaechtige',
        'faehigen',
        'faellig',
        'fuer',
        'geloescht',
        'hinzufuegen',
        'koennen',
        'loeschen',
        'moeglich',
        'pruefen',
        'rueckgaengig',
        'uebergefuehrt',
        'ueberschnitten',
        'uebersprungen',
        'ueberweisen',
        'ungueltig',
        'waehlen',
        'wuenschen',
    ];

    public function test_ui_text_uses_umlauts_instead_of_transliterations(): void
    {
        $found = [];

        foreach (['resources/views', 'app', 'database/seeders'] as $directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2).'/'.$directory));

            foreach ($iterator as $file) {
                if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }

                // Template placeholders such as {{verein.strasse}} are fixed keys and stay ASCII
                $content = preg_replace('/\{\{[a-z_]+(?:\.[a-z_]+)+\}\}/', '', file_get_contents($file->getPathname()));

                preg_match_all('/[A-Za-zÄÖÜäöüß]+/u', $content, $matches);
                foreach (array_intersect(array_unique($matches[0]), self::TRANSLITERATED_WORDS) as $word) {
                    $found[] = $word.' in '.str_replace(dirname(__DIR__, 2).'/', '', $file->getPathname());
                }
            }
        }

        $this->assertSame([], $found, 'Use ä, ö, ü and ß in UI text');
    }
}
