# Installation

## Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` and `intl`
- MySQL 8 or MariaDB 10.6 or newer
- Apache with `mod_rewrite` and `.htaccess` support

No cron jobs, queue workers or Node.js are needed on the server.

## Build the release archive

On a computer with Docker and `make`:

```sh
make release
```

This creates `dist/confharbor-<version>.zip` with all dependencies.

## Upload

1. Unzip the archive.
2. Upload, with `scp` or FTP, the `confharbor/` directory **next to** your web
   root, and the contents of `public_html/` **into** the web root.
3. If your layout differs, edit `public_html/confharbor-path.php`.
4. Make `confharbor/storage` and `confharbor/bootstrap/cache` writable by PHP.
5. Create an empty database.

!!! warning

    The `confharbor/` directory holds your settings and uploaded files. Keep it
    outside the web root.

## Web installer

Open `https://your.site/cfp/`. The installer asks for a token, which it writes
to `confharbor/storage/app/install-token.txt`. Read it over FTP or SSH and
complete the form to create the database tables and the first administrator.

Then check the [email settings](configuration.md#email).

## Install with a shell instead

In `confharbor/`, copy `.env.example` to `.env` and fill it in. Then run:

```sh
php artisan key:generate
php artisan migrate --force
php artisan confharbor:admin you@example.org you
```

## Upgrading

1. Back up the database and `confharbor/storage/app`.
2. Upload the new files, but keep `.env`, `storage/`, `confharbor-path.php` and
   `site-config.js`.
3. Sign in as an administrator and press **Update database** on the events page.
