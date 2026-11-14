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

# Migrate the database and load seed data
php artisan migrate --seed

# Build frontend assets
npm run build

# Start the development server
php artisan serve
```

## Default credentials (development)

- **Email:** admin@fossmema.local
- **Password:** password

## Tech stack

- **Backend:** Laravel 12 (PHP 8.4+)
- **Frontend:** Blade + Tailwind CSS + Alpine.js
- **Auth & roles:** Laravel Breeze + Spatie Permission
- **Database:** MySQL 8.0+ / MariaDB 10.6+

## License

MIT
