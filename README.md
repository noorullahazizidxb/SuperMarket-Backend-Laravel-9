# Rizq Halal Super Market: API

Laravel 13 REST API (PHP 8.4+, tested on 8.6) for checkout, sales and loans, stock,
suppliers, accounts, PDF documents and appearance settings. The web app lives in
`Rizq_Halal_Super_Market-ReactJS`.

## Run locally with Docker

```bash
docker compose build api
docker compose run --rm --no-deps api composer install
cp .env.example .env            # skip if you already have one
docker compose run --rm --no-deps api php artisan key:generate
docker compose up -d
docker compose exec api php artisan migrate --seed
docker compose exec api php artisan db:seed --class=DemoSeeder   # optional, local only
```

API: http://localhost:8000/api/v1 (health check: http://localhost:8000/up).
MySQL: 127.0.0.1:33090.

Demo logins created by `DemoSeeder`: `admin@rhsm.local` / `Admin!Pass2026` and
`cashier@rhsm.local` / `Cashier!Pass2026`. Never run that seeder on a real installation.

## Upgrading an existing installation

1. **Back up the database and `public/{Products,Companies,Users}` first.** The upgrade
   renames tables and columns and cannot be rolled back.
2. `composer install --no-dev`, then `php artisan migrate --force`.

The migration keeps every row, converts text columns to numbers, gives every product an
EAN-13 barcode, makes the oldest user the administrator and marks the first account as the
shop cash. It stops before changing anything if a numeric column holds text.
Check who should be an administrator afterwards (`php artisan app:admin someone@example.com`),
and reprint shelf labels, because the old QR codes are not read any more.
Old `/api/Rizq_Halal` routes are replaced by `/api/v1`, so deploy API and web app together.

## Checks

```bash
docker compose exec api php artisan test
docker compose exec api composer lint
docker compose exec api composer analyse
docker compose exec api composer audit
```

## Settings

`LOW_STOCK_THRESHOLD`, `STORE_NAME`, `CURRENCY_LABEL`, `TOKEN_LIFETIME_MINUTES` and
`FRONTEND_URL` are read from `.env`. Theme presets are defined in `config/themes.php`.

## Production notes

Serve with PHP-FPM behind HTTPS (not `artisan serve`), set `APP_DEBUG=false`, and generate a
new `APP_KEY`: the previous `.env` was committed to git, so treat its values as public.

## Layout

Controllers stay thin. Validation is in `app/Http/Requests`, output in `app/Http/Resources`,
authorization in `app/Policies`, and every operation that moves money or stock is a
transaction in `app/Services`.
