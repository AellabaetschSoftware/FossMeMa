# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

FossMeMa: free/open-source membership management for clubs (German-language UI, code and docs). Laravel 13 (PHP 8.4+), Blade + Tailwind + Alpine.js, Breeze-derived auth (Breeze itself is no longer a dependency), Spatie Permission for roles. `docs/status.md` records what the review changed and what is open. `concept.md` holds the original concept/ER diagram and FOSS license vetting for dependencies (new dependencies must be FOSS-licensed).

## Commands

```bash
composer setup                     # install, .env, key, migrate, npm install + build
php artisan migrate:fresh --seed   # reset DB with demo data (local/testing only: admin@fossmema.local / password)
php artisan app:create-admin       # first admin in production (seeders create no user there)
composer dev                       # serve + queue listener + pail logs + vite
npm run build                      # production assets (npm run dev for vite)
php artisan test                   # PHPUnit (in-memory SQLite, see phpunit.xml)
php artisan test --filter=Name     # single test
./vendor/bin/pint --test           # lint check; ./vendor/bin/pint to fix
composer analyse                   # PHPStan/Larastan, level 8 (phpstan.neon)
composer check                     # pint --test + analyse + tests + composer audit (what the CI runs)
```

`.agents/skills/*/SKILL.md` contain manual testing notes (dev setup, app testing, SEPA billing testing).

Feature tests build their data with the `Tests\Concerns\CreatesBillingData` trait (club with valid SEPA data, members, fee structures, billing runs, payment details with valid test IBANs). Seed roles and settings with `seedBaseData()` when a test needs permissions.

## Architecture

