<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Ulasan;

/**
 * US-15 (frontend) — tombol Laporkan, konfirmasi ke pelapor, dan halaman daftar laporan admin.
 */
class Us15cLaporanFrontendTest extends KolaboraTestCase
{
    private function dataLaporan(string $jenis, int $id, array $lain = []): array
    {
        return array_merge(['jenis_target' => $jenis, 'id_target' => $id, 'alasan' => 'Penipuan', 'deskripsi' => 'Vendor meminta transfer di luar platform.'], $lain);
    }

    public function test_ac01_tombol_laporkan_ada_di_profil_portofolio_dan_ulasan(): void
    {
        $vendor = $this->buatVendor();
        $portofolio = $vendor->portofolio()->create(['judul_proyek' => 'Wedding Garden', 'media_url' => 'a.jpg', 'media_watermark_url' => 'b.jpg']);
        $ulasan = Ulasan::create(['id_vendor' => $vendor->id_vendor, 'id_pelanggan' => $this->buatPelanggan()->id_user, 'rating' => 5, 'komentar' => 'Sangat memuaskan sekali.']);
        $this->actingAs($this->buatPelanggan());

        $this->get("/vendors/{$vendor->id_vendor}")->assertSee('Laporkan profil')
            ->assertSee('name="jenis_target" value="profil"', false);
        $this->get("/vendors/{$vendor->id_vendor}/portofolio")->assertSee('Laporkan portofolio')
            ->assertSee('name="id_target" value="'.$portofolio->id_portofolio.'"', false);
        $this->get("/vendors/{$vendor->id_vendor}/ulasan")->assertSee('Laporkan ulasan')
            ->assertSee('name="id_target" value="'.$ulasan->id_ulasan.'"', false);
    }

    public function test_ac02_form_berisi_pilihan_alasan_deskripsi_dan_bukti(): void
    {
        $vendor = $this->buatVendor();

        $respons = $this->actingAs($this->buatPelanggan())->get("/vendors/{$vendor->id_vendor}")
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="deskripsi"', false)
            ->assertSee('name="bukti"', false);
        foreach (Laporan::ALASAN as $alasan) {
            $respons->assertSee('<option value="'.$alasan.'"', false);
        }
    }

    public function test_tamu_dan_pemilik_usaha_melihat_pesan_bukan_form(): void
    {
        $vendor = $this->buatVendor();

        $this->get("/vendors/{$vendor->id_vendor}")->assertSee('Masuk sebagai pelanggan atau vendor untuk mengirim laporan.')
            ->assertDontSee('action="'.route('laporan.store').'"', false);
        $this->actingAs($vendor->user)->get("/vendors/{$vendor->id_vendor}")
            ->assertSee('Anda tidak dapat melaporkan konten milik usaha Anda sendiri.');
    }

    public function test_ac05_konfirmasi_terkirim_tampil_kepada_pelapor(): void
    {
        $vendor = $this->buatVendor();

        $this->actingAs($this->buatPelanggan())->from("/vendors/{$vendor->id_vendor}")
            ->followingRedirects()
            ->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor))
            ->assertOk()
            ->assertSee('Laporan berhasil terkirim dan akan ditinjau administrator.');
    }

    public function test_ac03_laporan_masuk_daftar_admin_dengan_status_baru(): void
    {
        $vendor = $this->buatVendor(['nama_usaha' => 'Vendor Mencurigakan']);
        $this->actingAs($this->buatPelanggan())->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor));

        $this->sebagaiAdmin($this->buatAdmin())->get('/admin')->assertSee(route('admin.laporan'), false);
        $this->get('/admin/laporan')->assertOk()
            ->assertSee('Profil vendor — Vendor Mencurigakan')
            ->assertSee('Penipuan')
            ->assertSee('Vendor meminta transfer di luar platform.')
            ->assertSee('<span class="status-tag baru">Baru</span>', false);
        $this->get('/admin/laporan?status=selesai')->assertSee('Belum ada laporan dengan status Selesai.');
    }

    public function test_ac04_admin_meninjau_lalu_mengubah_status_dari_halaman_daftar(): void
    {
        $vendor = $this->buatVendor();
        $this->actingAs($this->buatPelanggan())->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor));
        $laporan = Laporan::firstOrFail();

        $this->sebagaiAdmin($this->buatAdmin())->get('/admin/laporan')
            ->assertSee('action="'.route('admin.laporan.update', $laporan).'"', false)
            ->assertSee('<option value="diproses"', false);

        $this->from('/admin/laporan')->patch("/admin/laporan/{$laporan->id_laporan}", ['status' => 'diproses', 'catatan_admin' => 'Sedang dicek.'])
            ->assertRedirect('/admin/laporan');
        $this->get('/admin/laporan')
            ->assertSee("Status laporan #{$laporan->id_laporan} diubah menjadi Diproses.")
            ->assertSee('<span class="status-tag diproses">Diproses</span>', false)
            ->assertSee('value="Sedang dicek."', false);
        $this->get('/admin/laporan?status=diproses')->assertSee('Profil vendor — '.$vendor->nama_usaha);
    }

    public function test_daftar_laporan_hanya_untuk_admin(): void
    {
        $this->get('/admin/laporan')->assertRedirect('/admin/login');
        $this->actingAs($this->buatPelanggan(), 'web')->get('/admin/laporan')->assertRedirect('/admin/login');
    }
}
