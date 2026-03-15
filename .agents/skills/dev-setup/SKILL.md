# FossMeMa Development & Testing

## Tech Stack
- Laravel 11 + Blade + Tailwind CSS + Alpine.js
- Spatie Permission v7.2 for role-based access control
- SQLite for development database
- PHP 8.3

## Local Setup
```bash
cd /home/ubuntu/repos/FossMeMa
composer install
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000
```

## Test Credentials
- Admin: `admin@fossmema.local` / `password` (role: admin, has all permissions)
- To test permissions: create a user via `/users/create` with role `readonly` (has no permissions)

## Roles & Permissions
- 4 roles: admin, vorstand, abteilungsleiter, readonly
- Admin has all permissions via Spatie's role system
- Readonly role has NO permissions - used to verify 403 enforcement
- Permission middleware is applied at route level in `routes/web.php` (NOT in controller constructors - Laravel 11 removed `$this->middleware()`)

## Running Tests & Lint
```bash
php artisan test           # PHPUnit tests
./vendor/bin/pint --test   # Check lint (Laravel Pint)
./vendor/bin/pint          # Auto-fix lint issues
```

## Key Patterns
- **Route ordering matters**: Static routes like `/members/create` MUST be registered before wildcard routes like `/members/{member}`, especially when they are in different middleware groups. Otherwise the wildcard catches the static segment.
- **IBAN/BIC encryption**: PaymentDetail model encrypts IBAN/BIC via Laravel's Crypt facade (mutators). Masked IBAN via `masked_iban` accessor.
- **Member number generation**: Uses `Setting` model with prefix, digits, and next number. Called on GET `/members/create`.
- **Soft Deletes**: Used on members, departments, payment_details.
- **Department deletion protection**: DepartmentController checks `activeMembers()->count()` before allowing delete.

## Database Seeders
Run order (defined in DatabaseSeeder): RolesAndPermissionsSeeder → AdminUserSeeder → SettingsSeeder → DepartmentSeeder → FeeStructureSeeder → MemberSeeder

## Navigation
- Dashboard: `/dashboard`
- Benutzer (Users): `/users` (requires `users.view`)
- Rollen (Roles): `/roles` (requires `users.view`)
- Mitglieder (Members): `/members` (requires `members.view`)
- Abteilungen (Departments): `/departments` (requires `departments.view`)
- Vereinsdaten (Club data): `/club` (requires `club.edit`)
