# Installing FossMeMa

## Requirements

- PHP 8.4 or newer with the extensions `dom`, `xmlreader`, `xmlwriter`, `simplexml`, `mbstring`, `openssl`, `pdo_mysql`, `zip`, `sodium`, `fileinfo`
- A MySQL or MariaDB database and a user for it (create them in your hosting panel). The database may hold other applications; all tables of FossMeMa start with `fmm_`.
- Apache with `mod_rewrite` and `.htaccess` support (the usual shared hosting)
- HTTPS (the setup wizard warns when it is missing)

## Steps

1. Download `fossmema-<version>.zip` from the release page and compare its checksum with the `.sha256` file.
2. Unpack it into the folder your domain (or sub-domain) points to. The files, including the hidden `.htaccess`, belong directly into that folder. Unpacking into a sub-folder works too; the application then lives under that path.
3. Open the address in your browser. The setup wizard checks the server, asks for the database, the club data and the administrator account, and sets everything up.
4. Add the cron job shown on the last page (one line, once a minute). It is optional: without it the audit log is still cleaned up when somebody logs in.

## Good to know

- The wizard writes its settings to `storage/app/config.php`. It is a PHP file and shows nothing when requested, but **never keep copies of it** (`config.php.bak`, `config.php~`, ...) and never put it into a backup that is publicly reachable.
- Every request is answered from the `public/` folder (see the `.htaccess` in the root), so `vendor/`, `storage/` and the configuration cannot be requested directly. If you use another web server, point its document root to `public/` instead.
- The wizard disappears once the installation is finished (`/install` then answers 404).

## Updating

- **In the application (recommended):** sign in as administrator, open *Verwaltung → System-Update*, upload the new `fossmema-<version>.zip` and follow the steps. The application checks the signature and every file before it changes anything, shows the new version for confirmation, swaps the code, migrates the database and rolls back if the migration fails. Create a database backup first. This needs a PHP upload limit of 20 MB or more and a writable application folder (the page checks both).
- **By FTP:** unpack the new release over the old one, but keep the `storage/` folder and your `.htaccess` (it is never replaced by the in-app update either; if a release changes it, the release notes say so). Then sign in as administrator: you are led to *Update abschließen*, which migrates the database. Other users see a maintenance notice until then.
- The previous version stays in `storage/app/update/previous` until the next update.

The project is licensed under the MIT license (`LICENSE`).
