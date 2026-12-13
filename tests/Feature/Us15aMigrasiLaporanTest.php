<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * US-15 (migration) — tabel laporan dan model Laporan.
 */
class Us15aMigrasiLaporanTest extends KolaboraTestCase
{
    private function laporan(array $data): Laporan
    {
        return Laporan::create(array_merge(['alasan' => 'Penipuan', 'deskripsi' => 'Uji.'], $data));
    }

    public function test_tabel_laporan_memiliki_kolom_sesuai_rancangan(): void
    {
        $this->assertTrue(Schema::hasTable('laporan'));
        $this->assertEqualsCanonicalizing(
            ['id_laporan', 'id_pelapor', 'id_vendor', 'jenis_target', 'id_target', 'alasan', 'deskripsi', 'bukti_path',
                'status', 'catatan_admin', 'id_admin', 'created_at', 'updated_at'],
            Schema::getColumnListing('laporan'),
        );
    }

    public function test_status_awal_baru_dan_label_tampilan(): void
    {
        $vendor = $this->buatVendor();
        $laporan = $this->laporan(['id_pelapor' => $this->buatPelanggan()->id_user, 'id_vendor' => $vendor->id_vendor,
            'jenis_target' => 'profil', 'id_target' => $vendor->id_vendor])->fresh();

        $this->assertSame(Laporan::BARU, $laporan->status);
        $this->assertSame('Baru', $laporan->status_label);
        $this->assertSame('Profil vendor', $laporan->target_label);
        $this->assertSame(['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'], Laporan::STATUS_LABEL);
    }

    public function test_relasi_pelapor_vendor_admin_dan_target(): void
    {
        $vendor = $this->buatVendor();
        $pelapor = $this->buatPelanggan();
        $admin = $this->buatAdmin();
        $portofolio = $vendor->portofolio()->create(['judul_proyek' => 'Pameran', 'media_url' => 'a.jpg', 'media_watermark_url' => 'b.jpg']);
        $ulasan = Ulasan::create(['id_vendor' => $vendor->id_vendor, 'id_pelanggan' => $this->buatPelanggan()->id_user, 'rating' => 4, 'komentar' => 'Cukup memuaskan.']);

        $profil = $this->laporan(['id_pelapor' => $pelapor->id_user, 'id_vendor' => $vendor->id_vendor, 'jenis_target' => 'profil', 'id_target' => $vendor->id_vendor, 'id_admin' => $admin->id_user]);
        $porto = $this->laporan(['id_pelapor' => $pelapor->id_user, 'id_vendor' => $vendor->id_vendor, 'jenis_target' => 'portofolio', 'id_target' => $portofolio->id_portofolio]);
        $rev = $this->laporan(['id_pelapor' => $pelapor->id_user, 'id_vendor' => $vendor->id_vendor, 'jenis_target' => 'ulasan', 'id_target' => $ulasan->id_ulasan]);

        $this->assertTrue($profil->pelapor->is($pelapor));
        $this->assertTrue($profil->admin->is($admin));
        $this->assertTrue($profil->target()->is($vendor));
        $this->assertTrue($porto->target()->is($portofolio));
        $this->assertTrue($rev->target()->is($ulasan));
        $this->assertSame(3, $vendor->laporan()->count());
    }

    public function test_laporan_ikut_terhapus_bersama_vendor_dan_pelapor_dikosongkan(): void
    {
        $vendor = $this->buatVendor();
        $lain = $this->buatVendor();
        $pelapor = $this->buatPelanggan();
        $this->laporan(['id_pelapor' => $pelapor->id_user, 'id_vendor' => $vendor->id_vendor, 'jenis_target' => 'profil', 'id_target' => $vendor->id_vendor]);
        $tetap = $this->laporan(['id_pelapor' => $pelapor->id_user, 'id_vendor' => $lain->id_vendor, 'jenis_target' => 'profil', 'id_target' => $lain->id_vendor]);

        $vendor->delete();
        $this->assertSame(0, Laporan::where('id_vendor', $vendor->id_vendor)->count());

        User::find($pelapor->id_user)->delete();
        $this->assertNull($tetap->fresh()->id_pelapor);
    }
}
