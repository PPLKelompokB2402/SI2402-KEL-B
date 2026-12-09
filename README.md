# KolaboraEO — Tahap 14: US-14 Rating dan ulasan

Pelanggan dengan akun terverifikasi memberi rating 1–5 dan komentar.

## Yang ditambahkan pada tahap ini

- "Akun terverifikasi" = pelanggan yang sudah mengonfirmasi email. Email verifikasi dikirim saat registrasi pelanggan; tersedia tombol kirim ulang.
- Tab **Ulasan** di detail vendor: form rating bintang + komentar, daftar ulasan, dan rata-rata rating (juga tampil di header detail).
- Satu pelanggan hanya satu ulasan per vendor; validasi dengan pesan bahasa Indonesia.
- Kolom baru `users.email_verified_at`; tabel baru `ulasan`.

## File yang berubah dari tahap 13

- **baru** `app/Http/Controllers/UlasanController.php`
- **baru** `app/Http/Controllers/VerifikasiEmailController.php`
- **baru** `app/Mail/VerifikasiEmailMail.php`
- **baru** `app/Models/Ulasan.php`
- **baru** `database/migrations/2026_11_01_000014_add_email_verified_at_to_users_table.php`
- **baru** `database/migrations/2026_11_01_000015_create_ulasan_table.php`
- **baru** `resources/views/customer/ulasan.blade.php`
- **baru** `resources/views/emails/verifikasi-email.blade.php`
- **baru** `tests/Feature/Us14RatingUlasanTest.php`
- diubah `app/Http/Controllers/AuthController.php`
- diubah `app/Http/Controllers/CatalogController.php`
- diubah `app/Models/Pelanggan.php`
- diubah `app/Models/User.php`
- diubah `app/Models/Vendor.php`
- diubah `public/css/app.css`
- diubah `resources/views/customer/partials/detail-header.blade.php`
- diubah `routes/web.php`
- diubah `tests/Feature/Us00AutentikasiTest.php`

## Menjalankan

Melanjutkan database yang sudah dipakai di tahap sebelumnya (XAMPP/MySQL):

```bash
composer install
php artisan migrate        # menambah tabel/kolom baru tahap ini
php artisan serve

php artisan test           # pengujian otomatis
```

Database baru dari nol: `php artisan migrate:fresh --seed`. Akun bawaan (kata sandi `12345678`): super admin `superadmin@kolabora.test` (login di `/super-admin/login`) dan admin `admin@kolabora.test` (login di `/admin/login`).

## Catatan

- Akun pelanggan lama belum terverifikasi. Buka tautan verifikasi dari `storage/logs/laravel.log` (tekan "Kirim ulang email verifikasi" di tab Ulasan), atau untuk uji coba cepat jalankan SQL: `UPDATE users SET email_verified_at = NOW() WHERE role = 'pelanggan';`
