# Setup Wizard (part 1) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** On an unconfigured installation the first request leads to a browser wizard (requirements, database, club, administrator, finish) that leaves a normally working application and then disappears.

**Architecture:** A marker file (`storage/app/install.json`) says "installed". While it is missing, a service provider switches sessions and cache to files and supplies a temporary key, a middleware sends every request to `/install`, and the wizard controllers do the work through small services (`LocalConfigWriter`, `DatabaseInstaller`, `AdminCreator`). The wizard writes its settings to a PHP file `storage/app/config.php`, which `bootstrap/app.php` loads into the environment before Laravel reads its configuration. The wizard state is derived from the database, not from the session. Once the marker exists `/install/*` answers 404.

**Tech Stack:** Laravel 13, PHP 8.4, Blade + Tailwind (existing components `x-button`, guest layout), PHPUnit (SQLite in tests, MariaDB in CI).

**Spec:** `docs/superpowers/specs/2026-11-28-installer-release-update-design.md` (parts 2 and 3 get their own plans).

## Global Constraints

- PHP 8.4+, extensions `dom, xmlreader, xmlwriter, simplexml, mbstring, openssl, pdo_mysql, zip, sodium, fileinfo` (the wizard names what is missing).
- Wizard database support: MySQL/MariaDB (tests may pass `sqlite` to the service).
- Password rules: `Password::defaults()` (12+ characters, upper and lower case, digit). Passwords are never stored in the session; the DB password only goes into the configuration file.
- Configuration values written to `storage/app/config.php` (a PHP file returning an array; no `.env`, see the spec): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` from the request, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `LOG_STACK=daily`, `SESSION_SECURE_COOKIE=true` only on https; `APP_KEY` is the key generated for the wizard.
- No inline JavaScript, no external requests, every view has `dark:` variants, one `h1`, `scope="col"` on table headers (`CLAUDE.md`).
- UI text German with real umlauts; code, comments, routes, class names English; PHPStan level 8 and Pint must stay clean (`composer check`).
- New services are plain classes in `app/Installer` (namespace `App\Installer`) except `Installation` in `app/Support`.
- Existing installations must never be sent into the wizard.

## Review Focus

- DB password or user containing `"`, `'`, `#`, `$`, spaces or a backslash must survive the round trip through the configuration file (Task 4); a server environment variable must win over the file (Task 1).
- Reloading or double-submitting the database step after the migrations ran must resume, not fail on "database not empty"; a database holding foreign tables must be refused (Task 4).
- Opening `/install/admin` or `/install/club` before the database step, or the wizard again after finishing, must redirect to the right step / answer 404 (Tasks 2, 5, 6).
- Installation in a subdirectory (`https://host/verein`) or an `APP_URL` with trailing slash: redirects and the written `APP_URL` stay correct (Tasks 2, 4).
- Admin e-mail already used, password confirmation mismatch, weak password: field errors, nothing created (Task 6).

---

### Task 1: Installation state and local configuration loader

**Files:**
- Create: `config/installer.php`, `app/Support/Installation.php`, `app/Support/LocalConfig.php`, `VERSION` (content: `dev`)
- Modify: `phpunit.xml` (add `<env name="INSTALLER_ENABLED" value="false"/>`), `.env.example` (line `INSTALLER_ENABLED=true`), `bootstrap/app.php` (call `LocalConfig::load()` first), `.gitignore` (`/storage/app/config.php`, `/storage/app/install.json`, `/storage/app/installer.key`)
- Test: `tests/Feature/InstallationStateTest.php`, `tests/Unit/LocalConfigTest.php`

