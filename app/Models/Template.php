<?php

namespace App\Models;

use App\Enums\TemplateCategory;
use App\Enums\TemplateType;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Template extends Model
{
    use HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'category',
        'subject',
        'body',
        'is_default',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'type' => TemplateType::class,
            'category' => TemplateCategory::class,
        ];
    }

    /**
     * Created by (user).
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Last edited by (user).
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Correspondence entries that use this template.
     *
     * @return HasMany<CorrespondenceLog, $this>
     */
    public function correspondenceLogs(): HasMany
    {
        return $this->hasMany(CorrespondenceLog::class);
    }

    /**
     * Active templates.
     *
     * @param  Builder<Template>  $query
     * @return Builder<Template>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Filter by type.
     *
     * @param  Builder<Template>  $query
     * @return Builder<Template>
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Type label for display.
     */
    public function getTypeLabelAttribute(): string
    {
        return $this->type->label();
    }

    /**
     * Category label for display.
     */
    public function getCategoryLabelAttribute(): string
    {
        return $this->category?->label() ?? '-';
    }

    /**
     * Available placeholders, grouped: group label => placeholder => description.
     *
     * @return array<string, array<string, string>>
     */
    public static function availablePlaceholders(): array
    {
        return [
            'Vereinsdaten' => [
                '{{verein.name}}' => 'Vereinsname (offiziell)',
                '{{verein.name_kurz}}' => 'Vereinsname (kurz)',
                '{{verein.strasse}}' => 'Straße + Hausnummer',
                '{{verein.plz}}' => 'PLZ',
                '{{verein.ort}}' => 'Ort',
                '{{verein.email}}' => 'E-Mail',
                '{{verein.homepage}}' => 'Website',
                '{{verein.telefon}}' => 'Telefon',
                '{{verein.vorsitzender}}' => '1. Vorsitzende/r',
                '{{verein.kassenwart}}' => 'Kassenwart',
                '{{verein.registernummer}}' => 'Vereinsregisternummer',
                '{{verein.steuernummer}}' => 'Steuernummer',
                '{{verein.iban}}' => 'IBAN (formatiert)',
                '{{verein.bic}}' => 'BIC',
                '{{verein.glaeubigerid}}' => 'Gläubiger-ID',
                '{{verein.bankname}}' => 'Bankname',
            ],
            'Mitgliedsdaten' => [
                '{{mitglied.anrede}}' => 'Anrede',
                '{{mitglied.titel}}' => 'Titel',
                '{{mitglied.vorname}}' => 'Vorname',
                '{{mitglied.nachname}}' => 'Nachname',
                '{{mitglied.strasse}}' => 'Straße + Hausnummer',
                '{{mitglied.plz}}' => 'PLZ',
                '{{mitglied.ort}}' => 'Ort',
                '{{mitglied.email}}' => 'E-Mail',
                '{{mitglied.telefon}}' => 'Telefon',
                '{{mitglied.mitgliedsnummer}}' => 'Mitgliedsnummer',
                '{{mitglied.eintrittsdatum}}' => 'Eintrittsdatum',
                '{{mitglied.geburtsdatum}}' => 'Geburtsdatum',
                '{{mitglied.status}}' => 'Status',
                '{{mitglied.abteilungen}}' => 'Abteilungen (kommagetrennt)',
                '{{mitglied.zahlungsart}}' => 'Zahlungsart',
                '{{mitglied.zahlungsrhythmus}}' => 'Zahlungsrhythmus (z.B. Jährlich)',
            ],
            'Beiträge' => [
                '{{mitglied.beitrag}}' => 'Beitrag laut Zahlungsrhythmus',
                '{{mitglied.beitrag_monatlich}}' => 'Monatsbeitrag gesamt',
                '{{mitglied.beitrag_quartalsweise}}' => 'Quartalsbeitrag gesamt',
                '{{mitglied.beitrag_halbjaehrlich}}' => 'Halbjahrsbeitrag gesamt',
                '{{mitglied.beitrag_jaehrlich}}' => 'Jahresbeitrag gesamt',
                '{{mitglied.beitrag_details}}' => 'Beiträge pro Abteilung (Detail)',
                '{{mitglied.einmalbeitraege}}' => 'Einmalbeiträge Summe',
                '{{mitglied.einmalbeitraege_details}}' => 'Einmalbeiträge (Detail)',
                '{{mitglied.beitrag_gesamt}}' => 'Gesamtbeitrag inkl. Einmalbeiträge',
            ],
            'SEPA-spezifisch' => [
                '{{sepa.mandatsreferenz}}' => 'Mandatsreferenz',
                '{{sepa.mandatsdatum}}' => 'Mandatsdatum',
                '{{sepa.iban_masked}}' => 'IBAN (maskiert)',
                '{{sepa.kontoinhaber}}' => 'Kontoinhaber',
            ],
            'System' => [
                '{{datum.heute}}' => 'Heutiges Datum',
                '{{datum.jahr}}' => 'Aktuelles Jahr',
                '{{app.url}}' => 'Adresse der Anwendung',
                '{{app.name}}' => 'Name der Anwendung',
            ],
            'Rechnung' => [
                '{{rechnung.nummer}}' => 'Rechnungsnummer (aktuelle Rechnung)',
                '{{rechnung.betrag}}' => 'Rechnungsbetrag',
                '{{rechnung.faellig_am}}' => 'Fälligkeitsdatum',
                '{{rechnung.zeitraum}}' => 'Abrechnungszeitraum',
                '{{rechnung.positionen}}' => 'Rechnungspositionen (Detail)',
            ],
        ];
    }
}
