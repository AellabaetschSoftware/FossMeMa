# Third-party licenses page Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A public page `/lizenzen` listing every shipped open-source component with its license text, generated during `release:build` into the signed package.

**Architecture:** `App\Release\LicenseInventory` collects Composer packages (from `vendor/composer/installed.json`) and a fixed list of bundled npm packages, `release:build` writes the result to `THIRD-PARTY.json` in the package root (covered by the signed manifest, accepted by the in-app update), and `LicenseController` renders that file in a new public layout. Without the file (development) it falls back to the live Composer part.

**Tech Stack:** Laravel 13, PHP 8.4, Blade/Tailwind, PHPUnit, Composer `installed.json`, npm.

**Spec:** `docs/superpowers/specs/2026-12-21-third-party-licenses-design.md`

> **Amended after the final review:** the generated file lives at `resources/third-party.json` (not `THIRD-PARTY.json` in the package root, and `Swapper::FILES` stays unchanged), because installations up to v0.0.8 refuse unknown top-level names in an update. npm runtime dependencies are followed, Alpine uses a checked-in license text. The spec has the details.

## Global Constraints

- German UI text with real umlauts (`GermanSpellingTest`); code, comments, commit messages and docs in English.
- No new dependency; no request to a third-party host; no inline script/style (CSP, `NoInlineScriptsTest`).
- Every page: light and dark variant (`dark:`), exactly one `h1`, tables get class `table-stack` and `scope="col"` on `th`.
- Never build Tailwind classes from variables.
- Controllers stay thin; no exception messages shown to users.
- `composer check` (pint, phpstan level 8 without baseline, tests, audit) must pass; PHPStan needs complete array types (`array<string, mixed>`, `list<...>`).
- Work on branch `feature/third-party-licenses`; end at push and PR, never merge. Commit messages end with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.

## Review Focus

Inputs the spec implies but a happy-path test would miss, most likely first. Each has a test in the owning task.

1. A package without a license file: listed with the marker "Lizenztext nicht gefunden", the build does not fail (Task 1).
2. Development-only Composer packages (named in `dev-package-names`) must not appear (Task 1).
3. A license text with invalid UTF-8 must not make `json_encode` fail or return `false` (Task 1).
4. License text containing HTML or `<script>` must be escaped on the page (Task 3).
5. A missing or corrupt `THIRD-PARTY.json` must show the development fallback, not a 500 (Task 3).

---

### Task 1: LicenseInventory and Alpine as production dependency

**Files:**
- Create: `app/Release/LicenseInventory.php`
- Create: `tests/Unit/LicenseInventoryTest.php`
- Modify: `package.json`, `package-lock.json` (move `alpinejs`)
- Add (untracked docs): `docs/superpowers/specs/2026-12-21-third-party-licenses-design.md`, this plan

**Interfaces:**
- Produces (used by Tasks 2 and 3):
  - `final class App\Release\LicenseInventory`
  - `public const FILE = 'THIRD-PARTY.json';`
  - `public const BUNDLED_NPM = ['@fontsource/ibm-plex-sans', '@tailwindcss/forms', 'alpinejs', 'chart.js', 'tailwindcss'];`
  - `public const MISSING_TEXT = 'Lizenztext nicht gefunden';`
  - `public function __construct(private readonly string $root)` (the project root that holds `vendor/` and `node_modules/`)
  - `public function composer(): array` and `public function npm(): array`, each `list<array{name: string, version: string, ecosystem: 'composer'|'npm', licenses: list<string>, homepage: string|null, text: string}>`, sorted by lower-case name; `text` is `MISSING_TEXT` when no license file exists
  - `public function json(): string`: `{"components": [...]}` of `composer()` plus `npm()`, pretty-printed, invalid UTF-8 substituted
  - `public static function forPage(string $root): array{complete: bool, components: list<...same entry shape...>}`: reads `$root/THIRD-PARTY.json` when it exists and decodes to an array with a `components` list (`complete: true`); otherwise (missing, unreadable, corrupt) returns `composer()` only with `complete: false`

