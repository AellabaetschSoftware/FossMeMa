# Release package (part 2) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (native, no subagents, as the user asked). Steps use checkbox syntax.

**Goal:** A tagged release produces a signed ZIP that contains only what runs the application, can be unpacked on shared hosting and starts the setup wizard.

**Architecture:** The build logic lives in `app/Release` (PHP, unit-testable) and is driven by artisan commands; the GitHub workflow only installs dependencies, runs `release:build` and attaches the result. Verification (`Manifest::verify`, `Signer::verify`) lives in the same classes so part 3 (in-app update) reuses it unchanged.

**Tech Stack:** PHP 8.4 (`ZipArchive`, libsodium Ed25519), GitHub Actions, Apache `.htaccess`.

**Spec:** `docs/superpowers/specs/2026-11-28-installer-release-update-design.md` (section "Release (part 2)")

## Global Constraints

- Allow-list: a new top-level file never ends up in a release by accident.
- Package content: `app`, `bootstrap` (no caches), `config`, `database` (migrations and seeders only), `lang`, `public` (with built assets), `resources/views`, `routes`, `storage` (empty skeleton), `vendor` (no dev), `artisan`, `composer.json`, `composer.lock`, `LICENSE`, `VERSION`, `manifest.json`, `manifest.sig`, root `.htaccess`, `INSTALL.md`.
- `manifest.json`: version, minimum PHP version, SHA-256 of every other file; `manifest.sig` = Ed25519 detached signature over the exact bytes of `manifest.json`; accepted public keys are a list in `config/release.php`; private key only as GitHub secret `RELEASE_SIGNING_KEY` (base64).
- Root `.htaccess` rewrites everything to `public/` and denies `.bak`, `~`, `.orig`, `.old`, `.swp`.
- Code, comments, commits in English; UI texts German (none here except INSTALL.md, which is English like the README).

## Review Focus

- Signature of a manifest that was changed by one byte must fail (Task 2).
- A file added to or removed from the unpacked package after signing must fail verification (Task 2).
- A path with `..` or an absolute path in the manifest must never be read outside the package root (Task 2).
- Dev-only directories (`tests`, `node_modules`, `.git`, `.env`, `docs`) never appear in the package (Task 3).
- A missing or malformed signing key must stop the build instead of producing an unsigned zip (Task 3).

---

### Task 1: Signing keys

**Files:** Create `config/release.php`, `app/Release/Signer.php`, `app/Console/Commands/ReleaseKeys.php`; Test `tests/Unit/SignerTest.php`.

**Interfaces:** Produces `Signer::generateKeyPair(): array{public: string, secret: string}` (base64 strings), `Signer::sign(string $data, string $secretKey): string` (base64 signature, throws `InvalidArgumentException` on a malformed key), `Signer::verify(string $data, string $signature, array $publicKeys): bool` (true if any key matches; false for malformed input, never throws). Config `release.public_keys` = list of base64 public keys (empty until the maintainer adds theirs).

- [ ] Write `SignerTest`: sign/verify round trip true; changed data false; wrong key false; second key in the list matches; garbage signature and garbage key give false; `sign` with a short key throws.
- [ ] Implement with `sodium_crypto_sign_detached` / `sodium_crypto_sign_verify_detached`.
- [ ] `php artisan release:keys` prints the two base64 values with a note: secret into GitHub secret `RELEASE_SIGNING_KEY`, public into `config/release.php`.
- [ ] Commit.

### Task 2: Manifest

**Files:** Create `app/Release/Manifest.php`, `app/Console/Commands/ReleaseVerify.php`; Test `tests/Unit/ManifestTest.php`.

**Interfaces:** Consumes `Signer`. Produces `Manifest::build(string $root, string $version, string $minPhp): string` (JSON; lists every file under `$root` except `manifest.json`, `manifest.sig`; keys sorted; paths with `/`); `Manifest::verify(string $root, array $publicKeys): list<string>` returns a list of problems (empty = valid): missing/invalid signature, unreadable manifest, hash mismatch, file missing, **file present but not listed**, unsafe path in the manifest (`..`, absolute, backslash, NUL). `php artisan release:verify {dir}` prints problems or "OK", exit code 1 on problems.

- [ ] Tests (temp dir): valid package passes; flipped byte in a file, deleted file, extra file, altered manifest (signature breaks), wrong key, manifest with `../x` path each report a problem; the `../x` file outside the root is never opened.
- [ ] Implement with `RecursiveDirectoryIterator`, `hash_file('sha256')`; signature checked first, nothing else is read when it fails.
- [ ] Commit.

