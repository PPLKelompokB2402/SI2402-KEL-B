# KolaboraEO — Tahap 16b: US-16 bagian 2: Halaman audit log (super admin)

Tampilan daftar audit log untuk super admin.

## Yang ditambahkan pada tahap ini

- AC-05: menu **Audit log** di portal **super admin** (`/super-admin/audit-log`) dan pintasan di Ringkasan super admin. Admin biasa tidak punya menu maupun akses ke halaman ini.
- Tabel waktu, pelaku, aksi, objek, keterangan; filter per aksi, pencarian pelaku/keterangan, dan paginasi 25 baris.
- Menampilkan catatan dari semua pelaku: admin (status verifikasi vendor, penghapusan vendor) dan super admin (pengelolaan akun admin).
- AC-03: halaman hanya baca — tidak ada tombol maupun rute untuk mengubah/menghapus catatan.

## File yang berubah dari tahap 16a

- **baru** `app/Http/Controllers/AuditLogController.php`
- **baru** `resources/views/super-admin/audit-log.blade.php`
- **baru** `tests/Feature/Us16bAuditLogFrontendTest.php`
- diubah `public/css/app.css`
- diubah `resources/views/layouts/super-admin.blade.php`
- diubah `resources/views/super-admin/dashboard.blade.php`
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