- [ ] **Step 1: Write the failing tests** in `tests/Unit/LicenseInventoryTest.php`. Build a temp root (`sys_get_temp_dir().'/licenses-'.bin2hex(random_bytes(4))`, removed in `tearDown`) with `vendor/composer/installed.json` (`{"packages": [...], "dev": false, "dev-package-names": ["dev/tool"]}`; `install-path` is relative to `vendor/composer`, e.g. `../acme/lib`), package directories with license files, and `node_modules/<pkg>/package.json`. Test names and assertions:
  - `test_composer_packages_carry_version_license_homepage_and_text`: `acme/lib` 1.2.3, license `["MIT"]`, `LICENSE` file "MIT text"; entry equals `['name' => 'acme/lib', 'version' => '1.2.3', 'ecosystem' => 'composer', 'licenses' => ['MIT'], 'homepage' => 'https://example.test', 'text' => 'MIT text']`.
  - `test_a_package_without_a_license_file_gets_the_marker` (Review Focus 1): `text === LicenseInventory::MISSING_TEXT`, no exception.
  - `test_dev_packages_are_excluded` (Review Focus 2): `dev/tool` in `dev-package-names` is absent from `composer()`.
  - `test_license_files_are_found_case_insensitively_and_with_other_names`: `license.md`, `COPYING`, `LICENCE.txt` each found.
  - `test_npm_reads_only_the_bundled_list`: fixture has `node_modules/alpinejs` and `node_modules/unrelated`; `npm()` names equal `['alpinejs']`; the license comes from the `license` string field of `package.json`.
  - `test_json_survives_invalid_utf8` (Review Focus 3): license file with bytes `"\xB1\x31"`; `json()` is a non-empty string and `json_decode($json, true)['components']` has one entry.
  - `test_for_page_reads_the_generated_file`, `test_for_page_falls_back_to_composer_when_the_file_is_missing_or_corrupt` (two fixture variants: absent, content `{not json`): `complete` is `true` / `false`.
  - `test_every_production_npm_dependency_is_in_the_bundled_list`: read the real `package.json` (`base_path('package.json')`); every key of `dependencies` is in `LicenseInventory::BUNDLED_NPM`; additionally `alpinejs` is a key of `dependencies` (not `devDependencies`).

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --filter=LicenseInventoryTest`
Expected: FAIL (class not found).

- [ ] **Step 3: Implement `App\Release\LicenseInventory`** as specified above. Composer part: decode `installed.json`, skip names listed in `dev-package-names`, resolve the directory as `vendor/composer/<install-path>`, license file lookup by `glob` over `LICENSE*`, `LICENCE*`, `COPYING*` in a case-insensitive way (scan the directory with `scandir` and compare lower-cased names with `str_starts_with`), prefer the first match after sorting. npm part: for each of `BUNDLED_NPM`, read `node_modules/<pkg>/package.json` (`version`, `license` string or `{type}`, `homepage`); a package missing from `node_modules` is skipped (the release job runs `npm ci`; the unit test above guards the list). `json()` uses `JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR`.

- [ ] **Step 4: Move Alpine to production dependencies**

Edit `package.json`: move `"alpinejs"` from `devDependencies` to `dependencies` (keep the version), then run `npm install --package-lock-only` to refresh `package-lock.json`.
Run: `npm ci && npm run build && npm audit`
Expected: build succeeds, `found 0 vulnerabilities`.

- [ ] **Step 5: Run to verify success**

Run: `php artisan test --filter=LicenseInventoryTest && ./vendor/bin/pint --test && composer analyse`
Expected: all green, `[OK] No errors`.

- [ ] **Step 6: Commit**

```bash
git add app/Release/LicenseInventory.php tests/Unit/LicenseInventoryTest.php package.json package-lock.json docs/superpowers
git commit -m "feat: license inventory of shipped components, alpinejs as production dependency"
```

---

### Task 2: Generate THIRD-PARTY.json in the release and let the update accept it

**Files:**
- Modify: `app/Console/Commands/ReleaseBuild.php` (after `assemble`, before `Manifest::build`)
- Modify: `app/Update/Swapper.php:16` (`FILES`)
- Modify: `tests/Feature/ReleasePackageTest.php` (the end-to-end test at `test_the_command_builds_a_signed_zip_of_this_repository`)
- Test: `tests/Unit/SwapperTest.php` or `tests/Unit/PackageExtractorTest.php` (see Step 1)

**Interfaces:**
- Consumes: `LicenseInventory::FILE`, `new LicenseInventory(base_path())`, `->json()` (Task 1).
- Produces: every built package contains `THIRD-PARTY.json` at its root, listed in the manifest; `Swapper::FILES` contains `'THIRD-PARTY.json'`, hence it is in `Swapper::ALLOWED_TOP`.

- [ ] **Step 1: Write the failing tests**
  - In `ReleasePackageTest::test_the_command_builds_a_signed_zip_of_this_repository` add: `assertContains('THIRD-PARTY.json', $names)`; decode the file from `$this->output.'/fossmema-1.0.0/THIRD-PARTY.json'`; assert its `components` contain an entry named `laravel/framework` with ecosystem `composer`, an entry named `alpinejs` with ecosystem `npm`, and no entry named `phpunit/phpunit` (dev package; the test environment has dev packages installed, so this proves the exclusion end to end).
  - In `tests/Unit/SwapperTest.php` add `test_the_license_file_is_part_of_the_swapped_files_and_allowed_in_packages`: `assertContains('THIRD-PARTY.json', Swapper::FILES)` and `assertContains('THIRD-PARTY.json', Swapper::ALLOWED_TOP)`.

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --filter='ReleasePackageTest|SwapperTest'`
Expected: the two new assertions FAIL.

