# Verfeinertes Konzept & ER-Diagramm

---

## 1. FOSS-Prüfung aller Komponenten

Jede verwendete Komponente muss unter einer anerkannten Open-Source-Lizenz stehen:

```
┌────────────────────────────┬─────────────────────┬──────────┬─────┐
│ Komponente                 │ Lizenz              │ FOSS     │ OK  │
├────────────────────────────┼─────────────────────┼──────────┼─────┤
│ Laravel 11                 │ MIT                 │ ✅       │ ✅  │
│ Livewire 3                 │ MIT                 │ ✅       │ ✅  │
│ Alpine.js                  │ MIT                 │ ✅       │ ✅  │
│ Tailwind CSS               │ MIT                 │ ✅       │ ✅  │
│ Spatie Laravel-Permission  │ MIT                 │ ✅       │ ✅  │
│ barryvdh/laravel-dompdf    │ MIT                 │ ✅       │ ✅  │
│ DomPDF                     │ LGPL-2.1            │ ✅       │ ✅  │
│ AbcAeffchen/SEPA           │ LGPL-3.0            │ ✅       │ ✅  │
│ PhpSpreadsheet             │ MIT                 │ ✅       │ ✅  │
│ jschaedl/iban-validation   │ MIT                 │ ✅       │ ✅  │
│ Chart.js                   │ MIT                 │ ✅       │ ✅  │
│ PHPUnit                    │ BSD-3-Clause        │ ✅       │ ✅  │
│ Laravel Breeze             │ MIT                 │ ✅       │ ✅  │
│ Laravel Dusk               │ MIT                 │ ✅       │ ✅  │
├────────────────────────────┼─────────────────────┼──────────┼─────┤
│ TinyMCE (Self-Hosted)      │ MIT (Core)          │ ⚠️       │ ❌  │
│  → Ersatz: Tiptap Editor   │ MIT                 │ ✅       │ ✅  │
├────────────────────────────┼─────────────────────┼──────────┼─────┤
│ Maatwebsite/Laravel-Excel  │ MIT                 │ ⚠️  *    │ ──  │
│  → Alternative: openspout  │ MIT                 │ ✅       │ ✅  │
│  → oder PhpSpreadsheet     │ MIT                 │ ✅       │ ✅  │
└────────────────────────────┴─────────────────────┴──────────┴─────┘

* Maatwebsite/Excel ist MIT, aber neuere Versionen tendieren zu 
  Freemium. Zur Sicherheit: PhpSpreadsheet direkt verwenden.
```

### Bereinigter FOSS-Stack

```
┌────────────────────┬─────────────────────────────────────┬────────┐
│ Komponente         │ Technologie                         │ Lizenz │
├────────────────────┼─────────────────────────────────────┼────────┤
│ Backend-Framework  │ Laravel 12 (PHP 8.4+)               │ MIT    │
│ Datenbank          │ MySQL 8.0+ / MariaDB 10.6+          │ GPL    │
│ Frontend-Reaktivit.│ Livewire 3 + Alpine.js              │ MIT    │
│ CSS-Framework      │ Tailwind CSS                        │ MIT    │
│ Auth & Rollen      │ Laravel Breeze + Spatie Permission   │ MIT    │
│ PDF-Generierung    │ barryvdh/laravel-dompdf (DomPDF)    │ MIT    │
│ SEPA-XML           │ AbcAeffchen/SEPA                    │ LGPL-3 │
│ IBAN-Validierung   │ jschaedl/iban-validation             │ MIT    │
│ Excel/CSV-Export   │ openspout (PhpSpreadsheet braucht GD)│ MIT    │
│ WYSIWYG-Editor     │ Tiptap                              │ MIT    │
│ Charts             │ Chart.js                             │ MIT    │
│ Testing            │ PHPUnit + Laravel Dusk               │ BSD/MIT│
└────────────────────┴─────────────────────────────────────┴────────┘
```

---

## 2. Ergänzung: Vereinsstammdaten & Systemeinstellungen

### 2.1 Vereinsstammdaten (`club`)

Diese Daten werden **zentral in einer eigenen Tabelle** (genau ein Datensatz) gespeichert. Der Vorteil gegenüber einer Key-Value-Tabelle:
- Feste Typisierung pro Feld
- Direkte Validierung
- Einfacher Zugriff in Templates: `{{verein.name}}`, `{{verein.email}}`

```
Vereinsstammdaten umfassen:

ALLGEMEIN
├── Vereinsname (offiziell)
├── Vereinsname (kurz)
├── Gründungsdatum
├── Vereinsregisternummer
├── Registergericht
├── Steuernummer
└── Logo (Dateipfad)

ADRESSE
├── Straße + Hausnummer
├── PLZ + Ort
├── Bundesland
└── Land

KONTAKT
├── Telefon
├── Fax (optional)
├── E-Mail-Adresse
└── Website/Homepage

PERSONEN (für Briefköpfe, Unterschriften)
├── 1. Vorsitzende/r
├── 2. Vorsitzende/r
└── Kassenwart/Schatzmeister

BANKVERBINDUNG
├── IBAN
├── BIC
├── Bankname
├── Kontoinhaber
└── Gläubiger-Identifikationsnummer (SEPA)
```

### 2.2 Systemeinstellungen (`settings`)

Flexible Key-Value-Tabelle mit Gruppierung für alle konfigurierbaren Parameter:

```
Gruppe: app
├── app_url              → https://verein.example.de/verwaltung
├── app_name             → Vereinsverwaltung TSV Musterstadt
├── language             → de
├── timezone             → Europe/Berlin
├── date_format          → d.m.Y
└── currency             → EUR

Gruppe: mail
├── smtp_host            → mail.example.de
├── smtp_port            → 587
├── smtp_username        → verwaltung@verein.de
├── smtp_password        → (verschlüsselt)
├── smtp_encryption      → tls
├── mail_from_address    → verwaltung@verein.de
└── mail_from_name       → TSV Musterstadt Verwaltung

Gruppe: member
├── member_number_prefix → TSV-
├── member_number_next   → 1042
├── member_number_digits → 5      (→ TSV-01042)
└── default_billing_cycle→ yearly

Gruppe: billing
├── default_due_days     → 14
├── invoice_number_format→ RE-{YEAR}-{NUM}
└── invoice_number_next  → 1

Gruppe: sepa
├── batch_booking        → true  (Sammelbuchung)
├── sequence_type_default→ RCUR
└── pre_notification_days→ 14    (Vorabankündigung)

Gruppe: template
├── letter_paper_format  → A4
├── letter_margin_top    → 25     (mm)
├── letter_margin_bottom → 20
├── letter_margin_left   → 25
├── letter_margin_right  → 20
└── letter_font_size     → 11
```

### 2.3 Template-Platzhalter (Gesamtübersicht)

```
VEREINSDATEN                    MITGLIEDSDATEN
{{verein.name}}                 {{mitglied.anrede}}
{{verein.name_kurz}}            {{mitglied.titel}}
{{verein.strasse}}              {{mitglied.vorname}}
{{verein.plz}}                  {{mitglied.nachname}}
{{verein.ort}}                  {{mitglied.strasse}}
{{verein.email}}                {{mitglied.plz}}
{{verein.homepage}}             {{mitglied.ort}}
{{verein.telefon}}              {{mitglied.email}}
{{verein.vorsitzender}}         {{mitglied.telefon}}
{{verein.kassenwart}}           {{mitglied.mitgliedsnummer}}
{{verein.registernummer}}       {{mitglied.eintrittsdatum}}
{{verein.steuernummer}}         {{mitglied.geburtsdatum}}
{{verein.iban}}                 {{mitglied.status}}
{{verein.bic}}                  {{mitglied.abteilungen}}
{{verein.glaeubigerid}}         {{mitglied.beitrag}}
{{verein.bankname}}             {{mitglied.zahlungsart}}

SEPA-SPEZIFISCH                 SYSTEM
{{sepa.mandatsreferenz}}        {{datum.heute}}
{{sepa.mandatsdatum}}           {{datum.jahr}}
{{sepa.iban_masked}}            {{app.url}}
{{sepa.kontoinhaber}}           {{app.name}}

ABRECHNUNG
{{rechnung.nummer}}
{{rechnung.betrag}}
{{rechnung.faellig_am}}
{{rechnung.zeitraum}}
{{rechnung.positionen}}
```

---

## 3. Vollständiges ER-Diagramm

### 3.1 Beziehungsübersicht (visuell)

```
                          ┌──────────────┐
                          │   club       │  (Vereinsstammdaten
                          │   (1 Zeile)  │   singleton)
                          └──────────────┘


                          ┌──────────────┐
                          │  settings    │  (Key-Value
                          │              │   Konfiguration)
                          └──────────────┘



  ┌──────────┐    n:m     ┌──────────────┐    n:m    ┌──────────────────┐
  │  roles   │◄──────────►│    users      │◄────────►│  departments     │
  └──────────┘            └──────────────┘           └──────────────────┘
       │                         │                          │
       │ n:m                     │ 1:n                      │ 1:n
       ▼                         │ (created_by)             ▼
  ┌──────────────┐              │                   ┌──────────────────┐
  │ permissions  │              │                   │ fee_structures   │
  └──────────────┘              │                   └──────────────────┘
                                │                          │
                                ▼                          │
                     ┌───────────────────┐                │
                     │     members       │                │
                     └───────────────────┘                │
                        │     │      │                     │
              1:1       │     │ n:m  │ 1:n                │
              ▼         │     ▼      ▼                     │
   ┌─────────────────┐ │  ┌────────────────────┐          │
   │ payment_details │ │  │ member_department  │◄─────────┘
   └─────────────────┘ │  │ (Pivot + fee_str.) │
                        │  └────────────────────┘
                        │
              1:n       │
              ▼         │ 1:n
   ┌─────────────────┐ │         ┌─────────────────┐
   │ one_time_fees   │ │         │  billing_runs   │
   └─────────────────┘ │         └─────────────────┘
              │         │              │          │
              │         │         1:n  │          │ 1:n
              │         │              ▼          ▼
              │         │     ┌──────────┐  ┌───────────────┐
              │         └────►│ invoices │  │ sepa_exports  │
              │               └──────────┘  └───────────────┘
              │                    │              │
              └──────────►        │ 1:n          │ 1:n
                                  ▼              ▼
                          ┌───────────────┐ ┌────────────────────┐
                          │ invoice_items │ │ sepa_transactions  │
                          └───────────────┘ └────────────────────┘



  ┌──────────────┐      ┌──────────────────────┐
  │  templates   │      │  correspondence_log  │
  └──────────────┘      └──────────────────────┘
         │ 1:n                    │ 1:n
         ▼                        ▼
         └──────────────► ┌────────────────────────────┐
                          │ correspondence_recipients  │
                          └────────────────────────────┘



  ┌──────────────┐      ┌──────────────┐
  │  audit_logs  │      │  documents   │
  │ (polymorph)  │      │ (polymorph)  │
  └──────────────┘      └──────────────┘
```