### Task 3: Package builder and command

**Files:** Create `app/Release/PackageBuilder.php`, `app/Console/Commands/ReleaseBuild.php`; Test `tests/Feature/ReleasePackageTest.php`.

**Interfaces:** Consumes `Signer`, `Manifest`. Produces `PackageBuilder::__construct(string $source)`, `assemble(string $target, string $version): void` copies the allow-list (see constants), writes `VERSION`; `PackageBuilder::ALLOW` documents the list; `php artisan release:build {version} {--output=build}`: reads `RELEASE_SIGNING_KEY`, fails without it, assembles into `<output>/fossmema-<version>/`, writes manifest + signature, verifies the result with the configured public keys when any are configured, zips to `<output>/fossmema-<version>.zip` (top-level folder inside the zip is not used; files sit at the zip root) and writes `<zip>.sha256`.

- [ ] Tests on a small fake source tree (temp dir): allow-listed entries are copied, `tests`, `node_modules`, `.git`, `.env`, `docs`, `database/factories`, `database.sqlite`, `public/hot`, `bootstrap/cache/*.php`, `storage/logs/*.log` are not; a top-level file not on the list is not; `storage` skeleton keeps `.gitignore` files; assembled tree verifies against a test key.
- [ ] Test command: without `RELEASE_SIGNING_KEY` exit code 1 and no zip.
- [ ] Implement; the zip is created with `ZipArchive`, deflate.
- [ ] Commit.

### Task 4: Hosting files and workflow

**Files:** Create `release/.htaccess`, `release/INSTALL.md`, `.github/workflows/release.yml`; Modify `PackageBuilder` (copies both from `release/`), `CLAUDE.md`, `README.md`.

- [ ] Root `.htaccess`: `RewriteEngine On`, `FilesMatch` deny for the backup endings and dotfiles, rewrite all requests to `public/` (existing files in `public/` served directly, everything else to `public/index.php`), `Options -Indexes`, keep Authorization header passthrough.
- [ ] `INSTALL.md`: requirements, upload, call the URL, the wizard, cron line, "no copies of `storage/app/config.php`", subdirectory note, manual update note (placeholder pointing to part 3).
- [ ] `release.yml`: on tag `v*.*.*`, `permissions: contents: write`, checks out, PHP 8.4 with `zip, sodium, dom, xmlreader, xmlwriter, simplexml, mbstring, fileinfo, pdo_mysql`, `composer install --no-dev --optimize-autoloader --no-interaction`, Node + `npm ci && npm run build`, `php artisan release:build "${GITHUB_REF_NAME#v}"` with the secret, `gh release create` with zip + sha256 and generated notes.
- [ ] CLAUDE.md: CI section amended (release workflow is the only exception: tag push, `contents: write`, signing secret); architecture bullet for `app/Release`; README: releasing section (generate keys, set secret, add public key, tag).
- [ ] Commit.

### Task 5: Smoke test and measurement (manual, not committed code)

- [ ] Build a package locally with a throwaway key pair, `release:verify` it (also: tamper test).
- [ ] Unpack into a `php:8.4-apache` container (extensions `pdo_mysql zip` ; sodium is built in), `mod_rewrite` on, MariaDB container; with curl: first request redirects to `/install`; `/.env`, `/composer.json`, `/vendor/autoload.php`, `/storage/app/config.php`, `/x.php.bak` are not served; run the wizard to the end; `/` shows the login afterwards.
- [ ] Measure the zip size and report it; remove containers and temp files.
- [ ] Final: `composer check`, push, PR.

## Deviations found while building

- **`release:build` refuses to run without a public key** in `config/release.php` (not only without the secret key): a package no installation could verify is useless.
- **Subdirectory installs** needed two fixes found in the Apache smoke test: the root `.htaccess` strips a trailing slash itself (the rule in `public/.htaccess` runs after the rewrite and redirected to `/public/...`), and `public/index.php` corrects `SCRIPT_NAME` (the framework otherwise lost the sub-directory and redirected to `/install`).
- **Smoke test result** (Docker `php:8.4-apache` + MariaDB 11, package unpacked from the real zip): root install and install in `/club/` both ran the wizard to the end; `/.env`, `/composer.json`, `/vendor/autoload.php`, `/storage/app/config.php`, `/app/...`, `manifest.json`, `VERSION` answer 404 and `*.bak` 403; assets load; `/install` is 404 afterwards. Package: 13.7 MB zip, 64 MB unpacked, 7,775 files.
