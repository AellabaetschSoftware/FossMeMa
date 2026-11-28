# Installer, release package and in-app update

Status: design, awaiting approval. Date: 2026-11-28.

## Intent

Clubs with simple shared hosting (FTP, no SSH, no Composer or Node, often no control over the document root) should be able to install FossMeMa the way they install WordPress: download a release zip, unpack it into the web space, open the address in a browser, and answer a setup wizard (database, club data, administrator with its password). Later versions are installed by uploading the next release zip in the admin area; the application unpacks it, migrates the database and carries on.

Why: today the installation needs a terminal (`composer install`, `.env`, `artisan`, `npm run build`). The target group cannot do that, and without an easy installation the project stays a developer tool.

## Goals

1. **Release package**: one zip per version, containing only what production needs (code, `vendor` without dev packages, built assets, migrations, seeders). No tests, `node_modules`, sources of the frontend build, CI files, docs for developers.
2. **Setup wizard** (part 1): first request on an unconfigured installation leads to the wizard; at the end the installation is complete and the wizard is gone.
3. **In-app update** (part 3): an administrator uploads a release zip; the application verifies it, replaces its files, migrates the database and leaves maintenance mode.
4. **Fallback update**: copying the files by FTP and opening the application finishes the update (migrations) the same way.
5. The web server never serves anything outside `public/` (shared hosting without a configurable document root).

## Non-goals

- Downloading updates from GitHub by the application (the admin uploads the zip; no outgoing requests).
- SQLite in the wizard (MySQL/MariaDB only; development and tests keep SQLite).
- Nginx or other server configuration (Apache with `.htaccess` is assumed; the wizard checks the result and warns).
- Rolling the database back, plugin or theme mechanisms, multiple clubs per installation.
- Installing PHP extensions or changing the PHP version of the host.

## Anti-goals (a failure even if it works)

- Any path by which a file that was not signed by the project is executed after an update.
- The wizard or the update page reachable by the wrong person (after setup the wizard answers 404; the update needs a dedicated permission).
- Secrets (database password, `APP_KEY`) readable from the web: not as a text file and not through a leftover key file.
- An update that leaves the application half replaced.
- Existing installations (development, anyone already running it) being sent into the wizard.

## Constraints

- PHP 8.4+ (symfony/html-sanitizer 8, PHPUnit 13), extensions `dom, xmlreader, xmlwriter, simplexml, mbstring, openssl, pdo_mysql, zip, sodium, fileinfo`. The wizard checks all of it first and names what is missing.
- No queue worker needed (no queued jobs exist). Only `audit:prune` needs the scheduler.
- Roles and their permissions are editable in the UI, so an update must not reset them.
- The release must contain no config/route cache (the configuration is written at runtime).
- Hosts limit uploads (`upload_max_filesize`, `post_max_size`) and run time (often 30 s). The size of the zip is not measured yet.

## Approaches considered

| Approach | Trade-off | Decision |
| --- | --- | --- |
| Wizard inside the application, guarded by an "installed" marker | Reuses UI, validation, tests; the application must boot without database and `.env` | **chosen** |
| Standalone `install.php` outside the framework | Works on a broken environment; needs a second UI and DB code, and a leftover script is an attack surface | rejected |
| Terminal only | Not usable for the target group | rejected |
| Update: unsigned zip from any admin | Simple; a stolen admin session becomes server takeover | rejected |
| Update: **signed** zip, verified before anything is replaced | One-time key setup; safe against stolen sessions and swapped files | **chosen** |

## Design

### Installation state and bootstrap

