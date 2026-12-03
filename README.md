# KolaboraEO — Tahap 13: US-13 Perbandingan vendor

Pelanggan membandingkan 2–3 vendor berdampingan.

## Yang ditambahkan pada tahap ini

- Tombol **Bandingkan** di kartu katalog dan halaman detail vendor; halaman `/bandingkan`.
- Tabel harga, spesifikasi layanan, garansi, dan lokasi; tambah vendor dari dropdown atau hapus dengan tombol ×.
- Maksimal 3 vendor; pesan "Pilih minimal 2 vendor untuk dibandingkan" bila kurang dari dua.
- Field baru **Spesifikasi layanan** dan **Garansi** pada form profil usaha vendor.
- Kolom baru di tabel `vendor`: `spesifikasi_layanan`, `garansi`.

## File yang berubah dari tahap 12

- **baru** `database/migrations/2026_11_01_000013_add_spesifikasi_garansi_to_vendor_table.php`
- **baru** `resources/views/customer/bandingkan.blade.php`
- **baru** `tests/Feature/Us13BandingkanVendorTest.php`
- diubah `app/Http/Controllers/CatalogController.php`
- diubah `app/Http/Controllers/VendorPortalController.php`
- diubah `app/Models/Vendor.php`
- diubah `public/css/app.css`
- diubah `resources/views/customer/index.blade.php`
- diubah `resources/views/customer/partials/detail-header.blade.php`
- diubah `resources/views/vendor/partials/form-profil.blade.php`
- diubah `routes/web.php`
- diubah `tests/Feature/Us01ProfilUsahaTest.php`

## Menjalankan

Melanjutkan database yang sudah dipakai di tahap sebelumnya (XAMPP/MySQL):

```bash
composer install
php artisan migrate        # menambah tabel/kolom baru tahap ini
php artisan serve

php artisan test           # pengujian otomatis
```

Database baru dari nol: `php artisan migrate:fresh --seed`. Akun bawaan (kata sandi `12345678`): super admin `superadmin@kolabora.test` (login di `/super-admin/login`) dan admin `admin@kolabora.test` (login di `/admin/login`).
