<?php

namespace Database\Seeders;

use App\Models\KategoriLayanan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data dummy 100 vendor terverifikasi untuk katalog.
 * Jalankan: php artisan db:seed --class=VendorDummySeeder
 * Aman dijalankan ulang (akun dummy dicari berdasarkan email).
 * Semua akun dummy memakai kata sandi: password123
 */
class VendorDummySeeder extends Seeder
{
    private const JUMLAH = 100;

    /** Nama usaha, deskripsi, dan rentang harga (Rp) per kategori. */
    private const DATA = [
        'Dekorasi' => [
            'nama' => ['Dekor', 'Rumah Dekorasi', 'Galeri Dekor', 'Sanggar Hias', 'Pelaminan'],
            'akhiran' => ['Melati', 'Anggrek', 'Kenanga', 'Cempaka', 'Seroja', 'Kirana', 'Lestari', 'Pesona'],
            'deskripsi' => 'Jasa dekorasi panggung, pelaminan, backdrop, dan tata ruang acara dengan konsep tradisional maupun modern.',
            'harga' => [3_000_000, 35_000_000],
        ],
        'Katering' => [
            'nama' => ['Katering', 'Dapur', 'Boga', 'Rasa', 'Prasmanan'],
            'akhiran' => ['Nusantara', 'Ibu Sari', 'Sederhana', 'Selera', 'Bunda', 'Rempah', 'Barokah', 'Lezat'],
            'deskripsi' => 'Penyedia makanan dan minuman untuk pernikahan, seminar, dan acara kantor. Tersedia paket prasmanan dan nasi kotak.',
            'harga' => [2_500_000, 50_000_000],
        ],
        'Fotografi' => [
            'nama' => ['Studio', 'Lensa', 'Potret', 'Bingkai', 'Frame'],
            'akhiran' => ['Abadi', 'Cahaya', 'Kenangan', 'Momen', 'Senja', 'Jingga', 'Visual', 'Kisah'],
            'deskripsi' => 'Dokumentasi foto dan video acara, termasuk prewedding, cinematic video, dan cetak album eksklusif.',
            'harga' => [1_500_000, 20_000_000],
        ],
        'Event Organizer' => [
            'nama' => ['Kreasi', 'Karya', 'Wahana', 'Prima', 'Gelar'],
            'akhiran' => ['Organizer', 'Event', 'Acara', 'Production', 'Kreatif', 'Selaras', 'Harmoni', 'Utama'],
            'deskripsi' => 'Perencana dan pelaksana acara secara menyeluruh, mulai dari konsep, vendor, hingga hari pelaksanaan.',
            'harga' => [5_000_000, 100_000_000],
        ],
        'Musik & Hiburan' => [
            'nama' => ['Band', 'Orkes', 'Irama', 'Nada', 'Swara'],
            'akhiran' => ['Akustik', 'Ceria', 'Gita', 'Merdu', 'Harmoni', 'Pelangi', 'Sinar', 'Bintang'],
            'deskripsi' => 'Penyedia hiburan acara: band akustik, DJ, MC profesional, dan penampil tradisional sesuai tema.',
            'harga' => [1_000_000, 25_000_000],
        ],
        'Venue' => [
            'nama' => ['Gedung', 'Balai', 'Ballroom', 'Pendopo', 'Taman'],
            'akhiran' => ['Graha', 'Mulia', 'Asri', 'Sejahtera', 'Kencana', 'Permata', 'Mutiara', 'Ayu'],
            'deskripsi' => 'Lokasi acara dengan kapasitas fleksibel, area parkir luas, ruang rias, dan fasilitas sound system dasar.',
            'harga' => [5_000_000, 80_000_000],
        ],
    ];

    private const LOKASI = [
        'Jakarta Selatan', 'Jakarta Pusat', 'Jakarta Barat', 'Bandung', 'Surabaya', 'Yogyakarta',
        'Semarang', 'Malang', 'Bogor', 'Depok', 'Tangerang', 'Bekasi', 'Solo', 'Denpasar', 'Medan', 'Makassar',
    ];

    private const PEMILIK = [
        'Andi', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fajar', 'Gita', 'Hendra', 'Indah', 'Joko',
        'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Rizki', 'Sari', 'Taufik', 'Wulan',
    ];

    private const MARGA = ['Pratama', 'Wijaya', 'Saputra', 'Lestari', 'Nugroho', 'Hidayat', 'Kusuma', 'Santoso'];

    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $kategori = KategoriLayanan::whereIn('nama_kategori', array_keys(self::DATA))
            ->pluck('id_kategori', 'nama_kategori');

        mt_srand(2402); // deterministik agar hasil seeder selalu sama
        $password = Hash::make('password123');
        $namaKategori = array_keys(self::DATA);
        $dipakai = [];

        DB::transaction(function () use ($kategori, $password, $namaKategori, &$dipakai): void {
            for ($i = 1; $i <= self::JUMLAH; $i++) {
                $kat = $namaKategori[($i - 1) % count($namaKategori)];
                $data = self::DATA[$kat];

                do {
                    $namaUsaha = $data['nama'][mt_rand(0, 4)].' '.$data['akhiran'][mt_rand(0, 7)];
                } while (isset($dipakai[$namaUsaha]));
                $dipakai[$namaUsaha] = true;

                $lokasi = self::LOKASI[mt_rand(0, count(self::LOKASI) - 1)];
                [$min, $max] = $data['harga'];
                $harga = (int) (round(mt_rand($min, $max) / 250_000) * 250_000);
                $pemilik = self::PEMILIK[mt_rand(0, count(self::PEMILIK) - 1)].' '.self::MARGA[mt_rand(0, count(self::MARGA) - 1)];
                $email = sprintf('vendor%03d@dummy.kolabora.test', $i);

                $user = User::firstOrCreate(['email' => $email], [
                    'nama' => $pemilik,
                    'password_hash' => $password,
                    'no_hp' => '08'.mt_rand(11, 99).str_pad((string) mt_rand(0, 99_999_999), 8, '0', STR_PAD_LEFT),
                    'role' => User::ROLE_VENDOR,
                    'status_aktif' => true,
                ]); // cast 'hashed' tidak meng-hash ulang nilai yang sudah ter-hash

                Vendor::updateOrCreate(['id_user' => $user->id_user, 'nama_usaha' => $namaUsaha], [
                    'id_kategori' => $kategori[$kat],
                    'deskripsi_usaha' => $namaUsaha.' melayani area '.$lokasi.' dan sekitarnya. '.$data['deskripsi'],
                    'lokasi_layanan' => $lokasi,
                    'kisaran_harga' => $harga,
                    'status_verifikasi' => Vendor::TERVERIFIKASI,
                ]);
            }
        });

        $this->command?->info(self::JUMLAH.' vendor dummy terverifikasi siap di katalog (kata sandi: password123).');
    }
}
