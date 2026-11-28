# In-app update (part 3) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (native, no subagents, as the user asked). Steps use checkbox syntax.

**Goal:** An administrator uploads a release ZIP under "System-Update"; it is verified (signature, hashes), unpacked, swapped in and the database is migrated, WordPress style. A manual FTP update is finished by the same mechanism.

**Architecture:** Logic in `app/Update` (plain classes, testable with temp directories): `PackageExtractor` (safe unzip), `UpdateService` (prepare/verify, apply, finish), `Swapper` (rename swap with rollback), `PermissionSync`. One thin `SystemUpdateController`. A middleware detects "code version differs from installed version" and sends administrators to the finish page.

**Tech Stack:** `ZipArchive`, `App\Release\Manifest`/`Signer` from part 2, Laravel maintenance mode, `rename()`.

**Spec:** `docs/superpowers/specs/2026-11-28-installer-release-update-design.md` (section "Update (part 3)")

## Global Constraints

- Nothing in the application is changed before the signature of `manifest.json` and every SHA-256 are verified; no file outside the manifest is accepted; the new version must be greater than the installed one; the PHP version must satisfy `min_php`.
- Zip entries with absolute paths, `..`, backslashes, NUL, symlinks, or an unexpected top-level name are refused; extraction counts the bytes actually written (limit 400 MB, 20,000 entries).
- The swap covers directories `app bootstrap config database lang public resources routes vendor` and files `artisan composer.json composer.lock LICENSE VERSION manifest.json manifest.sig`; `storage` (config, marker, logs, uploads) and every unknown file in the root stay untouched.
- Only administrators (`system.update`, finish page: role `admin`). New permissions are added idempotently; edited roles are never reset.
- Updates are refused in a development checkout (no `manifest.json` in the root or `VERSION` not a version number).
- Code and comments in English, UI German with real umlauts.

## Review Focus

- A package that is valid but older or equal to the installed version is refused (Task 4).
- An upload that is not a zip, is empty, or exceeds the upload limit leaves everything untouched and says why (Task 4, 6).
- A failure halfway through the swap leaves the old code in place (Task 3).
- A failed migration returns to the previous code and leaves maintenance mode (Task 5).
- After a manual FTP update non-admins see a maintenance notice and admins land on the finish page; login still works (Task 5).

---

### Task 1: Permission, audit actions, idempotent permission sync

**Files:** Modify `database/seeders/RolesAndPermissionsSeeder.php`, `app/Enums/AuditAction.php`, `app/Support/AuditLogPresenter.php`; Create `app/Update/PermissionSync.php`; Test `tests/Feature/PermissionSyncTest.php`.

**Interfaces:** Produces permission `system.update` ("System aktualisieren", group "System"); `AuditAction::SystemUpdated` ("Aktualisiert", green) and `SystemUpdateFailed` ("Update fehlgeschlagen", red) with presenter summaries "hat die Anwendung von X auf Y aktualisiert" / "Update auf Y abgelehnt: reason" (values in `new_values` keys `from`, `to`, `reason`); `PermissionSync::run(): void` creates every missing permission from `RolesAndPermissionsSeeder::permissionDefinitions()` and gives all permissions to `admin`; touches nothing else.

- [ ] Tests: sync on a seeded database with a deleted permission recreates it, gives it to admin, leaves an edited board role unchanged, runs twice without error; presenter renders both actions (existing loop test in `AuditLogPresentationTest` covers all cases).
- [ ] Implement; commit.

### Task 2: Safe extraction

**Files:** Create `app/Update/PackageExtractor.php`, `app/Update/UpdateException.php`; Test `tests/Unit/PackageExtractorTest.php`.

**Interfaces:** Produces `PackageExtractor::extract(string $zipPath, string $target): void` throws `UpdateException` (message in German) for: not a zip, entry with `..`/absolute/backslash/NUL/drive letter, symlink entry, top-level name outside `Swapper::ALLOWED_TOP`, more than 20,000 entries, more than 400 MB written.

