# KolaboraEO — Tahap 12: US-12 Kalender ketersediaan

Vendor menandai tanggal Tersedia atau Penuh sebagai gambaran awal bagi pelanggan.

## Yang ditambahkan pada tahap ini

- Menu **Kalender** di portal vendor (`/vendor/kalender`): tandai satu tanggal atau rentang (maks. 62 hari) sebagai Tersedia/Penuh, atau hapus tandanya.
- Kalender bulanan tampil di tab Ringkasan halaman detail vendor, dengan navigasi bulan.
- Hanya pemilik usaha yang dapat mengubah kalendernya (403 untuk vendor lain).
- Keterangan "bukan konfirmasi pemesanan" tampil di halaman detail dan portal vendor.
- Tabel baru: `kalender_ketersediaan`.

## File yang berubah dari tahap 11

- **baru** `app/Models/KalenderKetersediaan.php`
- **baru** `app/Support/KalenderBulan.php`
- **baru** `database/migrations/2026_11_01_000012_create_kalender_ketersediaan_table.php`
- **baru** `resources/views/partials/kalender-bulan.blade.php`
- **baru** `resources/views/vendor/kalender.blade.php`
- **baru** `tests/Feature/Us12KalenderKetersediaanTest.php`
- diubah `app/Http/Controllers/CatalogController.php`
- diubah `app/Http/Controllers/VendorPortalController.php`
- diubah `app/Models/Vendor.php`
- diubah `public/css/app.css`
- diubah `resources/views/customer/show.blade.php`
- diubah `resources/views/layouts/portal.blade.php`
- diubah `routes/web.php`

## Menjalankan

Melanjutkan database yang sudah dipakai di tahap sebelumnya (XAMPP/MySQL):

```bash
composer install
php artisan migrate        # menambah tabel/kolom baru tahap ini
php artisan serve

php artisan test           # pengujian otomatis
```

Database baru dari nol: `php artisan migrate:fresh --seed`. Akun bawaan: `admin@kolabora.test` / `12345678` (login di `/admin/login`).
