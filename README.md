# KolaboraEO — Tahap 15b: US-15 bagian 2: Backend laporan

Logika server untuk mengirim laporan dan menindaklanjutinya. Belum ada tampilan; diuji lewat tes otomatis.

## Yang ditambahkan pada tahap ini

- `LaporanController` + route:
  - `POST /laporan` (pengguna login: pelanggan/vendor) — simpan laporan dengan alasan dari daftar, deskripsi atau bukti JPG/PNG/PDF maks. 4 MB (AC-02); status awal **Baru** (AC-03); pesan konfirmasi terkirim (AC-05).
  - `PATCH /admin/laporan/{laporan}` (admin) — ubah status Baru/Diproses/Selesai + catatan tindak lanjut (AC-04).
  - `GET /admin/laporan/{laporan}/bukti` (admin) — membuka berkas bukti (disimpan privat).
- Laporan ganda yang masih ditinjau dan laporan atas usaha sendiri ditolak dengan pesan yang jelas.

## File yang berubah dari tahap 15a

- **baru** `app/Http/Controllers/LaporanController.php`
- **baru** `tests/Feature/Us15bLaporanBackendTest.php`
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
