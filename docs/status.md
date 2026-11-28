# Project status

State after the review and refactoring series (PRs #27 to #63). It records what changed and what is still open; the rules for new code are in `CLAUDE.md`.

## What changed

| Area | Result |
| --- | --- |
| Dependencies | Reviewed and reduced (axios, Sail, Breeze, PostCSS removed). Tailwind 4, Vite 8, PHPUnit 13, Laravel 13. Decisions are in `CLAUDE.md`. |
| Frontend | New look (sidebar, full width, sharp corners), responsive tables, dark mode per user, fonts and Chart.js bundled (no third-party requests). |
| URLs and audit log | Every model has a public UUID; integer ids never appear in URLs. Audit entries keep a UUID snapshot, so deleted objects stay identifiable. |
| Security | Three hardening rounds (injection, races, secrets, role hierarchy, passwords, CSP and headers, sanitizer, dompdf), read-only views for view-only users, security policy, production check (`app:security-check`). |
| CI and repository | GitHub Actions on PHP 8.4/8.5 with SQLite and on MariaDB, weekly dependency audit, Dependabot, branch protection with four required checks, MIT license. |
| Code structure | Member saving in `MemberService`, correspondence split into focused classes, `SepaXmlService` split into selector, builder and recorder, `AuditLogPresenter`, one form partial for create and edit of members and templates. |
| Types | Every fixed-set column is a backed enum (member, billing, SEPA, correspondence, template, audit action). PHPStan runs at **level 8** without a baseline. |
| Installation and updates | Setup wizard for shared hosting (`storage/app/config.php`, no `.env`), signed release package built by a tag workflow (allow-list, Ed25519 manifest), in-app update with verification, maintenance mode, swap and rollback; manual FTP updates are finished on the next admin login. New installations prefix all tables with `fmm_` (shared databases are fine; existing installations keep their names). The upload update was verified in Docker (Apache, MariaDB) and on Windows/XAMPP (v0.0.7 to v0.0.8); releases v0.0.1 to v0.0.8 exist. |
| Members | Saving a member warns about an existing member with the same name and date of birth (case-insensitive; confirmed with a checkbox, also on edit when name or birth date change). |
| Tests | 554 tests, including golden-file tests for the SEPA export and rendering tests for every enum-driven page. All pass on SQLite and MariaDB. |

Findings of the review that were real bugs (not only style) were fixed in their own PRs: two department bugs (#52), SEPA sequence types and export file names (#9), a MySQL-only migration failure (#37), and several race conditions and read-only gaps (#33, #35). The level 8 pass found no further null bugs.

## Size

No source file is near the limits set for the review (1000 lines at most, 500 as target). The largest classes are `BillingService` (about 220 lines) and `Member` (about 200 lines).

## Open points

The list in `concept.md` section 4.2 is still current:

1. A billing run does not check whether the same period and cycle was already executed.
2. Labels in the repeated department rows of the member form are not tied to their fields.
3. The menus have not been tested with a screen reader.
4. Demo data in older development databases still uses the ae/oe/ue spelling.

Not done on purpose:

- PHPStan level 9 (only `mixed` handling is left; little gain).
- Rendering the pages in a real browser as part of CI (checked by hand during the refactorings, the tests cover the HTML).
