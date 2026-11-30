# Hureeya Hijab

Toko online hijab & busana muslim untuk pelanggan eceran dan reseller (harga grosir bertingkat).

Stack: Laravel 13 · PHP 8.3 · Blade + Tailwind CSS v4 · MySQL · Midtrans.

## Menjalankan secara lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
composer run dev
```

Membutuhkan PHP 8.3+ (ekstensi: gd, intl, zip, pdo_mysql, pdo_sqlite), Composer 2, dan Node.js 20+.

## Test

```bash
php artisan test
```