### 3.2 Detaillierte Tabellendefinitionen

---

#### 🏛️ VEREINS- & SYSTEMTABELLEN

```sql
-- =====================================================
-- TABELLE: club (Vereinsstammdaten - genau 1 Zeile)
-- =====================================================
club
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
│
│   -- Allgemein
├── name                    VARCHAR(255)     NOT NULL        -- "Turn- und Sportverein Musterstadt 1900 e.V."
├── short_name              VARCHAR(100)     NULL            -- "TSV Musterstadt"
├── founding_date           DATE             NULL            -- Gründungsdatum
├── registry_number         VARCHAR(100)     NULL            -- VR 12345
├── registry_court          VARCHAR(255)     NULL            -- "Amtsgericht Musterstadt"
├── tax_number              VARCHAR(50)      NULL            -- Steuernummer
├── logo_path               VARCHAR(500)     NULL            -- storage/club/logo.png
│
│   -- Adresse
├── street                  VARCHAR(255)     NULL
├── house_number            VARCHAR(20)      NULL
├── zip_code                VARCHAR(10)      NULL
├── city                    VARCHAR(255)     NULL
├── state                   VARCHAR(100)     NULL            -- Bundesland
├── country                 VARCHAR(2)       DEFAULT 'DE'    -- ISO 3166-1 alpha-2
│
│   -- Kontakt
├── phone                   VARCHAR(50)      NULL
├── fax                     VARCHAR(50)      NULL
├── email                   VARCHAR(255)     NULL
├── website                 VARCHAR(500)     NULL
│
│   -- Verantwortliche Personen
├── chairman_name           VARCHAR(255)     NULL            -- 1. Vorsitzende/r
├── vice_chairman_name      VARCHAR(255)     NULL            -- 2. Vorsitzende/r
├── treasurer_name          VARCHAR(255)     NULL            -- Kassenwart
│
│   -- Bankverbindung
├── iban                    VARCHAR(255)     NULL  ENCRYPTED -- Vereins-IBAN
├── bic                     VARCHAR(20)      NULL            -- BIC
├── bank_name               VARCHAR(255)     NULL
├── account_holder          VARCHAR(255)     NULL            -- Kontoinhaber
├── creditor_id             VARCHAR(35)      NULL            -- Gläubiger-ID (DE98ZZZ...)
│
│   -- Timestamps
├── created_at              TIMESTAMP        NULL
└── updated_at              TIMESTAMP        NULL


-- =====================================================
-- TABELLE: settings (Key-Value-Konfiguration)
-- =====================================================
settings
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── group                   VARCHAR(50)      NOT NULL        -- 'app','mail','member','billing','sepa','template'
├── key                     VARCHAR(100)     NOT NULL        -- 'smtp_host', 'app_url', etc.
├── value                   TEXT             NULL            -- Wert (ggf. verschlüsselt)
├── type                    VARCHAR(20)      DEFAULT 'string'-- string|integer|boolean|encrypted|json
├── description             VARCHAR(500)     NULL            -- Beschreibung für UI
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── UNIQUE INDEX (group, key)
```

---

#### 👤 BENUTZER- & RECHTEVERWALTUNG

```sql
-- =====================================================
-- TABELLE: users (Anwendungsbenutzer)
-- =====================================================
users
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── name                    VARCHAR(255)     NOT NULL
├── email                   VARCHAR(255)     NOT NULL UNIQUE
├── email_verified_at       TIMESTAMP        NULL
├── password                VARCHAR(255)     NOT NULL        -- bcrypt Hash
├── is_active               BOOLEAN          DEFAULT true
├── last_login_at           TIMESTAMP        NULL
├── last_login_ip           VARCHAR(45)      NULL            -- IPv4/IPv6
├── remember_token          VARCHAR(100)     NULL
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
└── deleted_at              TIMESTAMP        NULL            -- Soft Delete


-- =====================================================
-- TABELLE: roles (Spatie Permission - vorgegeben)
-- =====================================================
roles
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── name                    VARCHAR(125)     NOT NULL UNIQUE -- 'admin','board','department_head','readonly'
├── display_name            VARCHAR(255)     NULL            -- 'Administrator'
├── guard_name              VARCHAR(125)     NOT NULL        -- 'web'
├── created_at              TIMESTAMP        NULL
└── updated_at              TIMESTAMP        NULL


-- =====================================================
-- TABELLE: permissions (Spatie Permission - vorgegeben)
-- =====================================================
permissions
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── name                    VARCHAR(125)     NOT NULL UNIQUE -- 'members.create','billing.run'
├── display_name            VARCHAR(255)     NULL            -- 'Mitglieder anlegen'
├── group_name              VARCHAR(50)      NULL            -- UI-Gruppierung
├── guard_name              VARCHAR(125)     NOT NULL        -- 'web'
├── created_at              TIMESTAMP        NULL
└── updated_at              TIMESTAMP        NULL


-- =====================================================
-- PIVOT: role_has_permissions
-- =====================================================
role_has_permissions
├── permission_id           BIGINT UNSIGNED  FK → permissions.id
├── role_id                 BIGINT UNSIGNED  FK → roles.id
└── PRIMARY KEY (permission_id, role_id)


-- =====================================================
-- PIVOT: model_has_roles (User ↔ Rolle)
-- =====================================================
model_has_roles
├── role_id                 BIGINT UNSIGNED  FK → roles.id
├── model_type              VARCHAR(255)     NOT NULL        -- 'App\Models\User'
├── model_id                BIGINT UNSIGNED  NOT NULL
└── PRIMARY KEY (role_id, model_id, model_type)


-- =====================================================
-- PIVOT: model_has_permissions (direkte Rechte)
-- =====================================================
model_has_permissions
├── permission_id           BIGINT UNSIGNED  FK → permissions.id
├── model_type              VARCHAR(255)     NOT NULL
├── model_id                BIGINT UNSIGNED  NOT NULL
└── PRIMARY KEY (permission_id, model_id, model_type)


-- =====================================================
-- PIVOT: user_department (Benutzer verwaltet Abteilung)
-- =====================================================
user_department
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── user_id                 BIGINT UNSIGNED  FK → users.id
├── department_id           BIGINT UNSIGNED  FK → departments.id
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── UNIQUE INDEX (user_id, department_id)
```