- **Permissions are enforced at the route level** in `routes/web.php` via `permission:xxx` middleware groups (Laravel 11 has no `$this->middleware()` in controllers). Roles: admin, vorstand, abteilungsleiter, readonly (readonly has no permissions). Seeded by `RolesAndPermissionsSeeder`.
- **No self-registration**: users are created only through `/users/create` (permission `users.create`, admin by default). Do not re-add Breeze's register routes.
- **Navigation** lives in `App\Support\Navigation` (groups, links, required permissions, active routes). The sidebar (`layouts/navigation.blade.php`, fixed on `lg`+, slide-in drawer below, groups as headed sections) renders that data, so a new menu entry is added in one place only. A group with one visible link becomes a plain link.
- **UI building blocks**: use `<x-button variant="primary|secondary|danger|danger-soft|success" size="md|sm">` (renders a link when `href` is set) and `<x-badge color="...">` instead of hand-written class strings. Tailwind only generates classes that appear literally in the source, so never build classes from variables (`bg-{{ $c }}-100`); `BadgeComponentTest` guards this. Every page needs a light and a dark variant (`dark:`), one `h1` (the header slot's heading also becomes the tab title) and `scope="col"` on table headers.
- **No third-party requests**: fonts (`@fontsource/ibm-plex-sans`) and Chart.js are bundled by Vite; do not load scripts, fonts or styles from external hosts. `PageStructureTest` guards this.
- **Route order matters**: static routes (e.g. `/members/create`) must be registered before wildcard routes (`/members/{member}`), especially across different middleware groups.
- **Controllers stay thin**: input rules live in FormRequests (`app/Http/Requests`, e.g. `StoreMemberRequest` / `UpdateMemberRequest` on the shared `MemberRequest`), saving across several tables in a service that runs in one transaction (`MemberService`: member, payment details, department assignments). New forms follow this pattern instead of `$request->validate()` in the controller.
- **Business logic lives in `app/Services`**: `MemberService`, `CorrespondenceService` (entry point for letters/mails; the work is in `app/Services/Correspondence`: `PlaceholderResolver` replaces `{{...}}` lazily and in one pass, `MemberFeeSummary`, `LetterPdfGenerator`, `CorrespondenceMailer`), `BillingService` (preview/execute billing runs inside a DB transaction, eligible members, fee calculation, pending one-time fees), `SepaXmlService` (SEPA export), `CorrespondenceService`, `HtmlSanitizer` (for template/correspondence HTML).
- **Billing flow**: `BillingRun` → `Invoice`/`InvoiceItem` → `SepaExport`/`SepaTransaction`; fees come from `FeeStructure` and `OneTimeFee`.
- **Audit logging**: `AuditObserver` is registered for audited models in `AppServiceProvider::boot()`. New audited models must be added there. It excludes sensitive/noisy fields (password, iban, bic, timestamps). Changes that are not model events are logged explicitly with `AuditLog::record()` (role permissions in `RoleController`, role assignment in `UserController`, logins, exports); store readable snapshots (e.g. permission labels), not ids. The list and `audit-logs.show` render `AuditLog::changes`, `summary` and `client_description`.
- **Payment data**: `PaymentDetail` encrypts IBAN/BIC via mutators (Crypt); use the `masked_iban` accessor for display. `app/Rules/ValidIban.php` validates input.
- **Member numbers** are generated from the `Setting` model (prefix, digits, next number) on GET `/members/create`.
- **Public UUIDs**: every model has a random `uuid` column next to its integer primary key and uses the `App\Models\Concerns\HasPublicUuid` trait, which also makes it the route key. The integer `id` is for relations only and is never put into a URL or query string (filters use `?department=<uuid>`). **Rule: every new model gets a UUID from the start.** Its create migration has `$table->uuid('uuid')->unique();` and the model uses `HasPublicUuid`; never rely on the integer id outside the database. Do not edit the existing UUID migration for this (it has already run on installed systems). `PublicUuidTest` fails for any model in `app/Models` without the trait or column, and for any route-bound model whose route key is not the uuid. Roles and permissions use `App\Models\Role` / `App\Models\Permission` (configured in `config/permission.php`), not Spatie's classes. Audit entries store `auditable_uuid` as a snapshot, so they still name an object after it was deleted, and are shown with it. Migrations must not rely on models of a later schema state: the UUID migration is dated right after the table creation for that reason. Unguessable ids are defense in depth only; access is still enforced by permissions.
- **Soft deletes** on members, departments, payment_details. `DepartmentController` blocks deletion while active members exist.
- **Tailwind 4** is configured in CSS (`resources/css/app.css`: `@source`, `@theme`, `@plugin`), there is no `tailwind.config.js` or PostCSS; it runs through the `@tailwindcss/vite` plugin. Dark mode is class-based via `@custom-variant dark`.
- **Design tokens** live in `resources/css/app.css` (`@theme`): the `brand` palette (petrol) is the accent for buttons, links, focus and active navigation, and `gray` is a slightly cool neutral. Use `brand-*`, never `indigo-*`. Content uses the full width (no `max-w-7xl` wrapper); forms keep a `max-w-*` aligned left. Corners are sharp: all `--radius-*` tokens are 0 (only `rounded-full` stays round, e.g. avatars). Cards are `border border-gray-200 dark:border-gray-700` (no shadows), table headers are sentence case, not uppercase.
- **Tables are responsive**: every `<table>` gets the class `table-stack` (`ResponsiveTablesTest` guards this). When a table does not fit its container, `resources/js/responsive-tables.js` turns its rows into cards (labels come from the `th` text; a column headed "Aktionen" stays unlabeled and holds the links), styled in `app.css`. Keep headings in `thead th` and put the action links in a column headed "Aktionen".
- **Security rules** (from the security review): placeholder values in letters are HTML-escaped (`replacePlaceholders(..., html: false)` only for plain text such as the subject), user HTML goes through `HtmlSanitizer` before it is stored or previewed, and `{!! !!}` is only used for sanitized content. Status changes of billing runs go through `BillingRun::transitionTo()` (re-read under a row lock); executing a run and exporting SEPA re-check under a lock too. The SEPA file needs `billing.export`. Encrypted settings are never cached in clear text (`Setting::get` caches the stored value). Seeders never create a user outside `local`/`testing`; the first admin is created with `app:create-admin`. Run `composer audit` before releases.
- **Roles and accounts**: nobody can grant or manage more than they have themselves (`App\Support\RoleHierarchy`): a role can only be assigned, and an account only edited or deleted, if the actor holds all of its permissions, so only administrators handle administrators. Role permissions can only be granted if the actor holds them; the `admin` role is locked (always all permissions). The last active administrator cannot be deactivated, demoted or deleted (also not via the profile). Passwords need 12+ characters with upper/lower case and a digit (`Password::defaults()` in `AppServiceProvider`); accounts whose password an administrator chose have `must_change_password` (enforced by `EnsurePasswordIsChanged`); changing the own e-mail address needs the current password; password reset answers identically for every address. Nested routes use `->scopeBindings()`. Controllers show no exception messages to users (`report($e)` and a generic text); the Breeze e-mail verification and password confirmation were removed.
- **UI follows the permissions**: a link, button or form is only shown (`@can`) if the viewer may use it; a 403 behind a visible link is a bug. Users with view-only rights get a read-only variant (settings: disabled `<fieldset>` plus a notice; roles: `roles.show`). When a page links to another area (e.g. club data, templates), check the permission of the target, not only of the current page. `ReadOnlyViewsTest` covers this.
- **Hardening**: `SecurityHeaders` sets a strict Content-Security-Policy and further headers on every page. No inline JavaScript: views must not contain `onclick=`-style handlers, `<style>` elements or `<script>` without `nonce="{{ Vite::cspNonce() }}"` (`NoInlineScriptsTest`); use `data-confirm` / `data-history-back` (`resources/js/ui-actions.js`). Questions to the user go through the shared dialog (`<x-confirm-dialog>` in the layout): put `data-confirm` (text), `data-confirm-title`, `data-confirm-button` and, for destructive or irreversible actions, `data-confirm-variant="danger"` on the form or button; never `window.confirm`/`alert`/`prompt` (`NoNativeDialogsTest`), the shared editor `resources/js/rich-editor.js` and `app.css`. Alpine needs `'unsafe-eval'`, which is why attribute injection must stay impossible: user HTML goes through `HtmlSanitizer` (allow list on `symfony/html-sanitizer`, `style` reduced by `StyleAttributeSanitizer`). dompdf may only read `storage/app/pdf-assets`. `php artisan app:security-check` verifies the production settings; the checklist is in the README.
- **Enums instead of strings**: member status, billing cycle and payment method are backed enums in `app/Enums` (`MemberStatus`, `BillingCycle`, `PaymentMethod`) and cast on the models. The labels (and the status badge color) live in the enum; selects loop over `Enum::cases()`, validation uses `Rule::enum()`. Compare with the cases (`$payment->payment_method === PaymentMethod::SepaDebit`), never with strings: an enum is never `===` a string and Blade's `@switch`/`@case('x')` then silently shows nothing (`EnumViewsTest` renders the pages for that reason). The same holds for the money side: `BillingRunStatus` (with `steps()` and `isFinished()`), `InvoiceStatus`, `InvoiceItemType`, `OneTimeFeeStatus`, `SepaExportStatus` (with `canChangeTo()` for the allowed transitions), `SepaTransactionStatus` and `SepaSequenceType` (`StatusViewsTest` renders those pages). The same for correspondence and templates: `CorrespondenceType`, `CorrespondenceStatus` (`forResults()` derives the status after a send run), `RecipientStatus`, `TemplateType`, `TemplateCategory` (`CorrespondenceViewsTest`). Audit entries use `AuditAction`; what the views show for an entry (summary, changes, labels) comes from `$log->present()` (`App\Support\AuditLogPresenter`), not from the model. Every status/type column with a fixed set of values is an enum; a new one gets the same treatment (cast, label, `Rule::enum()`, a test that renders the page).
- **Dark mode** is per-user (`DarkModeController` toggle); every Blade view needs `dark:` variants for backgrounds and text.
- Seeder order (DatabaseSeeder): RolesAndPermissions → AdminUser → Settings → Department → FeeStructure → Member.

## Dependency decisions

Outcome of the dependency review (PRs #27, #28). Keep the dependency footprint small: before adding a package, check whether an installed one already covers it.

- **Kept on purpose**: `spatie/laravel-permission` (roles/permissions are editable at runtime in the UI; a hand-rolled version would need tables, caching and gate wiring), `barryvdh/laravel-dompdf` (pure PHP, no external binary; only used for the letter PDF), `abcaeffchen/sephpa` (pain.008 XML is too risky to hand-roll), `openspout/openspout` (streaming XLSX; CSV alone would not need it), Alpine.js, Chart.js (only the dashboard entry loads it; replacing it with SVG/CSS would lose presentation quality).
- **HTML sanitizing** uses `symfony/html-sanitizer` (MIT, maintained, allow list) instead of a hand-written filter: a security-critical component is worth a dependency.
- **IBAN validation** uses `SepaUtilities::checkIBAN()` from the SEPA library, not a separate package.
- **Removed**: axios (use `fetch`), Sail, Breeze (auth code is published and customized; do not re-add it), PostCSS/autoprefixer.
- **Frontend tooling**: Tailwind 4 through `@tailwindcss/vite`; the `allowScripts` entry in `package.json` lets npm 11 run esbuild's install script.
- **PHP extensions**: the app and tests need `dom`, `xmlreader`, `xmlwriter`, `simplexml` and `pdo_sqlite` (openspout, sephpa, PHPUnit, SQLite). A PHP without them fails with `Class "DOMDocument" not found` or `could not find driver`.

## CI

GitHub Actions (`.github/workflows`): `ci.yml` (Pint, PHPStan, tests on PHP 8.4 and 8.5 with SQLite, and on MariaDB 11; write tests so they pass on both: no SQLite-only statements, data within the column lengths) on every push to `main` and every pull request, `audit.yml` (composer/npm audit, also weekly), `dependabot.yml` for update PRs. Run `composer check` before pushing; a red check must be fixed before the PR is merged. Never pin the workflow to secrets or give it write permissions.

## Static analysis

`composer analyse` runs PHPStan with Larastan at level 8 over `app`, `database` and `routes` (`phpstan.neon`) and is part of `composer check` and the CI. It finds what tests miss, above all an enum compared with a string (`$payment->payment_method === 'cash'` is always false). To keep it accurate:
- Relations need generics: `@return HasMany<Invoice, $this>` (many-to-many with the pivot: `BelongsToMany<Department, $this, MemberDepartment, 'pivot'>`); without them the related model is unknown and property access is reported.
- Enum casts are read from the `casts()` method (`parseModelCastsMethod: true`), so keep `casts()` a plain array literal.
- Fix findings; there is no baseline (it was removed once the last status fields became enums). Do not add one for new findings.
- Array and generic types are complete (level 6): document `array<string, mixed>`, `Builder<Model>` for scopes and so on; levels 7 and 8 check union types and null: cast ids from requests (`(int) $validated['member_id']`), and get the signed-in user in controllers with `$this->actor($request)` (401 instead of null) rather than `$request->user()` / `auth()->user()`.

## Git Workflow

- Develop every feature in its own feature branch (never directly on `main`/`master`).
- The workflow ends at **push and create PR** at the latest. Do not go further.
- Never merge PRs automatically (no `gh pr merge`, no auto-merge); only the user merges.

## Language

- All documentation and code comments must be written in English, even when the user communicates in German.
- This applies to everything code-related: class names, tables, columns, constants, variables, methods, routes, commit messages, etc. The only exception is i18n (user-facing translations/UI strings).
- UI text is German and uses real umlauts and ß (ä, ö, ü, ß), never ae/oe/ue/ss. Identifiers, routes, DB columns and template placeholder keys (e.g. `{{verein.strasse}}`) stay ASCII. `tests/Unit/GermanSpellingTest.php` guards this. The app locale is `de`; validation, auth and pagination texts live in `lang/de/*.php`, Breeze texts in `lang/de.json`.
