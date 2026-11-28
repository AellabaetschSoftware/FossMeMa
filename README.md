# FossMeMa

[![CI](https://github.com/AellabaetschSoftware/FossMeMa/actions/workflows/ci.yml/badge.svg)](https://github.com/AellabaetschSoftware/FossMeMa/actions/workflows/ci.yml)

The free and open source membership management web tool for clubs.

## Requirements

- PHP 8.4+
- Composer
- Node.js 22.12+ & npm
- MySQL 8.0+ / MariaDB 10.6+ (or SQLite for development)

## Installation

```bash
# Install dependencies
composer install
npm install

# Configure the environment
cp .env.example .env
php artisan key:generate

# Migrate the database and load seed data (roles, settings, templates; in the
# local environment also demo data and a development admin, see below)
php artisan migrate --seed

# Build frontend assets
npm run build

# Start the development server
php artisan serve
```

## Quality checks

`composer check` runs what the CI runs: code style (Pint), the test suite and `composer audit`. The GitHub workflows (`.github/workflows`) run on every push to `main` and on every pull request: code style, tests on PHP 8.4 and 8.5 (SQLite) and the same tests against MariaDB, the database production runs on. A separate workflow audits the PHP and JavaScript dependencies on changes to the lock files and every Monday. Dependabot proposes updates weekly; nothing is merged automatically.

## Scheduled tasks

The application runs a daily cleanup of the audit log (`audit:prune`, 03:30). It deletes entries older than the retention period, which is 2 years by default and can be changed with `AUDIT_RETENTION_MONTHS` in `.env`. The audit log contains IP and email addresses, so it must not be kept indefinitely.

Scheduled tasks only run if the Laravel scheduler is triggered every minute, e.g. with this cron entry on the server:

```bash
* * * * * cd /path/to/FossMeMa && php artisan schedule:run >> /dev/null 2>&1
```

Run `php artisan audit:prune --dry-run` to see how many entries would be deleted.

## First administrator

In production (`APP_ENV=production`) the seeders create **no user**, so there is never an account with a known password. Create the first administrator interactively (the password is asked for and never stored in the shell history):

```bash
php artisan migrate --seed --force
php artisan app:create-admin
```

## Production checklist

Start from `.env.production.example`, then:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --seed --force
php artisan app:create-admin
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan app:security-check
```

`app:security-check` verifies debug mode, `APP_KEY`, https, secure session cookies, mail and the absence of the development admin; run it after every deployment. Further points that the application cannot check itself:

- **Serve only over HTTPS** and redirect http to https. The application sends HSTS for https requests; behind a reverse proxy configure the trusted proxies so it recognizes https.
- **Back up `APP_KEY` together with the database.** It encrypts IBANs, BICs and the SMTP password; without it these values cannot be restored.
- **Point the web server at `public/`** only, and keep `.env`, `storage/` and `database/` unreachable from the web.
- **Updates:** run `composer audit` and `npm audit` regularly and update promptly when advisories appear.
- The application sets security headers and a strict Content-Security-Policy itself; do not weaken them in the web server.

## Development credentials

Only in the `local` and `testing` environments `php artisan migrate --seed` also loads demo data and this admin. **Never use these credentials outside development.**

- **Email:** admin@fossmema.local
- **Password:** password

## Tech stack

- **Backend:** Laravel 12 (PHP 8.4+)
- **Frontend:** Blade + Tailwind CSS + Alpine.js
- **Auth & roles:** Laravel auth (Breeze-derived) + Spatie Permission
- **Database:** MySQL 8.0+ / MariaDB 10.6+

## License

FossMeMa is released under the [MIT License](LICENSE), Copyright (c) 2026 AellabaetschSoftware.

Third-party packages keep their own licenses; all of them are free/open-source licenses (mostly MIT and BSD). The PDF and SEPA libraries (dompdf with its font and SVG libraries, Sephpa) are LGPL and used unmodified as libraries; the IBM Plex Sans font is under the SIL Open Font License.
