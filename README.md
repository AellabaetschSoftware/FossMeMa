# FossMeMa

The free and open source membership management web tool for clubs.

## Requirements

- PHP 8.4+
- Composer
- Node.js 18+ & npm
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

MIT