**Interfaces:**
- Produces: `config('installer.enabled')` (bool, env `INSTALLER_ENABLED`, default true), `config('installer.marker')` (default `storage_path('app/install.json')`), `config('installer.config_path')` (default `storage_path('app/config.php')`), `config('installer.key_path')` (default `storage_path('app/installer.key')`).
- Produces: `App\Support\Installation` with `static isInstalled(): bool`, `static markInstalled(string $version = null): void` (writes `{"version", "installed_at"}`; version defaults to `codeVersion()`), `static version(): ?string` (from marker), `static codeVersion(): string` (trimmed `base_path('VERSION')`, `'dev'` if missing), `static adoptExisting(): bool`.
- `isInstalled()` returns true when the installer is disabled or the marker exists; otherwise it calls `adoptExisting()`.
- Produces: `App\Support\LocalConfig::load(string $path = null): void` (default `base_path('storage/app/config.php')`; does nothing when the file is missing; includes it, expects an array of string => scalar/null, and for each key not yet present in `$_SERVER`, `$_ENV` or `getenv()` sets `$_ENV`, `$_SERVER` and `putenv`; it must work before the framework exists, so it uses no Laravel classes) and `LocalConfig::isRepresentable(string $value): bool` (false for a value that starts and ends with the same quote character, because Laravel's `env()` strips one pair of quotes) and `LocalConfig::render(array $values): string` (`<?php` + `return` + `var_export`, one entry per line, trailing newline).
- `adoptExisting()`: only when `config('app.key')` is filled and the DB is reachable and table `users` has a user holding role `admin`; then it writes the marker and returns true. Any exception means false. No DB access when `app.key` is empty.

- [ ] **Step 1: Write the failing tests** in `InstallationStateTest` (each enables the installer with `config(['installer.enabled' => true, 'installer.marker' => <temp path>])`, base `Tests\TestCase`, `RefreshDatabase`, `CreatesBillingData`): `test_disabled_installer_counts_as_installed`, `test_missing_marker_means_not_installed` (empty `app.key`), `test_marker_means_installed_and_exposes_version`, `test_an_existing_installation_with_an_admin_is_adopted_and_marked` (key set, `userWithRole('admin')` exists → true and the marker file exists with `version` = `codeVersion()`), `test_a_database_without_admin_is_not_adopted`, `test_code_version_is_dev_without_version_file_and_trimmed_otherwise` (config path override not needed: assert against the repo `VERSION`, which is `dev`). `LocalConfigTest` (plain PHPUnit, temp file): `test_values_become_environment_variables_readable_by_env` (after `load`, `Illuminate\Support\Env::get('X')` returns the value, proving Laravel's `env()` sees it), `test_a_real_server_variable_wins_over_the_file`, `test_a_missing_file_is_ignored`, `test_render_and_load_round_trip_special_characters` (data provider `pa"ss`, `a#b`, `$HOME`, `spa ce`, `back\slash`, `'quote'`, `=`, a multibyte value), `test_booleans_and_null_are_kept_as_strings_env_understands` (`true`/`false`/`null` render to the strings Laravel's `env()` parses).
- [ ] **Step 2: Run** `php artisan test --filter=InstallationStateTest` → fails (class missing).
- [ ] **Step 3: Implement** config, `VERSION`, `Installation`, `LocalConfig` and the call in `bootstrap/app.php`; the temp marker path of tests is removed in `tearDown`. Verify by hand that `php artisan about` still boots without the file.
- [ ] **Step 4: Run** the filter again → passes; run `php artisan test` → still green (phpunit.xml disables the installer).
- [ ] **Step 5: Commit** `feat: installation state (marker file, adoption of existing installations)`.

### Task 2: Not-installed mode (provider and middleware)

**Files:**
- Create: `app/Providers/InstallerServiceProvider.php`, `app/Http/Middleware/RedirectToInstaller.php`
- Modify: `bootstrap/providers.php` (add provider), `bootstrap/app.php` (`$middleware->web(prepend: [RedirectToInstaller::class])`), `routes/web.php` (placeholder route `GET /install` named `install.index` returning the requirements step, replaced in Task 3)
- Test: `tests/Feature/InstallerBootstrapTest.php`

**Interfaces:**
- Consumes: `Installation::isInstalled()`.
- Produces: while not installed, `config('session.driver') === 'file'`, `config('cache.default') === 'file'`, and `config('app.key')` is filled from `config('installer.key_path')` (file created once with `'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')))` when it is missing and `app.key` is empty). `Installation::installerKey(): ?string` returns that key or null.
- Produces: `RedirectToInstaller` redirects (302) every request that is not `install`, `install/*`, `build/*`, `up` to `route('install.index')` while the installer is enabled and the application is not installed; when installed, requests to `install`/`install/*` get `abort(404)`.

- [ ] **Step 1: Write the failing tests**: `test_not_installed_redirects_everything_to_the_wizard` (GET `/dashboard`, `/login` → redirect to `/install`; GET `/up` → 200; GET `/install` → 200), `test_installed_answers_404_for_the_wizard`, `test_not_installed_uses_file_sessions_and_a_generated_key` (assert config values and that the key file exists and is stable across two boots), `test_redirect_keeps_a_subdirectory_base_path` (request with server var `SCRIPT_NAME=/verein/index.php` → `Location` ends with `/verein/install`).
- [ ] **Step 2: Run** the filter → fails.
- [ ] **Step 3: Implement** provider (decision in `register()` so it runs before the session manager is resolved; no DB access when `app.key` is empty, see `adoptExisting`) and middleware with `route('install.index')`.
- [ ] **Step 4: Run** filter and full suite → green.
- [ ] **Step 5: Commit** `feat: not-installed mode redirects to the setup wizard`.

### Task 3: Requirements check and wizard shell

**Files:**
- Create: `app/Installer/Requirements.php`, `app/Http/Controllers/InstallController.php`, `resources/views/install/requirements.blade.php`, `resources/views/layouts/installer.blade.php` (guest-style layout, wider `sm:max-w-2xl`, step list with the five German step names "Prüfung, Datenbank, Verein, Administrator, Fertig", current step highlighted, `<x-application-logo>`)
- Modify: `routes/web.php` (group `prefix('install')->name('install.')` with `index` → `InstallController@requirements`, `POST /` → `InstallController@acceptRequirements`)
- Test: `tests/Feature/InstallerRequirementsTest.php`

**Interfaces:**
- Produces: `Requirements::check(): array` of `['label' => string, 'ok' => bool, 'hint' => string, 'blocking' => bool]`; `Requirements::passes(): bool` (all blocking checks ok). Checks: `PHP >= 8.4` (`PHP_VERSION`), each extension above via `extension_loaded`, writable `storage/app` for the configuration file (non-blocking: the wizard has the manual configuration fallback), writable `storage` and `bootstrap/cache` (blocking), `upload_max_filesize`/`post_max_size` (non-blocking, informational, shown as value).
- Produces: `InstallController` with `requirements(): View`, `acceptRequirements(): RedirectResponse` (redirects to `install.database` when `passes()`, otherwise back).
- Produces: `InstallController::currentStep(): string` (`requirements|database|club|admin|finish`) derived from state: no usable DB config → `database`; DB has tables but no club name → `club`; club but no admin → `admin`; admin exists → `finish`. Implemented in Task 4-6 as their conditions appear; here it always returns `requirements`/`database`. Step routes use middleware `EnsureInstallStep:<step>` (created in Task 4) to redirect to the right step.

- [ ] **Step 1: Write the failing tests**: `test_the_wizard_starts_with_the_requirements` (GET `/install` shows "Prüfung", each extension label, and one `h1`), `test_a_missing_blocking_requirement_stops_the_wizard` (bind a `Requirements` fake via the container that returns one failing blocking check → page shows its hint and the continue button is absent), `test_passing_requirements_lead_to_the_database_step` (POST `/install` → redirect to `install.database`), `test_requirements_check_lists_every_required_extension` (unit-style: labels contain `pdo_mysql`, `sodium`, `zip`).
- [ ] **Step 2: Run** → fails.
- [ ] **Step 3: Implement** the classes and views with existing components; the container binding lets tests swap `Requirements`.
- [ ] **Step 4: Run** filter and `NoInlineScriptsTest`, `PageStructureTest` → green.
- [ ] **Step 5: Commit** `feat: setup wizard shell and requirements step`.

### Task 4: Database step (configuration file, connection, migrations)

**Files:**
- Create: `app/Installer/LocalConfigWriter.php`, `app/Installer/DatabaseInstaller.php`, `app/Http/Requests/Install/DatabaseRequest.php`, `app/Http/Middleware/EnsureInstallStep.php`, `resources/views/install/database.blade.php`, `resources/views/install/config-manual.blade.php`
- Modify: `app/Http/Controllers/InstallController.php` (`database()`, `storeDatabase()`, `confirmManualConfig()`), `routes/web.php` (`GET/POST install/database`, `POST install/database/manual`), `bootstrap/app.php` (alias `install.step`)
- Test: `tests/Unit/LocalConfigWriterTest.php`, `tests/Feature/InstallerDatabaseTest.php`

**Interfaces:**
- Produces: `LocalConfigWriter::__construct(string $path)`; `render(array $values): string` (delegates to `LocalConfig::render`); `write(array $values): bool` (false when the directory or file is not writable, never throws; after writing it calls `opcache_invalidate` when available and tries `chmod 0640`).
- Produces: `DatabaseInstaller::connect(array $db): void` (builds runtime connection `install` from `['driver','host','port','database','username','password']`, `driver` defaults to `mysql`, tests pass `sqlite` with a file path; throws `\RuntimeException` with a German message on failure), `state(): string` (`empty|ours|foreign`: no tables, has app `migrations` table and `users`, other tables), `install(): void` (sets `database.default` to `install`, runs `migrate --force` and seeds `RolesAndPermissionsSeeder`, `SettingsSeeder`, `TemplateSeeder`; idempotent).
- Produces: `DatabaseRequest` rules (a custom rule refuses `username` and `password` values for which `LocalConfig::isRepresentable` is false, with a German message): `host` required string, `port` required integer 1-65535, `database`, `username` required strings, `password` nullable string.
- Produces: `EnsureInstallStep` with parameter = required step name; redirects to `InstallController::currentStep()`'s route when the current step is earlier or later than allowed (a finished wizard is already 404 via Task 2).
- `storeDatabase()` flow: validate → `connect` (error shown on the form) → refuse `foreign` ("Die Datenbank enthält fremde Tabellen") → write the configuration file with `DB_*`, production values from Global Constraints, `APP_URL = $request->getSchemeAndHttpHost().$request->getBasePath()` without trailing slash, `APP_KEY = Installation::installerKey()` → `DatabaseInstaller::install()` → redirect to `install.club`. `ours` with zero users resumes (runs `install()` again). If `LocalConfigWriter::write` returns false, show `config-manual` with the finished file content in a read-only textarea and the target path `storage/app/config.php`, and `confirmManualConfig()` continues when the file now exists and its `DB_*` values connect (it includes the file itself, not the environment, because the environment of this request was built before the file existed).

- [ ] **Step 1: Write the failing tests.** `LocalConfigWriterTest`: `test_values_with_special_characters_survive_a_round_trip` (data provider with `pa"ss`, `a#b`, `$HOME`, `spa ce`, `back\slash`, `'quote'`, `=`; write, then `include` the file and compare), `test_it_reports_an_unwritable_path` (path in a non-existent directory → false), `test_the_written_file_prints_nothing_when_requested_directly` (run `php` on it via `ob_start(); include`, output buffer empty). `InstallerDatabaseTest` (installer enabled, `installer.config_path` and the SQLite database in temp files, requirements bound as passing): `test_a_valid_database_is_installed` (POST sqlite params → redirect to `install.club`, the config file contains `APP_ENV` => `production` and `APP_URL` => `http://localhost`, tables `users` and roles `admin`, `vorstand`, `abteilungsleiter`, `readonly` exist), `test_wrong_credentials_show_an_error_and_write_nothing`, `test_a_database_with_foreign_tables_is_refused`, `test_submitting_again_after_the_migrations_resumes` (second POST → redirect to club, no duplicate roles), `test_an_unwritable_config_shows_the_manual_page` (config path in a missing directory → response contains the rendered `'APP_KEY'` entry), `test_https_requests_set_secure_cookies_and_a_subdirectory_is_kept` (server vars HTTPS and `SCRIPT_NAME=/verein/index.php` → the config file has `APP_URL` => `https://localhost/verein` and `SESSION_SECURE_COOKIE` => `true`), `test_the_club_step_is_not_reachable_before_the_database_step`.
- [ ] **Step 2: Run** → fails.
- [ ] **Step 3: Implement** the classes; `connect` uses `config(['database.connections.install' => [...]])` plus `DB::purge('install')` and a `PDO` probe via `DB::connection('install')->getPdo()`; `state()` uses the schema builder of that connection; MySQL options as in `config/database.php` (utf8mb4).
- [ ] **Step 4: Run** the two test files and the full suite (the full suite also proves the default connection of other tests is untouched, so `install()` must restore `database.default` after use when running in tests) → green.
- [ ] **Step 5: Commit** `feat: setup wizard database step`.

### Task 5: Club step

**Files:**
- Create: `app/Http/Requests/ClubRequest.php`, `app/Http/Requests/Install/ClubStepRequest.php`, `resources/views/install/club.blade.php`
- Modify: `app/Http/Controllers/ClubController.php` (use `ClubRequest`, behavior unchanged), `app/Http/Controllers/InstallController.php` (`club()`, `storeClub()`), `routes/web.php` (`GET/POST install/club`)
- Test: `tests/Feature/InstallerClubTest.php`; existing `ClubControllerTest`/club tests must stay green

**Interfaces:**
- Produces: `ClubRequest::rules(): array` (the 24 rules now inline in `ClubController::update`, moved verbatim) and `ClubRequest::validated()` with the IBAN whitespace stripped (`prepareForValidation` or `validated()` override); `ClubStepRequest extends ClubRequest` with `rules()` = `Arr::only(parent::rules(), ['name','short_name','street','house_number','zip_code','city','country','creditor_id','iban','bic','account_holder'])`.
- `storeClub()` saves `Club::instance()->update($validated)` and redirects to `install.admin`; the step is skippable only in the sense that only `name` is required.

- [ ] **Step 1: Write the failing tests** (installer enabled, database installed via the Task 4 helper that the test file builds): `test_the_club_name_is_required`, `test_optional_fields_can_stay_empty`, `test_the_club_is_saved_with_a_cleaned_iban` (iban with spaces → stored without), `test_an_invalid_iban_is_refused`, `test_the_admin_step_is_not_reachable_before_the_club_step`.
- [ ] **Step 2: Run** → fails.
- [ ] **Step 3: Refactor** `ClubController` onto `ClubRequest` first (run the existing club tests), then add the step.
- [ ] **Step 4: Run** the club tests, the new tests and the full suite → green.
- [ ] **Step 5: Commit** `feat: setup wizard club step (club rules extracted into ClubRequest)`.

### Task 6: Administrator step and finish

**Files:**
- Create: `app/Installer/AdminCreator.php`, `app/Installer/SelfCheck.php`, `app/Http/Requests/Install/AdminRequest.php`, `resources/views/install/admin.blade.php`, `resources/views/install/finish.blade.php`
- Modify: `app/Console/Commands/CreateAdmin.php` (use `AdminCreator`), `app/Http/Controllers/InstallController.php` (`admin()`, `storeAdmin()`, `finish()`), `routes/web.php`
- Test: `tests/Feature/InstallerAdminTest.php`, `tests/Feature/InstallerFinishTest.php`; the existing `app:create-admin` tests stay green

**Interfaces:**
- Produces: `AdminCreator::rules(): array` (`name` required max 255, `email` required email unique users, `password` required confirmed `Password::defaults()`), `AdminCreator::create(string $name, string $email, string $password): User` (seeds `RolesAndPermissionsSeeder` if role `admin` is missing, creates the active user with `email_verified_at`, assigns `admin`).
- Produces: `SelfCheck::run(Request $request): array` of `['label','ok','hint']`: configuration not readable from the web (HTTP GET to `<APP_URL>/storage/app/config.php` and `<APP_URL>/.env` with a 3 s timeout through `Illuminate\Support\Facades\Http`; ok unless a response body contains `DB_PASSWORD` or `APP_KEY`; a failing request counts as ok), https in use, `storage` writable, `APP_DEBUG` false. Results are warnings, never blockers.
- `storeAdmin()`: validate with `AdminRequest` (rules from `AdminCreator::rules()`), create the admin, `Installation::markInstalled()`, delete `config('installer.key_path')`, redirect to `install.finish`; since the marker now exists `/install/finish` would 404, so `storeAdmin()` flashes the check results and the cron line to the session and redirects to a route `install.done` that is exempt from the 404 rule **once** (`session('install.finished')` present); `finish` view shows the self-check results, the cron line `* * * * * php <base_path('artisan')> schedule:run >> /dev/null 2>&1` and a link to `route('login')`.

- [ ] **Step 1: Write the failing tests.** `InstallerAdminTest`: `test_the_admin_is_created_with_the_admin_role_and_the_installation_is_marked` (valid POST → user has role `admin`, marker file exists, the installer key file is gone, redirect to the done page), `test_a_weak_password_is_refused`, `test_a_mismatched_confirmation_is_refused`, `test_an_email_that_exists_is_refused` (nothing created, no marker), `test_the_password_is_not_kept_in_the_session` (session dump contains no password string). `InstallerFinishTest`: `test_the_done_page_shows_checks_and_the_cron_line_once` (second GET → 404), `test_after_the_wizard_everything_is_404_and_login_works` (GET `/install` → 404; POST login with the new admin → authenticated), `test_the_exposure_check_warns_when_the_config_is_served_as_text` (`Http::fake` returning a body with `DB_PASSWORD` for the config URL → check not ok with its hint; a body that is empty → ok), `test_create_admin_command_still_works` (existing tests cover; add one asserting it uses the same rules: weak password fails).
- [ ] **Step 2: Run** → fails.
- [ ] **Step 3: Implement**; `CreateAdmin` keeps its interactive prompts and delegates validation and creation.
- [ ] **Step 4: Run** new tests and the full suite → green.
- [ ] **Step 5: Commit** `feat: setup wizard administrator step and finish page`.

### Task 7: Audit log cleanup without cron

**Files:**
- Create: `app/Support/DailyAuditPrune.php`
- Modify: `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (call after a successful login)
- Test: `tests/Feature/DailyAuditPruneTest.php`

**Interfaces:**
- Produces: `DailyAuditPrune::run(): void` — `Cache::add('audit-prune-last-run', now()->toIso8601String(), now()->addDay())`; only when it returns true it calls `Artisan::call('audit:prune')`; exceptions are reported (`report($e)`) and never reach the user.

- [ ] **Step 1: Write the failing tests**: `test_the_first_login_of_the_day_prunes_old_entries` (an audit entry older than the retention exists → gone after login), `test_a_second_login_the_same_day_does_not_prune_again` (spy on the command by counting a freshly created old entry that must survive), `test_a_failing_prune_does_not_break_the_login` (cache add succeeds, `Artisan` throws via a bound fake → login still redirects).
- [ ] **Step 2: Run** → fails.
- [ ] **Step 3: Implement** and call it from the login controller after `AuditLog::record(AuditAction::Login, ...)`.
- [ ] **Step 4: Run** filter and full suite → green.
- [ ] **Step 5: Commit** `feat: prune the audit log at most once a day on login (no cron needed)`.

### Task 8: Documentation and verification

**Files:**
- Modify: `README.md` (section "Installation from a release": upload, open the address, wizard steps, cron line, requirements, never keep copies of `storage/app/config.php`; the developer setup with `.env` stays), `CLAUDE.md` (architecture bullet: marker file, `storage/app/config.php` loaded by `LocalConfig` before Laravel with server variables winning, `INSTALLER_ENABLED`, the wizard classes, `AdminCreator` shared with `app:create-admin`, tests must run with the installer disabled and enable it explicitly), `.env.production.example` (comment pointing to the wizard and the config file)
- Test: manual run below

- [ ] **Step 1: Write** the README and `CLAUDE.md` changes.
- [ ] **Step 2: Run** `composer check` → Pint, PHPStan level 8, all tests, audit green; run the full suite on MariaDB (docker `mariadb:11`, as in earlier PRs).
- [ ] **Step 3: End-to-end run in a browser** (Playwright, scratchpad script): copy the working tree without `.env`, `storage/app/config.php` and `storage/app/install.json` into a temp directory, `INSTALLER_ENABLED=true`, serve with `php -S`, a fresh MariaDB database; walk through all five steps, then verify: login works, `/install` is 404, a second boot keeps working, wrong DB password shows the error, a special-character DB password works, a direct request to `storage/app/config.php` through the PHP server prints nothing. Record the result in the PR description.
- [ ] **Step 4: Commit** `docs: installation from a release (setup wizard)`; push the branch and open the PR (never merge).

## Deviations found while building

- **Finish page**: it is the response of the administrator `POST` (no `install.done` route and no session flash). After the marker exists the application switches from file to database sessions, so a flash could not be carried over.
- **Values with surrounding quotes**: Laravel's `env()` strips one pair of quotes, so a database user or password that starts and ends with the same quote character cannot be read back; `LocalConfig::isRepresentable()` and a rule in `DatabaseRequest` refuse them.
- **Seeding on resume**: `RolesAndPermissionsSeeder` and `TemplateSeeder` are not idempotent, so `DatabaseInstaller::install()` runs them only when roles or templates are missing.
- **Setup is not written to the audit log explicitly**: the observers log the created club and administrator.
- **Tests on MariaDB**: the test database always holds the tables of earlier tests, so wizard tests that need "no tables" use an in-memory SQLite default connection.