---

#### 🏢 ABTEILUNGEN & BEITRAGSSTRUKTUREN

```sql
-- =====================================================
-- TABELLE: departments (Abteilungen)
-- =====================================================
departments
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── name                    VARCHAR(255)     NOT NULL        -- "Fußball"
├── short_name              VARCHAR(50)      NULL            -- "FB"
├── description             TEXT             NULL
├── contact_email           VARCHAR(255)     NULL
├── is_active               BOOLEAN          DEFAULT true
├── sort_order              INT              DEFAULT 0
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
└── deleted_at              TIMESTAMP        NULL            -- Soft Delete


-- =====================================================
-- TABELLE: fee_structures (Beitragsstrukturen)
-- Jede Abteilung kann mehrere Beitragsstufen haben
-- =====================================================
fee_structures
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── department_id           BIGINT UNSIGNED  FK → departments.id
├── name                    VARCHAR(255)     NOT NULL        -- "Erwachsene","Jugend","Familie","Ehrenmitglied"
├── description             VARCHAR(500)     NULL
│
│   -- Beiträge pro Frequenz
├── amount_monthly          DECIMAL(8,2)     DEFAULT 0.00   -- Monatsbeitrag
├── amount_quarterly        DECIMAL(8,2)     DEFAULT 0.00   -- Quartalsbeitrag
├── amount_halfyearly       DECIMAL(8,2)     DEFAULT 0.00   -- Halbjahresbeitrag
├── amount_yearly           DECIMAL(8,2)     DEFAULT 0.00   -- Jahresbeitrag
│
│   -- Gültigkeit (für Beitragsänderungen)
├── valid_from              DATE             NOT NULL
├── valid_to                DATE             NULL            -- NULL = unbefristet
│
├── is_active               BOOLEAN          DEFAULT true
├── sort_order              INT              DEFAULT 0
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
└── deleted_at              TIMESTAMP        NULL

    INDEX (department_id, is_active, valid_from)
```

---

#### 👥 MITGLIEDER & ZAHLUNGSDATEN

```sql
-- =====================================================
-- TABELLE: members (Mitglieder-Stammdaten)
-- =====================================================
members
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── member_number           VARCHAR(50)      NOT NULL UNIQUE -- "TSV-01042"
│
│   -- Persönliche Daten
├── salutation              VARCHAR(20)      NULL            -- 'Herr','Frau','Divers',NULL
├── title                   VARCHAR(50)      NULL            -- 'Dr.','Prof. Dr.'
├── first_name              VARCHAR(255)     NOT NULL
├── last_name               VARCHAR(255)     NOT NULL
├── date_of_birth           DATE             NULL
├── gender                  CHAR(1)          NULL            -- 'm','f','d'
│
│   -- Adresse
├── street                  VARCHAR(255)     NULL
├── house_number            VARCHAR(20)      NULL
├── zip_code                VARCHAR(10)      NULL
├── city                    VARCHAR(255)     NULL
├── country                 VARCHAR(2)       DEFAULT 'DE'
│
│   -- Kontakt
├── phone                   VARCHAR(50)      NULL
├── mobile                  VARCHAR(50)      NULL
├── email                   VARCHAR(255)     NULL
│
│   -- Mitgliedschaft
├── entry_date              DATE             NOT NULL
├── exit_date               DATE             NULL
├── exit_reason             VARCHAR(500)     NULL
├── status                  ENUM('active',   NOT NULL DEFAULT 'active'
│                                'passive',
│                                'exited',
│                                'deceased')
│
│   -- Abrechnung
├── billing_cycle           ENUM('monthly',  NOT NULL DEFAULT 'yearly'
│                                'quarterly',
│                                'halfyearly',
│                                'yearly')
│
│   -- Meta
├── notes                   TEXT             NULL
├── created_by              BIGINT UNSIGNED  NULL  FK → users.id
├── updated_by              BIGINT UNSIGNED  NULL  FK → users.id
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
├── deleted_at              TIMESTAMP        NULL            -- Soft Delete
│
├── INDEX (status)
├── INDEX (last_name, first_name)
├── INDEX (entry_date)
└── INDEX (billing_cycle, status)


-- =====================================================
-- TABELLE: payment_details (Zahlungsinformationen)
-- Pro Mitglied genau ein aktiver Datensatz
-- =====================================================
payment_details
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── member_id               BIGINT UNSIGNED  FK → members.id
│
├── payment_method          ENUM('sepa_debit',  NOT NULL
│                                'bank_transfer',
│                                'cash')
│
│   -- Bankdaten (nur bei SEPA/Überweisung)
├── account_holder          VARCHAR(255)     NULL            -- Kontoinhaber
├── iban                    TEXT             NULL  ENCRYPTED -- AES-256 verschlüsselt!
├── bic                     VARCHAR(255)     NULL  ENCRYPTED
├── bank_name               VARCHAR(255)     NULL
│
│   -- SEPA-Mandat (nur bei SEPA)
├── mandate_reference       VARCHAR(35)      NULL  UNIQUE    -- z.B. "TSV-MR-2024-01042"
├── mandate_date            DATE             NULL            -- Unterschriftsdatum
├── mandate_status          ENUM('active',   NULL
│                                'revoked',
│                                'expired')
├── mandate_first_used_at   TIMESTAMP        NULL            -- Für FRST/RCUR-Bestimmung
│
├── is_active               BOOLEAN          DEFAULT true
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
├── INDEX (member_id, is_active)
└── INDEX (mandate_reference)


-- =====================================================
-- PIVOT: member_department (Mitglied ↔ Abteilung)
-- =====================================================
member_department
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── member_id               BIGINT UNSIGNED  FK → members.id
├── department_id           BIGINT UNSIGNED  FK → departments.id
├── fee_structure_id        BIGINT UNSIGNED  FK → fee_structures.id
│
├── joined_at               DATE             NOT NULL
├── left_at                 DATE             NULL
├── notes                   VARCHAR(500)     NULL
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
├── INDEX (member_id, department_id, left_at)
└── INDEX (department_id, left_at)
```