- [ ] Tests build zips with `ZipArchive` for each refusal (zip-slip `../evil.php`, `/etc/x`, symlink via `setExternalAttributesName`, top-level `shell.php`, oversize via a lowered limit constant parameter) and one valid zip that extracts with exact contents; nothing is written outside `$target` for the refused ones.
- [ ] Implement with `getStream` copy and a byte counter; commit.

### Task 3: Swapper

**Files:** Create `app/Update/Swapper.php`; Test `tests/Unit/SwapperTest.php`.

**Interfaces:** Produces `Swapper::DIRECTORIES`, `FILES`, `ALLOWED_TOP` (those plus `storage`, `.htaccess`, `INSTALL.md`), `Swapper::apply(string $root, string $staging, string $previous): void` moves each existing part to `$previous/<part>` and the staged part into `$root`; on any failure it moves everything already swapped back and throws `UpdateException`; `Swapper::rollback(string $root, string $previous): void` puts the previous parts back (used by the finisher); `previous` is emptied before apply.

- [ ] Tests (temp dirs): all parts replaced and old ones in `previous`; `storage`, `.htaccess`, an unknown root file untouched; second apply replaces `previous`; injected failure (a part missing in staging) leaves the root exactly as before; `rollback` restores.
- [ ] Implement with `rename()` only; commit.

### Task 4: UpdateService — prepare and verify

**Files:** Create `app/Update/UpdateService.php`, `app/Update/Candidate.php`, `app/Update/UpdateRequirements.php`; Modify `config/release.php` (`update_root`, `update_dir`); Test `tests/Feature/UpdatePrepareTest.php`.

**Interfaces:** `UpdateService::prepare(string $zipPath): Candidate` (`id`, `from`, `to`, `files`): extracts into `<update_dir>/<id>/staging`, then `Manifest::verify` with `release.public_keys`, then version/PHP checks; on any failure deletes the staging directory, writes `SystemUpdateFailed` and throws `UpdateException`. `UpdateService::candidate(string $id): ?Candidate`, `discard(string $id)`, `isReleaseInstall(): bool`. `UpdateRequirements::check(): list<array{label, ok, hint}>` (zip, sodium, root writable, upload limit vs. 20 MB, release install).

- [ ] Tests with a helper that builds a signed package zip from a temp tree with a test key (config `release.public_keys`): valid zip gives candidate; tampered file, extra file, wrong signature, older version, same version, `min_php` 99.0, development checkout each throw and leave no staging directory and write one failed audit entry.
- [ ] Implement; commit.

### Task 5: Apply, finish, pending detection

**Files:** Modify `UpdateService` (`apply(string $id, string $secret)`, `finish()`, `pending(): bool`), `app/Support/Installation.php` (`setVersion`); Create `app/Http/Middleware/EnsureUpdateFinished.php`, `app/Update/ExitHandler.php` (interface) with `PhpExitHandler`; Modify `bootstrap/app.php`; Test `tests/Feature/UpdateApplyTest.php`, `tests/Feature/UpdateFinishTest.php`.

**Interfaces:** `apply` re-verifies, writes `<update_dir>/state.json` (`from`, `to`, `previous`), runs `artisan down --secret`, swaps, then hands the bypass URL to `ExitHandler::redirectAndExit(string $url)` (after the swap no framework class is loaded; tests bind a recording fake). `finish(): void` runs migrations, `PermissionSync`, cache clear, opcache reset, `Installation::setVersion`, `up`, audit `SystemUpdated`, removes `state.json`; on a migration failure: audit `SystemUpdateFailed`, `Swapper::rollback` when `state.json` matches the code version, `up`, write `<update_dir>/result.json`, throw `UpdateException`. `pending()`: installed, code version a version number and different from the marker. Middleware: pending + admin → redirect to `update.finish`; pending + others → 503 notice; `login`, `logout` and the finish routes pass.

