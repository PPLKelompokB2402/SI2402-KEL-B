<?php

namespace Tests\Feature;

use App\Models\Laporan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * US-15 (backend) — menyimpan laporan, validasi, perubahan status oleh admin, dan akses bukti.
 */
class Us15bLaporanBackendTest extends KolaboraTestCase
{
    private function dataLaporan(string $jenis, int $id, array $lain = []): array
    {
        return array_merge(['jenis_target' => $jenis, 'id_target' => $id, 'alasan' => 'Penipuan', 'deskripsi' => 'Vendor meminta transfer di luar platform.'], $lain);
    }

    public function test_ac02_ac03_laporan_tersimpan_dengan_alasan_bukti_dan_status_baru(): void
    {
        $vendor = $this->buatVendor();
        $portofolio = $vendor->portofolio()->create(['judul_proyek' => 'Pameran', 'media_url' => 'a.jpg', 'media_watermark_url' => 'b.jpg']);
        $pelapor = $this->buatPelanggan();

        $this->actingAs($pelapor)->from("/vendors/{$vendor->id_vendor}/portofolio")->post('/laporan', [
            'jenis_target' => 'portofolio', 'id_target' => $portofolio->id_portofolio,
            'alasan' => 'Portofolio bukan karya sendiri', 'deskripsi' => '',
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect("/vendors/{$vendor->id_vendor}/portofolio")
            ->assertSessionHas('status', 'Laporan berhasil terkirim dan akan ditinjau administrator. Terima kasih telah membantu menjaga KolaboraEO.');

        $laporan = Laporan::firstOrFail();
        $this->assertSame([$pelapor->id_user, $vendor->id_vendor, 'portofolio', 'Portofolio bukan karya sendiri', Laporan::BARU],
            [$laporan->id_pelapor, $laporan->id_vendor, $laporan->jenis_target, $laporan->alasan, $laporan->status]);
        Storage::disk('local')->assertExists($laporan->bukti_path);

        // Vendor juga termasuk pengguna yang dapat melapor.
        $this->actingAs($this->buatVendor()->user)->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor))->assertSessionHasNoErrors();
        $this->assertSame(2, Laporan::count());
    }

    public function test_tamu_tidak_bisa_mengirim_laporan(): void
    {
        $vendor = $this->buatVendor();

        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor))->assertRedirect('/login');
        $this->assertSame(0, Laporan::count());
    }

    public function test_ac02_validasi_alasan_dan_deskripsi_atau_bukti(): void
    {
        $vendor = $this->buatVendor();
        $this->actingAs($this->buatPelanggan());

        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor, ['alasan' => '']))->assertSessionHasErrors(['alasan' => 'Pilih alasan laporan.']);
        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor, ['alasan' => 'Tidak suka']))->assertSessionHasErrors('alasan');
        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor, ['deskripsi' => '']))
            ->assertSessionHasErrors(['deskripsi' => 'Isi deskripsi atau lampirkan bukti pendukung.']);
        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor, ['bukti' => UploadedFile::fake()->create('virus.exe', 10)]))
            ->assertSessionHasErrors(['bukti' => 'Bukti harus berupa gambar JPG/PNG atau PDF.']);
        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor, ['bukti' => UploadedFile::fake()->create('besar.pdf', 5000, 'application/pdf')]))
            ->assertSessionHasErrors(['bukti' => 'Ukuran bukti maksimal 4 MB.']);
        $this->post('/laporan', $this->dataLaporan('lainnya', $vendor->id_vendor))->assertSessionHasErrors('jenis_target');
        $this->post('/laporan', $this->dataLaporan('ulasan', 999))->assertNotFound();
        $this->assertSame(0, Laporan::count());
    }

    public function test_laporan_ganda_dan_laporan_konten_sendiri_ditolak(): void
    {
        $vendor = $this->buatVendor();
        $this->actingAs($this->buatPelanggan());

        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor))->assertSessionHasNoErrors();
        $this->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor))
            ->assertSessionHasErrors(['laporan' => 'Anda sudah melaporkan konten ini dan laporan masih ditinjau administrator.']);

        $this->actingAs($vendor->user)->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor))
            ->assertSessionHasErrors(['laporan' => 'Anda tidak dapat melaporkan konten milik usaha Anda sendiri.']);
        $this->assertSame(1, Laporan::count());
    }

    public function test_ac04_admin_mengubah_status_laporan_dan_membuka_bukti(): void
    {
        $vendor = $this->buatVendor();
        $this->actingAs($this->buatPelanggan())->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor, [
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
        ]));
        $laporan = Laporan::firstOrFail();
        $admin = $this->buatAdmin();

        $this->sebagaiAdmin($admin)->get("/admin/laporan/{$laporan->id_laporan}/bukti")->assertOk();
        $this->patch("/admin/laporan/{$laporan->id_laporan}", ['status' => 'diproses', 'catatan_admin' => 'Menghubungi vendor.'])
            ->assertSessionHas('status', "Status laporan #{$laporan->id_laporan} diubah menjadi Diproses.");
        $this->assertSame(['diproses', 'Menghubungi vendor.', $admin->id_user], [$laporan->fresh()->status, $laporan->fresh()->catatan_admin, $laporan->fresh()->id_admin]);

        $this->patch("/admin/laporan/{$laporan->id_laporan}", ['status' => 'selesai'])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $laporan->fresh()->status);
        $this->patch("/admin/laporan/{$laporan->id_laporan}", ['status' => 'ditutup'])->assertSessionHasErrors('status');

        // Setelah laporan selesai, pengguna yang sama boleh melaporkan konten itu lagi.
        $this->actingAs(\App\Models\User::find($laporan->id_pelapor))->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor))->assertSessionHasNoErrors();
    }

    public function test_aksi_admin_laporan_hanya_untuk_admin(): void
    {
        $vendor = $this->buatVendor();
        $pelanggan = $this->buatPelanggan();
        $this->actingAs($pelanggan)->post('/laporan', $this->dataLaporan('profil', $vendor->id_vendor));
        $laporan = Laporan::firstOrFail();

        $this->patch("/admin/laporan/{$laporan->id_laporan}", ['status' => 'selesai'])->assertRedirect('/admin/login');
        $this->get("/admin/laporan/{$laporan->id_laporan}/bukti")->assertRedirect('/admin/login');
        $this->assertSame('baru', $laporan->fresh()->status);
    }
}
