# KolaboraEO — US-11, US-16, dan US-18

Super admin mengelola administrator dan melihat audit log. Administrator menghapus permanen akun vendor yang melanggar atau menipu.

## Yang ditambahkan pada tahap ini

- Menu **Kelola vendor** (`/admin/vendor`): cari akun vendor, lalu halaman konfirmasi berisi data yang ikut terhapus.
- Konfirmasi: isi alasan (min. 10 karakter) dan ketik ulang email vendor.
- Akun, semua usaha, portofolio, dokumen legalitas, kalender, ulasan, dan laporan terkait ikut dihapus beserta berkasnya; vendor hilang dari katalog dan tidak bisa login.
- Tercatat di audit log (US-16). Hanya administrator.
- Super admin dapat mengelola akun administrator melalui `/super-admin/administrator`.
- Super admin dapat melihat catatan audit melalui `/super-admin/audit-log`.

## File yang berubah dari tahap 17
- **baru** `app/Http/Controllers/KelolaVendorController.php`
- **baru** `resources/views/admin/vendor-hapus.blade.php`
- **baru** `resources/views/admin/vendor.blade.php`
- **baru** `tests/Feature/Us18HapusVendorTest.php`
- diubah `public/css/app.css`
- diubah `resources/views/admin/dashboard.blade.php`
- diubah `resources/views/layouts/admin.blade.php`
- diubah `routes/web.php`

## Menjalankan

Melanjutkan database yang sudah dipakai di tahap sebelumnya (XAMPP/MySQL):

```bash
composer install
php artisan migrate        # tidak ada migrasi baru di tahap ini
php artisan serve

php artisan test           # pengujian otomatis
```

Database baru dari nol: `php artisan migrate:fresh --seed`. Akun bawaan (kata sandi `12345678`): super admin `superadmin@kolabora.test` (login di `/super-admin/login`) dan admin `admin@kolabora.test` (login di `/admin/login`).