---

#### 💰 ABRECHNUNG & SEPA

```sql
-- =====================================================
-- TABELLE: one_time_fees (Einmalige Gebühren)
-- =====================================================
one_time_fees
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── member_id               BIGINT UNSIGNED  FK → members.id
├── description             VARCHAR(255)     NOT NULL        -- "Aufnahmegebühr","Schlüsselgebühr"
├── amount                  DECIMAL(8,2)     NOT NULL
├── fee_date                DATE             NOT NULL        -- Datum der Entstehung
├── due_date                DATE             NULL
├── status                  ENUM('pending',  NOT NULL DEFAULT 'pending'
│                                'invoiced',
│                                'paid',
│                                'cancelled')
├── invoice_id              BIGINT UNSIGNED  NULL  FK → invoices.id
├── notes                   VARCHAR(500)     NULL
├── created_by              BIGINT UNSIGNED  FK → users.id
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── INDEX (member_id, status)


-- =====================================================
-- TABELLE: billing_runs (Abrechnungsläufe)
-- =====================================================
billing_runs
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── name                    VARCHAR(255)     NOT NULL        -- "Jahresbeitrag 2025"
├── description             TEXT             NULL
│
├── billing_cycle           ENUM('monthly',  NOT NULL
│                                'quarterly',
│                                'halfyearly',
│                                'yearly')
├── period_from             DATE             NOT NULL        -- 2025-01-01
├── period_to               DATE             NOT NULL        -- 2025-12-31
├── due_date                DATE             NOT NULL        -- Fälligkeitsdatum
├── execution_date          DATE             NULL            -- Tatsächliches Ausführungsdatum
│
├── status                  ENUM('draft',    NOT NULL DEFAULT 'draft'
│                                'preview',
│                                'confirmed',
│                                'executed',
│                                'cancelled')
│
├── include_one_time_fees   BOOLEAN          DEFAULT true
│
│   -- Summen (werden bei Ausführung berechnet)
├── total_amount            DECIMAL(10,2)    DEFAULT 0.00
├── total_members           INT              DEFAULT 0
├── total_sepa_amount       DECIMAL(10,2)    DEFAULT 0.00
├── total_cash_amount       DECIMAL(10,2)    DEFAULT 0.00
├── total_transfer_amount   DECIMAL(10,2)    DEFAULT 0.00
│
├── notes                   TEXT             NULL
├── created_by              BIGINT UNSIGNED  FK → users.id
├── confirmed_by            BIGINT UNSIGNED  NULL  FK → users.id
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── INDEX (status, period_from)


-- =====================================================
-- TABELLE: invoices (Forderungen pro Mitglied)
-- =====================================================
invoices
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── billing_run_id          BIGINT UNSIGNED  FK → billing_runs.id
├── member_id               BIGINT UNSIGNED  FK → members.id
├── invoice_number          VARCHAR(50)      NOT NULL UNIQUE -- "RE-2025-0001"
│
├── total_amount            DECIMAL(8,2)     NOT NULL
├── paid_amount             DECIMAL(8,2)     DEFAULT 0.00
│
├── status                  ENUM('open',     NOT NULL DEFAULT 'open'
│                                'paid',
│                                'partial',
│                                'overdue',
│                                'cancelled',
│                                'refunded')
│
├── payment_method          ENUM('sepa_debit',  NOT NULL    -- Zum Zeitpunkt der Erstellung
│                                'bank_transfer',
│                                'cash')
│
├── due_date                DATE             NOT NULL
├── paid_date               DATE             NULL
├── notes                   VARCHAR(500)     NULL
│
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
├── INDEX (billing_run_id)
├── INDEX (member_id, status)
└── INDEX (status, due_date)


-- =====================================================
-- TABELLE: invoice_items (Rechnungspositionen)
-- =====================================================
invoice_items
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── invoice_id              BIGINT UNSIGNED  FK → invoices.id
│
├── type                    ENUM('membership_fee',  NOT NULL
│                                'one_time_fee')
│
├── description             VARCHAR(255)     NOT NULL        -- "Abt. Fußball - Erwachsene (Jan-Dez 2025)"
├── amount                  DECIMAL(8,2)     NOT NULL
│
│   -- Referenzen (je nach type)
├── department_id           BIGINT UNSIGNED  NULL  FK → departments.id
├── fee_structure_id        BIGINT UNSIGNED  NULL  FK → fee_structures.id
├── one_time_fee_id         BIGINT UNSIGNED  NULL  FK → one_time_fees.id
│
│   -- Zeitraum (nur bei membership_fee)
├── period_from             DATE             NULL
├── period_to               DATE             NULL
│
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── INDEX (invoice_id)


-- =====================================================
-- TABELLE: sepa_exports (SEPA-XML-Dateien)
-- =====================================================
sepa_exports
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── billing_run_id          BIGINT UNSIGNED  FK → billing_runs.id
│
├── message_id              VARCHAR(35)      NOT NULL UNIQUE -- Eindeutige ID im SEPA-XML
├── file_name               VARCHAR(255)     NOT NULL        -- "SEPA_2025-01-15_001.xml"
├── file_path               VARCHAR(500)     NOT NULL        -- storage/sepa/...
├── file_hash               VARCHAR(64)      NULL            -- SHA-256 zur Integritätsprüfung
│
├── collection_date         DATE             NOT NULL        -- Gewünschtes Einzugsdatum
├── total_amount            DECIMAL(10,2)    NOT NULL
├── transaction_count       INT              NOT NULL
│
├── status                  ENUM('created',  NOT NULL DEFAULT 'created'
│                                'downloaded',
│                                'submitted',
│                                'processed',
│                                'rejected')
│
├── created_by              BIGINT UNSIGNED  FK → users.id
├── downloaded_at           TIMESTAMP        NULL
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── INDEX (billing_run_id)


-- =====================================================
-- TABELLE: sepa_transactions (SEPA-Einzeltransaktionen)
-- =====================================================
sepa_transactions
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── sepa_export_id          BIGINT UNSIGNED  FK → sepa_exports.id
├── invoice_id              BIGINT UNSIGNED  FK → invoices.id
├── member_id               BIGINT UNSIGNED  FK → members.id
│
├── amount                  DECIMAL(8,2)     NOT NULL
├── mandate_reference       VARCHAR(35)      NOT NULL
├── mandate_date            DATE             NOT NULL
├── sequence_type           ENUM('FRST',     NOT NULL        -- Erst-/Folgelastschrift
│                                'RCUR',
│                                'OOFF',
│                                'FNAL')
│
├── end_to_end_id           VARCHAR(35)      NOT NULL        -- Eindeutige Transaktions-ID
├── remittance_info         VARCHAR(140)     NOT NULL        -- Verwendungszweck
│
├── status                  ENUM('pending',  NOT NULL DEFAULT 'pending'
│                                'success',
│                                'returned',
│                                'rejected')
├── return_reason           VARCHAR(255)     NULL            -- Rückgabegrund
├── return_date             DATE             NULL
│
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
├── INDEX (sepa_export_id)
├── INDEX (invoice_id)
└── INDEX (mandate_reference)
```