- [ ] **Step 3: Implement.** In `ReleaseBuild::handle()` write `file_put_contents($package.'/'.LicenseInventory::FILE, (new LicenseInventory(base_path()))->json())` right after `assemble(...)`, so the manifest hashes it. Add `'THIRD-PARTY.json'` to `Swapper::FILES`.

- [ ] **Step 4: Run to verify success**

Run: `php artisan test --filter='ReleasePackageTest|SwapperTest|UpdateApplyTest|UpdatePrepareTest|PackageExtractorTest'`
Expected: all PASS (the update tests build fake trees from `Swapper::FILES`, so they adapt).

- [ ] **Step 5: Commit**

```bash
git add app/Console/Commands/ReleaseBuild.php app/Update/Swapper.php tests
git commit -m "feat: release:build writes THIRD-PARTY.json, updates accept and swap it"
```

---

### Task 3: Public page, layout and links

**Files:**
- Create: `app/Http/Controllers/LicenseController.php`
- Create: `resources/views/layouts/public.blade.php` plus the layout component class if the project registers layouts as classes (mirror `GuestLayout`/`AppLayout` in `app/View/Components`)
- Create: `resources/views/licenses/index.blade.php`
- Modify: `routes/web.php` (before the `auth` group, near `Route::get('/', ...)`)
- Modify: `app/Http/Middleware/EnsurePasswordIsChanged.php` (route list)
- Modify: `resources/views/layouts/guest.blade.php` (link below the card), `resources/views/layouts/navigation.blade.php` (link next to "Profil")
- Test: `tests/Feature/LicensePageTest.php`

**Interfaces:**
- Consumes: `LicenseInventory::forPage(string $root)`, `LicenseInventory::MISSING_TEXT` (Task 1).
- Produces: route `licenses` = `GET /lizenzen` (no auth); `LicenseController::index(): View`.

