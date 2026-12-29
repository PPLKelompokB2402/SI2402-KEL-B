<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Vendor;

/**
 * US-17 — dashboard statistik platform dan akun berisiko untuk administrator.
 */
class Us17DashboardStatistikTest extends KolaboraTestCase
{
    private function laporkan(Vendor $vendor, int $jumlah, string $status = Laporan::BARU): void
    {
        for ($i = 0; $i < $jumlah; $i++) {
            Laporan::create([
                'id_pelapor' => $this->buatPelanggan()->id_user, 'id_vendor' => $vendor->id_vendor,
                'jenis_target' => 'profil', 'id_target' => $vendor->id_vendor, 'alasan' => 'Penipuan',
                'deskripsi' => 'Laporan uji.', 'status' => $status,
            ]);
        }
    }

    public function test_ac01_jumlah_vendor_terdaftar_terverifikasi_dan_menunggu(): void
    {
        foreach ([Vendor::TERVERIFIKASI, Vendor::TERVERIFIKASI, Vendor::TERVERIFIKASI, Vendor::MENUNGGU, Vendor::MENUNGGU, Vendor::DITOLAK] as $status) {
            $this->buatVendor(['status_verifikasi' => $status]);
        }

        $this->sebagaiAdmin($this->buatAdmin())->get('/admin')->assertOk()
            ->assertSeeInOrder(['<strong>6</strong><span>Vendor terdaftar</span>', '<strong>3</strong><span>Vendor terverifikasi</span>', '<strong>2</strong><span>Menunggu verifikasi</span>'], false)
            ->assertSee('50%');
    }

    public function test_ac02_persebaran_vendor_per_wilayah(): void
    {
        $this->buatVendor(['lokasi_layanan' => 'Bandung']);
        $this->buatVendor(['lokasi_layanan' => ' bandung ', 'status_verifikasi' => Vendor::MENUNGGU]);
        $this->buatVendor(['lokasi_layanan' => 'BANDUNG']);
        $this->buatVendor(['lokasi_layanan' => 'Jakarta']);

        $this->sebagaiAdmin($this->buatAdmin())->get('/admin')
            ->assertSee('Persebaran vendor per wilayah')
            ->assertSeeInOrder(['<strong>Bandung</strong><small>2 terverifikasi</small>', 'Bandung: 3 vendor', '<strong>Jakarta</strong><small>1 terverifikasi</small>', 'Jakarta: 1 vendor'], false);
    }

    public function test_ac02_wilayah_di_luar_tujuh_teratas_digabung_menjadi_lainnya(): void
    {
        foreach (range(1, 10) as $i) {
            $this->buatVendor(['lokasi_layanan' => "Kota {$i}"]);
        }

        $this->sebagaiAdmin($this->buatAdmin())->get('/admin')->assertSee('Lainnya (3 wilayah)')->assertSee('Lainnya (3 wilayah): 3 vendor');
    }

    public function test_ac03_daftar_akun_berisiko_dari_laporan_pengguna(): void
    {
        $berisiko = $this->buatVendor(['nama_usaha' => 'Vendor Bermasalah']);
        $sedikit = $this->buatVendor(['nama_usaha' => 'Vendor Aman']);
        $this->laporkan($berisiko, 3);
        $this->laporkan($berisiko, 1, Laporan::SELESAI);
        $this->laporkan($sedikit, 2);

        $this->sebagaiAdmin($this->buatAdmin())->get('/admin')
            ->assertSee('Akun berisiko')
            ->assertSee('Vendor Bermasalah')
            ->assertSee('title="3 belum selesai ditangani">4 laporan', false)
            ->assertDontSee('Vendor Aman');
    }

    public function test_ac04_data_mencerminkan_kondisi_terbaru(): void
    {
        $admin = $this->buatAdmin();
        $vendor = $this->buatVendor(['status_verifikasi' => Vendor::MENUNGGU]);
        $this->sebagaiAdmin($admin)->get('/admin')->assertSee('<strong>0</strong><span>Vendor terverifikasi</span>', false);

        $vendor->update(['status_verifikasi' => Vendor::TERVERIFIKASI]);
        $this->buatVendor();
        $this->get('/admin')
            ->assertSee('<strong>2</strong><span>Vendor terdaftar</span>', false)
            ->assertSee('<strong>2</strong><span>Vendor terverifikasi</span>', false)
            ->assertSee('Data per '.now()->format('d M Y'));
    }

    public function test_ac05_dashboard_hanya_untuk_administrator(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($this->buatVendor()->user, 'web')->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($this->buatPelanggan(), 'web')->get('/admin')->assertRedirect('/admin/login');
        $this->sebagaiSuperAdmin($this->buatSuperAdmin())->get('/admin')->assertRedirect('/admin/login');

        $nonaktif = $this->buatAdmin();
        $nonaktif->update(['status_aktif' => false]);
        $this->sebagaiAdmin($nonaktif)->get('/admin')->assertForbidden();
    }
}