---

#### 📄 VORLAGEN & KORRESPONDENZ

```sql
-- =====================================================
-- TABELLE: templates (Brief- & E-Mail-Vorlagen)
-- =====================================================
templates
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── name                    VARCHAR(255)     NOT NULL        -- "Willkommensschreiben"
├── type                    ENUM('email',    NOT NULL
│                                'letter',
│                                'sepa_mandate')
├── category                VARCHAR(50)      NULL            -- 'welcome','exit','reminder','general'
│
├── subject                 VARCHAR(255)     NULL            -- E-Mail-Betreff
├── body                    LONGTEXT         NOT NULL        -- HTML-Inhalt mit Platzhaltern
│
├── is_default              BOOLEAN          DEFAULT false   -- Standardvorlage für Kategorie
├── is_active               BOOLEAN          DEFAULT true
│
├── created_by              BIGINT UNSIGNED  NULL  FK → users.id
├── updated_by              BIGINT UNSIGNED  NULL  FK → users.id
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
├── deleted_at              TIMESTAMP        NULL
│
└── INDEX (type, is_active)


-- =====================================================
-- TABELLE: correspondence_log (Versandprotokoll)
-- =====================================================
correspondence_log
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── template_id             BIGINT UNSIGNED  NULL  FK → templates.id
│
├── type                    ENUM('email',    NOT NULL
│                                'letter')
├── subject                 VARCHAR(255)     NULL
├── body_snapshot           LONGTEXT         NULL            -- Kopie des Templates zum Zeitpunkt
│
├── recipient_count         INT              DEFAULT 0
├── status                  ENUM('draft',    NOT NULL DEFAULT 'draft'
│                                'processing',
│                                'sent',
│                                'partially_sent',
│                                'failed')
│
├── sent_by                 BIGINT UNSIGNED  FK → users.id
├── sent_at                 TIMESTAMP        NULL
├── pdf_file_path           VARCHAR(500)     NULL            -- Bei Serienbriefen: Sammel-PDF
│
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── INDEX (type, status)


-- =====================================================
-- TABELLE: correspondence_recipients (Empfänger)
-- =====================================================
correspondence_recipients
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── correspondence_log_id   BIGINT UNSIGNED  FK → correspondence_log.id
├── member_id               BIGINT UNSIGNED  FK → members.id
│
│   -- Snapshot der Empfängerdaten zum Versandzeitpunkt
├── recipient_email         VARCHAR(255)     NULL
├── recipient_name          VARCHAR(255)     NULL
│
├── status                  ENUM('pending',  NOT NULL DEFAULT 'pending'
│                                'sent',
│                                'failed',
│                                'bounced')
├── sent_at                 TIMESTAMP        NULL
├── error_message           TEXT             NULL
│
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
├── INDEX (correspondence_log_id)
└── INDEX (member_id)
```

