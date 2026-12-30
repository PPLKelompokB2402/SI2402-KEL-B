<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DokumenLegalitas;
use App\Models\KalenderKetersediaan;
use App\Models\Laporan;
use App\Models\Portofolio;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Storage;

/**
 * US-18 — administrator menghapus permanen akun vendor yang melanggar atau menipu.
 */
class Us18HapusVendorTest extends KolaboraTestCase
{
    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->vendor = $this->buatVendor(['nama_usaha' => 'Vendor Penipu', 'lokasi_layanan' => 'Bandung']);
        $this->vendor->user->update(['nama' => 'Pemilik Penipu', 'email' => 'penipu@kolaboraeo.test']);
        $id = $this->vendor->id_vendor;

        Storage::disk('local')->put("portofolio/{$id}/asli/a.jpg", 'asli');
        Storage::disk('local')->put("portofolio/{$id}/watermark/a.jpg", 'wm');
        Storage::disk('local')->put("legalitas/{$id}/ktp.pdf", 'ktp');
        Storage::disk('local')->put('laporan/bukti.png', 'bukti');

        $this->vendor->portofolio()->create(['judul_proyek' => 'Palsu', 'media_url' => "portofolio/{$id}/asli/a.jpg", 'media_watermark_url' => "portofolio/{$id}/watermark/a.jpg"]);
        $this->vendor->dokumenLegalitas()->create(['jenis_dokumen' => 'KTP', 'no_dokumen' => '1', 'media_url' => "legalitas/{$id}/ktp.pdf"]);
        $this->vendor->kalender()->create(['tanggal' => now()->addDay()->toDateString(), 'status' => 'tersedia']);
        $pelanggan = $this->buatPelanggan();
        Ulasan::create(['id_vendor' => $id, 'id_pelanggan' => $pelanggan->id_user, 'rating' => 1, 'komentar' => 'Uang tidak kembali.']);
        Laporan::create(['id_pelapor' => $pelanggan->id_user, 'id_vendor' => $id, 'jenis_target' => 'profil', 'id_target' => $id,
            'alasan' => 'Penipuan', 'deskripsi' => 'Tidak datang.', 'bukti_path' => 'laporan/bukti.png']);
    }

    private function hapus(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->delete("/admin/vendor/{$this->vendor->id_user}", array_merge([
            'alasan' => 'Terbukti menipu pelanggan berdasarkan laporan.',
            'konfirmasi_email' => 'penipu@kolaboraeo.test',
        ], $data));
    }

    public function test_ac01_admin_melihat_halaman_konfirmasi_sebelum_menghapus(): void
    {
        $this->sebagaiAdmin($this->buatAdmin())->get('/admin/vendor')->assertOk()->assertSee('Pemilik Penipu')->assertSee('Hapus permanen');
        $this->get('/admin/vendor?q=Penipu')->assertSee('Vendor Penipu');
        $this->get("/admin/vendor/{$this->vendor->id_user}/hapus")->assertOk()
            ->assertSee('Hapus akun vendor')
            ->assertSee('1 portofolio beserta berkas foto')
            ->assertSee('1 dokumen legalitas beserta berkasnya')
            ->assertSee('1 ulasan pelanggan')
            ->assertSee('1 laporan pengguna terkait usaha ini');
    }

    public function test_ac01_penghapusan_butuh_alasan_dan_konfirmasi_email_yang_benar(): void
    {
        $this->sebagaiAdmin($this->buatAdmin());

        $this->hapus(['alasan' => ''])->assertSessionHasErrors(['alasan' => 'Tuliskan alasan penghapusan akun vendor.']);
        $this->hapus(['alasan' => 'Menipu'])->assertSessionHasErrors(['alasan' => 'Alasan penghapusan minimal 10 karakter.']);
        $this->hapus(['konfirmasi_email' => ''])->assertSessionHasErrors(['konfirmasi_email' => 'Ketik email vendor untuk mengonfirmasi penghapusan.']);
        $this->hapus(['konfirmasi_email' => 'salah@kolaboraeo.test'])
            ->assertSessionHasErrors(['konfirmasi_email' => 'Email konfirmasi tidak sesuai dengan email akun vendor.']);

        $this->assertNotNull($this->vendor->fresh());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_ac02_vendor_terhapus_hilang_dari_katalog_dan_tidak_bisa_login(): void
    {
        $this->get('/')->assertSee('Vendor Penipu');

        $this->sebagaiAdmin($this->buatAdmin())->hapus()->assertRedirect('/admin/vendor')
            ->assertSessionHas('status', 'Akun vendor Pemilik Penipu beserta 1 usaha telah dihapus permanen.');

        $this->assertNull(User::find($this->vendor->id_user));
        $this->get('/')->assertDontSee('Vendor Penipu');
        $this->get("/vendors/{$this->vendor->id_vendor}")->assertNotFound();
        $this->post('/login', ['email' => 'penipu@kolaboraeo.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_ac03_data_terkait_dan_berkasnya_ikut_dihapus(): void
    {
        $id = $this->vendor->id_vendor;
        $pelaporLain = $this->buatPelanggan();
        // Laporan yang dikirim vendor ini tentang vendor lain tetap disimpan (pelapor dikosongkan).
        $lain = $this->buatVendor();
        $laporanDariVendor = Laporan::create(['id_pelapor' => $this->vendor->id_user, 'id_vendor' => $lain->id_vendor, 'jenis_target' => 'profil',
            'id_target' => $lain->id_vendor, 'alasan' => 'Lainnya', 'deskripsi' => 'Pesaing.']);

        $this->sebagaiAdmin($this->buatAdmin())->hapus();

        foreach ([Vendor::class, Portofolio::class, DokumenLegalitas::class, KalenderKetersediaan::class, Ulasan::class] as $model) {
            $this->assertSame(0, $model::where('id_vendor', $id)->count(), $model);
        }
        $this->assertSame(0, Laporan::where('id_vendor', $id)->count());
        $this->assertNull($laporanDariVendor->fresh()->id_pelapor);
        $this->assertNotNull(User::find($pelaporLain->id_user));

        Storage::disk('local')->assertMissing("portofolio/{$id}/asli/a.jpg");
        Storage::disk('local')->assertMissing("portofolio/{$id}/watermark/a.jpg");
        Storage::disk('local')->assertMissing("legalitas/{$id}/ktp.pdf");
        Storage::disk('local')->assertMissing('laporan/bukti.png');
    }

    public function test_ac04_penghapusan_tercatat_di_audit_log(): void
    {
        $admin = $this->buatAdmin();
        $this->sebagaiAdmin($admin)->hapus();

        $log = AuditLog::sole();
        $this->assertSame([$admin->id_user, 'vendor.dihapus', 'users', $this->vendor->id_user], [$log->id_admin, $log->aksi, $log->entitas, $log->id_entitas]);
        $this->assertSame('Menghapus permanen akun vendor Pemilik Penipu (penipu@kolaboraeo.test) beserta usaha: Vendor Penipu. Alasan: Terbukti menipu pelanggan berdasarkan laporan.', $log->keterangan);
        $this->sebagaiSuperAdmin($this->buatSuperAdmin())
            ->get('/super-admin/audit-log')
            ->assertSee('Akun vendor dihapus')
            ->assertSee('Pemilik Penipu');
    }

    public function test_ac05_fitur_hapus_vendor_hanya_untuk_administrator(): void
    {
        $this->get('/admin/vendor')->assertRedirect('/admin/login');
        $this->hapus()->assertRedirect('/admin/login');

        $this->actingAs($this->buatVendor()->user, 'web');
        $this->get("/admin/vendor/{$this->vendor->id_user}/hapus")->assertRedirect('/admin/login');
        $this->hapus()->assertRedirect('/admin/login');

        $this->sebagaiSuperAdmin($this->buatSuperAdmin());
        $this->hapus()->assertRedirect('/admin/login');

        $this->assertNotNull($this->vendor->fresh());
    }

    public function test_hanya_akun_vendor_yang_dapat_dihapus_lewat_fitur_ini(): void
    {
        $pelanggan = $this->buatPelanggan();
        $adminLain = $this->buatAdmin();

        $this->sebagaiAdmin($this->buatAdmin());
        $this->get("/admin/vendor/{$pelanggan->id_user}/hapus")->assertNotFound();
        $this->delete("/admin/vendor/{$adminLain->id_user}", ['alasan' => 'Alasan cukup panjang.', 'konfirmasi_email' => $adminLain->email])->assertNotFound();
        $this->assertNotNull($adminLain->fresh());
    }
}