- [ ] Tests: apply with fake swapper-less temp root swaps and calls the exit handler with the secret URL; finish success updates marker, audit entry, state removed; finish with a failing migration (a migration file that throws, added to a temp migrations path) rolls back and keeps the marker; middleware: admin redirected, other user 503, guest login page works, not pending passes.
- [ ] Implement; commit.

### Task 6: Pages

**Files:** Create `app/Http/Controllers/SystemUpdateController.php`, `app/Http/Requests/UpdateUploadRequest.php`, views `system-update/{index,preview,finish}.blade.php`; Modify `routes/web.php`, `app/Support/Navigation.php`; Test `tests/Feature/SystemUpdatePagesTest.php`.

**Interfaces:** Routes `system-update.index` (GET `/system/update`), `.upload` (POST), `.preview` (GET `/system/update/{id}`, `id` = 32 hex), `.apply` (POST), `.discard` (DELETE); `update.finish` (GET) and `update.finish.run` (POST) at `/system/update/finish` under `role:admin`. Navigation entry "System-Update" (`system.update`) in "Verwaltung". Preview shows from, to, number of files, a required checkbox "Ich habe eine Datenbanksicherung erstellt" and a danger confirm dialog on the apply button.

- [ ] Tests: access (admin yes, board 403, guest redirect), index shows requirements, upload of a valid signed zip redirects to the preview, a tampered one shows the German error and no staging directory remains, apply without the backup checkbox is refused, finish page for admin only; `AccessControlTest`/`PageStructureTest`/`NavigationTest` stay green.
- [ ] Implement; commit.

### Task 7: Docs and real-world check

- [ ] README "Updating" section, `INSTALL.md` update paragraph (manual update, `.htaccess` is never replaced, keep `storage/`), CLAUDE.md architecture bullet, `docs/status.md` line.
- [ ] Manual check in Docker (Apache + MariaDB): package A (this branch as 0.0.2 with a throwaway key) installed through the wizard, package B (0.0.3 with an extra migration) uploaded in the browser/curl, finish page, migration ran, audit entry; tampered zip refused; manual FTP-style update shows the finish page.
- [ ] `composer check`, push, PR.

## Deviations found while building

- **`.htaccess` is not swapped** (the spec listed it): hosts put their PHP version handler there, replacing it could break the site. Release notes say when it changes.
- **Rollback ends with a raw redirect** and a `result.json` shown once on the update page (no framework class may be loaded from files that were just swapped back).
- **`EnsureUpdateFinished` is appended to the web group**, not prepended: it needs the signed-in user, i.e. runs after the session middleware (found by the Docker run, the feature tests with `actingAs` did not show it; a test with a real login now pins it). `login`/`logout` are exempt by path because the POST routes are unnamed (also found by a test).
- **Guests** reach the login page during a pending update (route `auth` runs first); everybody except administrators gets the 503 notice after signing in.
- **Real-world check** (Docker `php:8.4-apache` + MariaDB 11, packages built with a throwaway key): requirements panel flags a 2 MB upload limit; tampered zip refused with the changed file named and nothing left behind; same version refused; update 0.1.0 → 0.2.0 through the browser flow (preview, backup checkbox, maintenance secret, finish page, new migration ran, `system.update` permission synced, audit entry); manual FTP-style 0.2.0 → 0.3.0 led the admin to the finish page; 0.4.0 with a failing migration was rolled back to 0.3.0 and the update page said so.
- **Windows (found on XAMPP after release):** renaming `public/` failed with "Zugriff verweigert" because the running `index.php` is open. A first guess (working directory) was wrong; `Swapper` now swaps the entries of `public/` one by one and replaces `index.php` last, only if it changed. The upload update then worked from v0.0.7 to v0.0.8. The code that performs an update is always the installed version's, so a fix of the swap reaches an installation only through a manual update first.