---

#### 🔍 PROTOKOLLIERUNG & DOKUMENTE

```sql
-- =====================================================
-- TABELLE: audit_logs (Änderungsprotokoll)
-- Aufbewahrung: 2 Jahre (Konfiguration audit.retention_months, Standard 24).
-- Der täglich geplante Befehl 'audit:prune' löscht ältere Einträge und
-- protokolliert die Bereinigung mit der Aktion 'pruned'.
-- =====================================================
audit_logs
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
├── user_id                 BIGINT UNSIGNED  NULL  FK → users.id  -- NULL = System bzw. nicht angemeldet (login_failed)
│
├── action                  VARCHAR(50)      NOT NULL        -- 'created','updated','deleted',
│                                                            -- 'exported','login','logout',
│                                                            -- 'login_failed','pruned'
│
│   -- Polymorphe Beziehung
├── auditable_type          VARCHAR(255)     NOT NULL        -- 'App\Models\Member'
├── auditable_id            BIGINT UNSIGNED  NULL            -- NULL bei 'login_failed' ohne bekanntes Konto
│
├── old_values              JSON             NULL            -- {"first_name": "Hans"}
├── new_values              JSON             NULL            -- {"first_name": "Johann"}
│                                                            -- login_failed: {"email": "eingegebene@adresse"}
│                                                            -- (niemals das eingegebene Passwort)
│
├── ip_address              VARCHAR(45)      NULL
├── user_agent              VARCHAR(500)     NULL
├── created_at              TIMESTAMP        NOT NULL
│
├── INDEX (auditable_type, auditable_id)
├── INDEX (user_id)
└── INDEX (created_at)


-- =====================================================
-- TABELLE: documents (Dateianhänge - polymorph)
-- =====================================================
documents
├── id                      BIGINT UNSIGNED  PK AUTO_INCREMENT
│
│   -- Polymorphe Beziehung
├── documentable_type       VARCHAR(255)     NOT NULL        -- 'App\Models\Member','...SepaExport'
├── documentable_id         BIGINT UNSIGNED  NOT NULL
│
├── file_name               VARCHAR(255)     NOT NULL        -- Originalname
├── file_path               VARCHAR(500)     NOT NULL        -- Storage-Pfad
├── file_size               INT UNSIGNED     NOT NULL        -- Bytes
├── mime_type               VARCHAR(100)     NOT NULL
├── description             VARCHAR(500)     NULL
│
├── uploaded_by             BIGINT UNSIGNED  FK → users.id
├── created_at              TIMESTAMP        NULL
├── updated_at              TIMESTAMP        NULL
│
└── INDEX (documentable_type, documentable_id)
```

---

### 3.3 Beziehungen (Zusammenfassung)

```
BEZIEHUNG                                   TYP       ÜBER
────────────────────────────────────────────────────────────────
User        → Roles                         n:m       model_has_roles (Spatie)
User        → Permissions (direkt)          n:m       model_has_permissions (Spatie)
Role        → Permissions                   n:m       role_has_permissions (Spatie)
User        → Departments (verwaltet)       n:m       user_department

Department  → FeeStructures                 1:n       fee_structures.department_id
Department  → Members                       n:m       member_department

Member      → Departments                   n:m       member_department (+ fee_structure_id)
Member      → PaymentDetails                1:n       payment_details.member_id (1 aktiv)
Member      → OneTimeFees                   1:n       one_time_fees.member_id
Member      → Invoices                      1:n       invoices.member_id

BillingRun  → Invoices                      1:n       invoices.billing_run_id
BillingRun  → SepaExports                   1:n       sepa_exports.billing_run_id

Invoice     → InvoiceItems                  1:n       invoice_items.invoice_id
InvoiceItem → Department                    n:1       invoice_items.department_id
InvoiceItem → FeeStructure                  n:1       invoice_items.fee_structure_id
InvoiceItem → OneTimeFee                    n:1       invoice_items.one_time_fee_id

SepaExport  → SepaTransactions              1:n       sepa_transactions.sepa_export_id
SepaTrans.  → Invoice                       n:1       sepa_transactions.invoice_id
SepaTrans.  → Member                        n:1       sepa_transactions.member_id

Template    → CorrespondenceLog             1:n       correspondence_log.template_id
Corr.Log    → CorrespondenceRecipients      1:n       correspondence_recipients.corr_log_id
Corr.Recip. → Member                        n:1       correspondence_recipients.member_id

AuditLog    → User                          n:1       audit_logs.user_id
AuditLog    → * (polymorph)                 morph     auditable_type + auditable_id
Document    → * (polymorph)                 morph     documentable_type + documentable_id
```

---