- [ ] **Step 1: Write the failing tests** in `tests/Feature/LicensePageTest.php` (use `RefreshDatabase` and `CreatesBillingData` for the signed-in cases):
  - `test_the_page_is_public`: `get(route('licenses'))->assertOk()->assertSee('Lizenzen')` and `assertSee('laravel/framework')` (development fallback reads the real `vendor`).
  - `test_the_page_shows_the_development_notice_without_the_generated_file`: `assertSee('nur in Release-Paketen vollständig')`.
  - `test_the_page_renders_a_generated_file`: write `base_path('THIRD-PARTY.json')` with one fake component (restore/delete in `tearDown`, guard against an existing file), `assertSee` its name, license and text, and `assertDontSee('nur in Release-Paketen')`.
  - `test_license_text_is_escaped` (Review Focus 4): fake component whose text is `<script>alert(1)</script>`; `assertDontSee('<script>alert(1)</script>', false)` and `assertSee('&lt;script&gt;', false)`.
  - `test_a_corrupt_file_falls_back_instead_of_failing` (Review Focus 5): file content `{not json`; `assertOk()` and the development notice appears.
  - `test_the_lgpl_notice_names_the_lgpl_components`: fake components with licenses `LGPL-3.0-only` and `MIT`; the notice text mentions the LGPL one and not the MIT one.
  - `test_the_page_is_reachable_for_users_who_must_change_the_password`: `userWithRole('readonly')` with `must_change_password = true`, `actingAs(...)->get(route('licenses'))->assertOk()`.
  - `test_the_links_are_shown`: the login page (`get(route('login'))`) and the dashboard for an admin both contain `href="`.route('licenses').`"`.
  - `test_the_page_structure`: one `<h1`, `table-stack`, `scope="col"`, a `dark:` class, no external `https://` asset (`PageStructureTest` style assertions on the rendered HTML).

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --filter=LicensePageTest`
Expected: FAIL (route not defined).

- [ ] **Step 3: Implement.**
  - Route: `Route::get('/lizenzen', [LicenseController::class, 'index'])->name('licenses');` outside every `auth` group, registered before any wildcard route.
  - `LicenseController::index()` calls `LicenseInventory::forPage(base_path())` and returns `view('licenses.index', [...])` with `complete`, `components` and `lgpl` (names of components whose licenses contain `LGPL`).
  - Layout `layouts/public.blade.php`: wide centered container with the logo and app name linking to `/`, light and dark classes like `app.blade.php`, `dark` class only when `auth()->check() && auth()->user()->dark_mode`, `@vite` as in the other layouts, `$header` slot for the `h1` with the tab title derived the same way as in `app.blade.php`. No sidebar.
  - View: `h1` "Lizenzen und Komponenten"; intro paragraph that FossMeMa is free software built on the listed components; the LGPL notice (when `lgpl` is not empty) naming those components and stating that the libraries are shipped as readable source in `vendor/` and can be replaced; the development notice when `!$complete` with the exact phrase "nur in Release-Paketen vollständig"; table (`table-stack`, columns "Komponente", "Version", "Lizenz", "Lizenztext"; the last holds `<details><summary>Anzeigen</summary><pre>{{ $text }}</pre></details>` using `{{ }}` only, `whitespace-pre-wrap`, scrollable max height).
  - `EnsurePasswordIsChanged`: add `'licenses'` to the `routeIs(...)` exemptions.
  - Links: "Lizenzen" under the card in `guest.blade.php`; in `navigation.blade.php` next to "Profil" with the same `$linkBase`/`$linkIdle`/`$linkActive` classes and `request()->routeIs('licenses')`.

- [ ] **Step 4: Run to verify success**

Run: `php artisan test --filter='LicensePageTest|PageStructureTest|NavigationTest|NoInlineScriptsTest|ResponsiveTablesTest|GermanSpellingTest|ReadOnlyViewsTest'`
Expected: all PASS.

- [ ] **Step 5: Commit**

```bash
git add app resources routes tests
git commit -m "feat: public page with the licenses of all shipped components"
```

---

### Task 4: Documentation, full check, pull request

**Files:**
- Modify: `CLAUDE.md` (Architecture: one bullet "Third-party licenses": `LicenseInventory`, `THIRD-PARTY.json` written by `release:build`, `Swapper::FILES`, `BUNDLED_NPM` must list every production npm dependency, public route `licenses`)
- Modify: `docs/status.md` (one row or line in the table)
- Modify: `README.md` only if it already lists the pages or licenses (check; skip otherwise)

- [ ] **Step 1: Update the docs** as listed (English).

- [ ] **Step 2: Run the complete check**

Run: `composer check`
Expected: pint passed, `[OK] No errors`, all tests passed, `No security vulnerability advisories found.`

- [ ] **Step 3: Commit, push, open the PR (do not merge)**

```bash
git add CLAUDE.md docs README.md
git commit -m "docs: describe the third-party licenses page"
git push -u origin feature/third-party-licenses
gh pr create --title "Public third-party licenses page generated at release time" --body "<summary of tasks 1-3, test plan, note that THIRD-PARTY.json only exists in release packages>"
```
The PR body ends with `🤖 Generated with [Claude Code](https://claude.com/claude-code)`.

- [ ] **Step 4: Watch the CI** with `gh pr checks <number>` until the five checks are green and report the result; do not merge.

---

## Self-review

- **Spec coverage:** public route and links (Task 3); Composer and npm coverage plus text, version, homepage (Task 1); LGPL notice (Task 3); generated by `release:build`, signed by the manifest, delivered by the update (Task 2, including `Swapper::FILES`); dev fallback (Tasks 1 and 3); Alpine move and the stale-list guard test (Task 1); no third-party requests and CSP-safe `<details>` (Task 3 structure test); `must_change_password` exemption (Task 3); docs (Task 4). The maintenance-mode behavior needs no code: the route is not exempt.
- **Types:** `LicenseInventory::FILE`, `MISSING_TEXT`, `BUNDLED_NPM`, `composer()`, `npm()`, `json()`, `forPage()` are named identically in Tasks 1 to 3.
- **Proportion:** four tasks; code bodies are left to the implementer, tests carry the exact values.
