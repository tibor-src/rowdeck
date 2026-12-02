# Rowdeck

A desktop client for **SQLite** and **MySQL**, built with Laravel 13 and NativePHP Desktop 2.5. macOS is signed and notarized; Windows and Linux builds are unsigned.

## Download

Get the latest build from [GitHub Releases](https://github.com/tibor-src/rowdeck/releases).

- **macOS** (Apple Silicon): signed and notarized `.dmg`
- **Windows** (x64): unsigned NSIS installer. Windows SmartScreen will likely warn that the app is unrecognized because it is not code-signed. Choose **More info** → **Run anyway** if you trust this release.
- **Linux** (x64): AppImage

Production builds check GitHub Releases for updates. How to cut a release is in [RELEASING.md](RELEASING.md).

v1 can:

- Save connections (passwords and SSH secrets are encrypted, not stored as plaintext)
- Browse databases and tables, page through rows, and inspect structure
- Insert, edit, and delete rows by primary key, with confirmation
- Run SQL and show results or errors
- Open an SSH tunnel for MySQL (password or key)

## Requirements

- PHP 8.3+
- Node 22+
- Composer

## Develop in the browser

```bash
composer setup
php artisan migrate
composer dev
```

Open [http://localhost:8000](http://localhost:8000).

## Develop as a desktop app

```bash
php artisan native:install
composer native:dev
```

## Tests and linters

```bash
vendor/bin/pint
vendor/bin/phpstan analyse --memory-limit=1G
php artisan test
```

MySQL tests use Herd's local MySQL by default (`127.0.0.1:3306`, user `root`, empty password). Override with `MYSQL_TEST_HOST`, `MYSQL_TEST_PORT`, `MYSQL_TEST_USER`, and `MYSQL_TEST_PASSWORD`.

## Build and install on macOS

NativePHP's default PHP binaries do not include `pdo_mysql`. Fetch StaticPHP 8.5 CLI builds that do, then build for this Mac:

```bash
./scripts/fetch-php-with-mysql.sh
php artisan native:build mac arm64
```

Copy the built `Rowdeck.app` into `/Applications`. `NATIVEPHP_PHP_BINARY_PATH=php-bin/` is in `.env.example` so the custom zip is used. The trailing slash matters: NativePHP concatenates `bin/` onto that value.

Do not commit a NativePHP license key. If a secure/bundled build needs one, keep it in 1Password and in local `.env` only.

To ship a GitHub Release (signed Mac plus unsigned Windows/Linux), see [RELEASING.md](RELEASING.md).
