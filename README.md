# KolaboraEO — Tahap 16a: US-16 bagian 1: Backend audit log

Pencatatan otomatis perubahan data sensitif. Belum ada halaman; diuji lewat tes otomatis.

## Yang ditambahkan pada tahap ini

- **Tidak ada migration baru**: memakai tabel `audit_logs` yang sudah ada di kode kelompok (`2026_10_23_000008_create_audit_logs_table`) — `id_admin` (pelaku), `aksi`, `entitas` + `id_entitas` (objek), `keterangan`, `created_at` (waktu).
- Model `AuditLog`: label aksi, relasi pelaku; menolak `update`/`delete` sehingga catatan permanen (AC-03).
- Service `AuditLogger::catat()` dipanggil otomatis (AC-01, AC-02) saat:
  - admin mengubah status verifikasi vendor (`AdminController::ubahStatusVendor`);
  - super admin membuat, mengedit, menonaktifkan/mengaktifkan, dan menghapus akun admin (`AdministratorController`).
- Aksi yang ditolak (mis. status tidak berubah, admin aktif terakhir) tidak dicatat. Penghapusan vendor ditambahkan pada tahap 18.

## File yang berubah dari tahap 15c

- **baru** `app/Models/AuditLog.php`
- **baru** `app/Services/AuditLogger.php`
- **baru** `tests/Feature/Us16aAuditLogBackendTest.php`
- diubah `app/Http/Controllers/AdminController.php`
- diubah `app/Http/Controllers/AdministratorController.php`

## Menjalankan

Melanjutkan database yang sudah dipakai di tahap sebelumnya (XAMPP/MySQL):

```bash
composer install
php artisan migrate        # tidak ada migrasi baru di tahap ini
php artisan serve

php artisan test           # pengujian otomatis
```

Database baru dari nol: `php artisan migrate:fresh --seed`. Akun bawaan (kata sandi `12345678`): super admin `superadmin@kolabora.test` (login di `/super-admin/login`) dan admin `admin@kolabora.test` (login di `/admin/login`).