- **Installed** means the file `storage/app/install.json` exists (`{"version": "1.0.0", "installed_at": ...}`); the wizard writes it as its last step and the update finisher keeps `version` current. `App\Support\Installation` answers `isInstalled()`, `version()`, `codeVersion()` (from `VERSION` in the release root).
- **Existing installations** are not sent to the wizard: if the marker is missing but `.env` has an `APP_KEY` and the `users` table contains an administrator, the marker is written on first request. Tests mark the installation as installed in the base `TestCase` (marker path is configurable).
- **Not installed**: a service provider switches `session.driver` and `cache.default` to `file` at runtime and, if `APP_KEY` is empty, uses a key generated once into `storage/app/installer.key` (so cookie encryption works before the configuration exists). The key file is deleted when the wizard finishes. Middleware `RedirectToInstaller` sends everything except `/install/*` and assets to `/install`. When installed, `/install/*` answers 404.
- **Local configuration file instead of `.env`**: the wizard writes `storage/app/config.php`, a PHP file that returns an array of environment values. A PHP file is safe when requested over the web (it runs and prints nothing), a `.env` is served as plain text whenever the web server ignores `.htaccess`, which is common on shared hosting. `bootstrap/app.php` loads it first (`App\Support\LocalConfig::load()`) and sets the values as environment variables, so every `env()` call in `config/*.php` and `artisan` keep working unchanged. Real server environment variables win over the file, and an existing `.env` keeps working (development, own setups). The file is written in the database step with `var_export` (no quoting problems), using the same key as `APP_KEY` so the session stays valid, with production values (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` from the request, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `LOG_STACK=daily`, `SESSION_SECURE_COOKIE` when on https). If the directory is not writable the wizard shows the finished file content to upload by hand and continues once the file exists. Backup copies of it (`.bak`, `~`, `.orig`) would be served as text, so the root `.htaccess` blocks those endings and the documentation warns against copies.

### Wizard (`/install`)

```
1 Prüfung        PHP version, extensions, writable paths, upload limits   (blocks on errors)
2 Datenbank      host, port, name, user, password; connection test; refuses a database that
                 already has tables; writes .env; runs migrations and seeds the base data
                 (roles, permissions, settings, templates)
3 Verein         name (required), short name, address, creditor id, IBAN, BIC; the rest can be
                 filled in later under "Vereinsdaten"
4 Administrator  name, e-mail, password with confirmation (Password::defaults(): 12+ characters,
                 upper/lower case, digit); this is the master account
5 Fertig         writes the marker, logs the setup in the audit log, shows the cron line
                 (* * * * * php /path/artisan schedule:run), runs the self-checks below,
                 links to the login
```

- Admin creation is extracted from `app:create-admin` into a service both use.
- Self-checks on the last page: a request to the configuration file's URL (from the server to its own URL) must not return its content (no `DB_PASSWORD` in the response); https in use; `storage` writable; debug off. Failures are warnings with an explanation, not blockers (a self-request can fail on some hosts).
- Without cron the audit log is still pruned: on login, at most once a day (cache-throttled).
- Entered passwords are never stored in the session; the database password only goes into the configuration file.

### Release (part 2)

- Workflow `.github/workflows/release.yml`, triggered by a tag `v*.*.*`: `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, assemble the package from an **allow-list** (a new top-level file never ends up in the release by accident), write `VERSION` and `manifest.json`, sign, zip, attach the zip and a SHA-256 sum to a GitHub release.
- Package content: `app`, `bootstrap` (without caches), `config`, `database` (migrations and seeders only), `lang`, `public` (with built assets), `resources/views`, `routes`, `storage` (empty skeleton), `vendor`, `artisan`, `composer.json`/`composer.lock`, `LICENSE`, `VERSION`, `manifest.json`, `manifest.sig`, a root `.htaccess`, a short `INSTALL.md`.
- Root `.htaccess` rewrites every request to `public/`; because nothing outside `public/` can be addressed, the configuration, `vendor` and `storage` stay unreachable, and it denies backup endings (`.bak`, `~`, `.orig`, `.old`, `.swp`). It must be kept when the package is copied over (it is part of the package).
- `manifest.json` lists version, minimum PHP version and the SHA-256 of every file. `manifest.sig` is an Ed25519 signature (libsodium) over its exact bytes. The accepted public keys live in the application (a list, so keys can be rotated); the private key is a GitHub secret.
- A test checks that the allow-list excludes development directories; a smoke test builds the package and runs the wizard against it (Docker with Apache and MariaDB).
- Release engineering rule: migrations must be additive and keep the previous version of the code working for one release (the update cannot roll the database back).

### Update (part 3)

Route `/system/update`, permission `system.update` (granted to the locked `admin` role only; new permissions are created and given to `admin` by an idempotent step so edited roles are not reset).

1. **Requirements panel** (before upload): `zip` and `sodium` extensions, application root writable (renaming its top-level directories), upload limits. If something fails, the page says so and points to the manual update.
2. **Upload** to `storage/app/update/<id>/` and extract to a staging directory inside the application root (same file system, so renames are instant). Extraction rejects absolute paths, `..`, symlinks, unexpected top-level entries and implausible sizes (zip bombs).
3. **Verify** before anything changes: signature of `manifest.json`, SHA-256 of every file, no file that the manifest does not list, version newer than the installed one, minimum PHP version and extensions satisfied. Any failure aborts, deletes the staging directory and writes an audit entry.
4. **Preview** (from version, to version, number of files) and a confirmation in the confirm dialog, plus a checkbox "Ich habe eine Datenbanksicherung erstellt".
5. **Apply**: Laravel maintenance mode with a bypass secret; swap the top-level directories (`app`, `bootstrap`, `config`, `database`, `lang`, `public`, `resources`, `routes`, `vendor`) and the loose files (`artisan`, `composer.*`, `VERSION`, `manifest.*`, `.htaccess`) by `rename()`, keeping the old ones in `storage/app/update/previous/`. The configuration file, `storage` and the marker stay untouched (they live in `storage`). If a rename fails the already swapped parts are renamed back. Opcache is reset. The request then ends and redirects, so no further class is loaded from a mixture of old and new files.
6. **Finish** (a fresh request on the new code): run migrations, sync permissions, clear caches, write the new version into the marker, leave maintenance mode, write an audit entry (new `AuditAction::SystemUpdated`, with from/to version). If a migration fails, the old directories are swapped back, maintenance mode ends and the error is shown; the database stays as far as it got (see the additive-migration rule).
7. **Manual update**: if the code version (`VERSION`) differs from the version in the marker, every request shows administrators a page "Update abschließen" (steps 6 only) and everyone else the maintenance notice. This is also the mechanism behind step 6.

The latest backup of the replaced files is kept; older ones are deleted by the next update.

## Parts and order

1. **Setup wizard**: installation state, bootstrap without database, wizard, admin service, cron fallback, README. Tests with a faked "not installed" state.
2. **Release package**: allow-list build, manifest and signing, release workflow, root `.htaccess`, `INSTALL.md`, smoke test; `CLAUDE.md` updated.
3. **In-app update**: the update page, verification, apply and finish, manual-update detection, permission, audit entry. Tests for verification (tampered file, extra file, wrong signature, zip-slip, downgrade) and for the swap in a temporary directory.

Each part is its own pull request, in this order.

## Calls made by me (please check)

- No setup token in the wizard (same as WordPress); the window is short and the wizard disappears afterwards. A token file could be added if you want it.
- The `release.yml` workflow needs `contents: write` and the signing secret, which contradicts the rule in `CLAUDE.md` for workflows. I would limit the exception to this one workflow (tag pushes only) and amend the rule.
- The previous version is kept for manual restore only; there is no "roll back" button.
- Database backup is the admin's responsibility (a checkbox); a PHP dump is not built.
- Existing installations are detected and marked as installed automatically.

## Needs your action

- Generate the signing key pair once (`sodium_crypto_sign_keypair`; a helper command will be part of part 2), keep the private key safe, store it as the GitHub secret `RELEASE_SIGNING_KEY`. If it is lost, installed applications can only be moved to a new key by a manual update.
- Measure the real size of the zip in part 2; if it is larger than typical upload limits (often 32 to 64 MB), the update page needs a chunked upload or the manual path becomes the main one.

## Left to the builder

Class and file names, the exact wording and layout of the wizard pages (German UI, existing components), the field list of the club step (reuse the club form request), how the self-check request is made, and the exact allow-list.

## Changes after this design

Decisions made while building and testing the three parts; where they differ from the text above, they win.

- **`.htaccess` is never replaced by the in-app update** (hosts keep their PHP handler there); release notes say when it changes. The root `.htaccess` strips trailing slashes itself, and `public/index.php` corrects `SCRIPT_NAME`, so installations in a sub-directory work.
- **`public/` is swapped entry by entry**, not renamed as a whole: on Windows the running `index.php` blocks renaming its directory (found on XAMPP; a first fix that changed the working directory did not help). `index.php` is replaced last and left alone when identical.
- **Windows executables are left out of the package** (`.exe`, `.bat`, ...): the one in `symfony/console` made Windows Defender block the download.
- **The pending-update middleware runs after the session** and exempts `/login` and `/logout` by path.
- **`release:build` refuses to run without a public key** in `config/release.php`, not only without the secret key.
- **New installations use the table prefix `fmm_`** (`installer.table_prefix`, `DB_PREFIX` in `storage/app/config.php`), so the database may hold other applications. Existing installations and development setups keep unprefixed tables; nothing is renamed.
- **Verified**: Docker (Apache, MariaDB) for wizard, release package, update, rollback and manual update; Windows/XAMPP for the upload update from v0.0.7 to v0.0.8.
