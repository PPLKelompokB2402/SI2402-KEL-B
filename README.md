# KolaboraEO — Tahap 15c: US-15 bagian 3: Frontend laporan

Tampilan tombol Laporkan dan halaman daftar laporan admin.

## Yang ditambahkan pada tahap ini

- AC-01: tombol **Laporkan** pada profil vendor (header detail), setiap portofolio, dan setiap ulasan; form berisi pilihan alasan, deskripsi, dan unggah bukti. Tamu diminta masuk dulu.
- AC-05: konfirmasi "Laporan berhasil terkirim…" tampil kepada pelapor setelah mengirim.
- AC-03/AC-04: menu **Laporan pengguna** di portal admin (`/admin/laporan`) dengan filter Semua/Baru/Diproses/Selesai, detail konten yang dilaporkan, tautan bukti, serta form ubah status + catatan.

## File yang berubah dari tahap 15b

- **baru** `resources/views/admin/laporan.blade.php`
- **baru** `resources/views/customer/partials/lapor.blade.php`
- **baru** `tests/Feature/Us15cLaporanFrontendTest.php`
- diubah `app/Http/Controllers/LaporanController.php`
- diubah `public/css/app.css`
- diubah `resources/views/admin/dashboard.blade.php`
- diubah `resources/views/customer/partials/detail-header.blade.php`
- diubah `resources/views/customer/portofolio.blade.php`
- diubah `resources/views/customer/ulasan.blade.php`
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
