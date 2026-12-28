# FossMeMa

[![CI](https://github.com/AellabaetschSoftware/FossMeMa/actions/workflows/ci.yml/badge.svg)](https://github.com/AellabaetschSoftware/FossMeMa/actions/workflows/ci.yml)

The free and open source membership management web tool for clubs.

## Installation from a release (web hosting)

For clubs on simple web hosting without a terminal. The release package (`fossmema-<version>.zip` on the GitHub release page, signed, about 14 MB) contains only what is needed to run the application; `INSTALL.md` inside it repeats these steps. Design: `docs/superpowers/specs/2026-11-28-installer-release-update-design.md`.

1. Create a **MySQL/MariaDB database** at your hosting provider and note server, name, user and password. It may hold other applications too: all tables of FossMeMa start with `fmm_`.
2. Unpack the zip into the web space (FTP, directly into the folder the domain points to; hidden files such as `.htaccess` included) and open the address in a browser. Apache with `mod_rewrite` is expected; other servers need their document root set to `public/`.
3. The **setup wizard** checks the server (PHP 8.4+ and extensions, write permissions), asks for the database, the club data and the **administrator account** (name, e-mail, password with 12+ characters), creates the tables (prefix `fmm_`), roles and templates, and then switches itself off: `/install` answers 404 from then on.
4. On the last page it shows a self-check and the **cron line** (`* * * * * php /path/artisan schedule:run`). Without a cron job the audit log is cleaned once a day when someone logs in.

The wizard stores its settings in `storage/app/config.php` (a PHP file, so it is not readable as text even if the web server is misconfigured; there is no `.env`). Back it up together with the database: the key in it encrypts IBANs and the SMTP password. Never keep copies of it (`config.php.bak`, `config.php~`) in the web space. If the wizard cannot write the file it shows the content for a manual upload. Real server environment variables win over the file, and an existing `.env` keeps working (development, own setups).

### Updating

Administrators update under *Verwaltung → System-Update*: upload the new release ZIP, check the version shown, confirm (after a database backup). The signature of the package and the hash of every file are verified before anything changes; a failed migration puts the previous code back. Updating by FTP (unpack over the old files, keep `storage/` and `.htaccess`) works too: the next administrator login shows *Update abschließen*. Installations from a git checkout cannot be updated this way.

### Publishing a release (maintainers)

1. Once: `php artisan release:keys`, store the secret key as GitHub secret `RELEASE_SIGNING_KEY` (keep a copy somewhere safe: without it no installation can be updated), put the public key into `config/release.php`.
2. Tag and push: `git tag v1.0.0 && git push origin v1.0.0`. The `Release` workflow builds the package from an allow-list, signs it and attaches zip and SHA-256 sum to a GitHub release.
3. Locally: `composer install --no-dev`, `npm run build`, `RELEASE_SIGNING_KEY=... php artisan release:build 1.0.0` builds the same package into `build/`; `php artisan release:verify build/fossmema-1.0.0` checks it.

## Requirements (development)

- PHP 8.4+
- Composer
- Node.js 22.12+ & npm
- MySQL 8.0+ / MariaDB 10.6+ (or SQLite for development)

## Installation (development)

```bash
# Install dependencies
composer install
npm install

# Configure the environment
cp .env.example .env    # INSTALLER_ENABLED=false: development skips the setup wizard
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

`composer check` runs what the CI runs: code style (Pint), static analysis (PHPStan/Larastan), the test suite and `composer audit`. The GitHub workflows (`.github/workflows`) run on every push to `main` and on every pull request: code style, static analysis, tests on PHP 8.4 and 8.5 (SQLite) and the same tests against MariaDB, the database production runs on. A separate workflow audits the PHP and JavaScript dependencies on changes to the lock files and every Monday. Dependabot proposes updates weekly; nothing is merged automatically.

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

- **Backend:** Laravel 13 (PHP 8.4+)
- **Frontend:** Blade + Tailwind CSS + Alpine.js
- **Auth & roles:** Laravel auth (Breeze-derived) + Spatie Permission
- **Database:** MySQL 8.0+ / MariaDB 10.6+

## License

FossMeMa is released under the [MIT License](LICENSE), Copyright (c) 2026 AellabaetschSoftware.

Third-party packages keep their own licenses (the running application lists them with their full texts on the public page `/lizenzen`); all of them are free/open-source licenses (mostly MIT and BSD). The PDF and SEPA libraries (dompdf with its font and SVG libraries, Sephpa) are LGPL and used unmodified as libraries; the IBM Plex Sans font is under the SIL Open Font License.
