# Security policy

FossMeMa handles personal data and bank details of club members, so security reports are taken seriously.

## Reporting a vulnerability

**Please do not open a public issue for a security problem.** Report it privately instead:

1. Open the [Security tab](https://github.com/AellabaetschSoftware/FossMeMa/security) of this repository.
2. Choose **Report a vulnerability** ([direct link](https://github.com/AellabaetschSoftware/FossMeMa/security/advisories/new)).
3. Describe what you found, how to reproduce it and what an attacker could do with it.

This is a project maintained in spare time. You can expect an answer within about **7 days** and a fix or a clear plan within about **30 days** for confirmed problems. You will be credited in the release notes if you wish.

## Supported versions

Only the latest [release](https://github.com/AellabaetschSoftware/FossMeMa/releases) is supported; security fixes are published as a new release. Please update to it before reporting and check that the problem still exists.

## Scope

In scope: the application code in this repository, its default configuration and the documentation of a secure installation (README, `.env.production.example`, `php artisan app:security-check`).

Out of scope: problems that need an already compromised server or administrator account, missing hardening of your own web server or operating system, and findings in third-party packages that are not exploitable through FossMeMa (report those to the package; Dependabot and `composer audit` already watch our dependencies).

## Notes for operators

- The development account `admin@fossmema.local` with the password `password` only exists in the `local` and `testing` environments. Never use it in production; create your administrator with `php artisan app:create-admin`.
- Run `php artisan app:security-check` after every deployment and follow the production checklist in the README.
- Back up `APP_KEY` together with the database: it encrypts IBANs, BICs and the SMTP password.