### 3.4 Tabellenübersicht (Gesamtstatistik)

```
┌─────┬───────────────────────────────┬──────────┬──────────────────┐
│  #  │ Tabelle                       │ Spalten  │ Kategorie        │
├─────┼───────────────────────────────┼──────────┼──────────────────┤
│  1  │ club                          │   27     │ Verein           │
│  2  │ settings                      │    7     │ System           │
│  3  │ users                         │   12     │ Auth             │
│  4  │ roles                         │    5     │ Auth (Spatie)    │
│  5  │ permissions                   │    6     │ Auth (Spatie)    │
│  6  │ role_has_permissions          │    2     │ Auth (Spatie)    │
│  7  │ model_has_roles               │    3     │ Auth (Spatie)    │
│  8  │ model_has_permissions         │    3     │ Auth (Spatie)    │
│  9  │ user_department               │    4     │ Auth             │
│ 10  │ departments                   │    8     │ Struktur         │
│ 11  │ fee_structures                │   12     │ Beiträge         │
│ 12  │ members                       │   27     │ Kern             │
│ 13  │ payment_details               │   15     │ Zahlung          │
│ 14  │ member_department             │    7     │ Zuordnung        │
│ 15  │ one_time_fees                 │   11     │ Beiträge         │
│ 16  │ billing_runs                  │   18     │ Abrechnung       │
│ 17  │ invoices                      │   13     │ Abrechnung       │
│ 18  │ invoice_items                 │   11     │ Abrechnung       │
│ 19  │ sepa_exports                  │   13     │ SEPA             │
│ 20  │ sepa_transactions             │   15     │ SEPA             │
│ 21  │ templates                     │   11     │ Korrespondenz    │
│ 22  │ correspondence_log            │   11     │ Korrespondenz    │
│ 23  │ correspondence_recipients     │    9     │ Korrespondenz    │
│ 24  │ audit_logs                    │    9     │ Protokoll        │
│ 25  │ documents                     │   10     │ Dateien          │
├─────┼───────────────────────────────┼──────────┼──────────────────┤
│     │ GESAMT                        │  258     │ 25 Tabellen      │
└─────┴───────────────────────────────┴──────────┴──────────────────┘
```

---

## 4. Stand und offene Punkte

Stand: 14.11.2026. Die Schritte aus dem ursprünglichen Plan (Projektstruktur, Migrations, Models, Seeder, Phase 1) sind erledigt. Umgesetzt sind alle Tabellen aus Abschnitt 3, Abrechnungsläufe, SEPA-Export, Korrespondenz mit Serienbrief-PDF, Systemeinstellungen, Audit-Log mit Aufbewahrungsfrist, Mitglieder-Export, Rechteverwaltung und die Oberfläche in Deutsch.

### 4.1 Abweichungen vom Konzept

Die Tabellen in Abschnitt 1 und 2 beschreiben den ursprünglichen Plan und wurden nicht angepasst. Im Code gilt:

```
KONZEPT                         UMSETZUNG
Livewire 3 + Alpine.js          Blade + Alpine.js (Livewire wird nicht verwendet)
Tiptap (WYSIWYG)                eigener contenteditable-Editor, Inhalt wird mit
                                HtmlSanitizer bereinigt
Laravel 11 (PHP 8.2+)           Laravel 12, PHP 8.4 oder neuer
PhpSpreadsheet                  openspout ^5 (PhpSpreadsheet braucht ext-gd)
Laravel Dusk                    nicht installiert, nur PHPUnit
jschaedl/iban-validation        SepaUtilities::checkIBAN() (bereits über Sephpa
                                installiert), Regel App\Rules\ValidIban
Laravel Breeze                  nur als Vorlage genutzt, nicht mehr als
                                Abhängigkeit installiert (ebenso Sail, axios)
settings.group                  Spalte heißt setting_group
Chart.js und Schrift            lokal über Vite eingebunden (keine Anfragen an
                                Drittserver)
Benutzer-Registrierung          keine Selbstregistrierung; Benutzer legt ein
                                Admin an (Recht users.create)
```

### 4.2 Offene Punkte

```
1 → Doppelte Abrechnung verhindern
    Ein Abrechnungslauf prüft nicht, ob für denselben Zeitraum und Zyklus schon
    ein Lauf ausgeführt wurde. Wer denselben Zeitraum zweimal ausführt, rechnet
    alle Mitglieder doppelt ab. (Ein zweiter SEPA-Export desselben Laufs ist
    bereits gesperrt.)

2 → Dubletten bei Mitgliedern erkennen
    Die Mitglied-Anlage warnt nicht, wenn eine Person mit gleichem Namen und
    Geburtsdatum schon existiert.

3 → Beschriftungen im Mitgliedsformular verbinden
    In den wiederholten Abteilungszeilen (Alpine x-for) sind die Beschriftungen
    nicht mit ihren Feldern verbunden. Dafür braucht jede Zeile eigene IDs.

4 → Menüs mit einem Screenreader prüfen
    Tastaturbedienung und Markierungen sind im Code vorhanden, aber nicht mit
    einem Screenreader getestet.

5 → Alte Schreibweise in vorhandenen Daten
    Demo-Mitglieder und ältere Einträge in Entwicklungsdatenbanken tragen noch
    die Schreibweise mit ae/oe/ue (z.B. "Mueller"). Ein erneutes Seeden behebt
    das; produktive Daten sind nicht betroffen, sofern sie korrekt erfasst wurden.
```
