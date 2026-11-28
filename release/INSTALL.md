# Installing FossMeMa

## Requirements

- PHP 8.4 or newer with the extensions `dom`, `xmlreader`, `xmlwriter`, `simplexml`, `mbstring`, `openssl`, `pdo_mysql`, `zip`, `sodium`, `fileinfo`
- A MySQL or MariaDB database (create an empty one and a user for it in your hosting panel)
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
- Updating: replace all files with those of the new release, keep the `storage/` folder, then open the application as administrator to finish the update.

The project is licensed under the MIT license (`LICENSE`).
