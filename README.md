# FossMeMa

The free and open source membership management web tool for clubs.

## Voraussetzungen

- PHP 8.2+
- Composer
- Node.js 18+ & npm
- MySQL 8.0+ / MariaDB 10.6+ (oder SQLite fuer Entwicklung)

## Installation

```bash
# Abhaengigkeiten installieren
composer install
npm install

# Umgebung konfigurieren
cp .env.example .env
php artisan key:generate

# Datenbank migrieren und Seed-Daten laden
php artisan migrate --seed

# Frontend-Assets bauen
npm run build

# Entwicklungsserver starten
php artisan serve
```

## Standard-Zugangsdaten (Entwicklung)

- **E-Mail:** admin@fossmema.local
- **Passwort:** password

## Tech-Stack

- **Backend:** Laravel 11 (PHP 8.2+)
- **Frontend:** Blade + Tailwind CSS + Alpine.js
- **Auth & Rollen:** Laravel Breeze + Spatie Permission
- **Datenbank:** MySQL 8.0+ / MariaDB 10.6+

## Lizenz

MIT
