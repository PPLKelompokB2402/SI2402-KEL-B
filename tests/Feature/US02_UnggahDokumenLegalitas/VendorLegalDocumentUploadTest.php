<?php

namespace Tests\Feature\US02_UnggahDokumenLegalitas;

use App\Models\DokumenLegalitas;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\KolaboraTestCase;

/**
 * White Box Testing — US-2: Unggah Dokumen Legalitas Vendor
 *
 * User Story: Sebagai Vendor, saya ingin mengunggah KTP/NIB/SIUP agar profil
 * usaha saya dapat diverifikasi dan diaktifkan.
 *
 * Class ini meng-extend KolaboraTestCase yang menyediakan:
 * - RefreshDatabase  → SQLite :memory: terisolasi per test
 * - Storage::fake('local') → storage palsu, tidak menyentuh disk nyata
 * - DatabaseSeeder   → kategori layanan tersedia
 */
class VendorLegalDocumentUploadTest extends KolaboraTestCase
{
    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    private function buatVendorMenunggu(array $attr = []): Vendor
    {
        return $this->buatVendor(array_merge(['status_verifikasi' => Vendor::MENUNGGU], $attr));
    }

    private function unggah(User $user, Vendor $vendor, array $data): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user, 'web')
            ->post(route('vendor.legalitas.unggah', $vendor), $data);
    }

    private function filePdf(string $nama = 'dokumen.pdf', int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $kb, 'application/pdf');
    }

    // =========================================================================
    // TC-01 — AC-01
    // Vendor mengunggah KTP dan NIB lengkap dengan nomor dokumen.
    // Cabang: validate(required), updateOrCreate, store(disk local),
    //         authorizeOwner(abort_unless 403)
    // =========================================================================
    public function test_tc01_vendor_mengunggah_dokumen_dengan_nomor_dokumen(): void
    {
        $vendor = $this->buatVendorMenunggu();
        $user   = $vendor->user;

        // Unggah KTP → tersimpan di DB dan storage legalitas/{id_vendor}/
        $this->unggah($user, $vendor, [
            'jenis_dokumen' => 'KTP',
            'no_dokumen'    => '3201012345678901',
            'berkas'        => $this->filePdf('ktp.pdf'),
        ])->assertSessionHasNoErrors()
          ->assertRedirect('/vendor/profil?vendor='.$vendor->id_vendor);

        $this->assertDatabaseHas('dokumen_legalitas', [
            'id_vendor'     => $vendor->id_vendor,
            'jenis_dokumen' => 'KTP',
            'no_dokumen'    => '3201012345678901',
        ]);
        $dok = DokumenLegalitas::firstOrFail();
        $this->assertStringStartsWith("legalitas/{$vendor->id_vendor}/", $dok->media_url);
        Storage::disk('local')->assertExists($dok->media_url);

        // Unggah NIB → baris kedua tersimpan
        $this->unggah($user, $vendor, [
            'jenis_dokumen' => 'NIB',
            'no_dokumen'    => '1234567890123',
            'berkas'        => $this->filePdf('nib.pdf'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('dokumen_legalitas', [
            'id_vendor'     => $vendor->id_vendor,
            'jenis_dokumen' => 'NIB',
            'no_dokumen'    => '1234567890123',
        ]);

        // Nomor dokumen kosong → ditolak
        $this->unggah($user, $vendor, [
            'jenis_dokumen' => 'SIUP',
            'no_dokumen'    => '',
            'berkas'        => $this->filePdf(),
        ])->assertSessionHasErrors('no_dokumen');

        // Vendor lain tidak bisa unggah ke usaha milik orang lain → 403
        $userLain = User::factory()->role('vendor')->create();
        $this->actingAs($userLain, 'web')
            ->post(route('vendor.legalitas.unggah', $vendor), [
                'jenis_dokumen' => 'KTP',
                'no_dokumen'    => '9999',
                'berkas'        => $this->filePdf(),
            ])->assertForbidden();
    }

    // =========================================================================
    // TC-02 — AC-02
    // Hanya PDF/JPG/PNG ≤ 4096 KB yang diterima.
    // Cabang: rule mimes:pdf,jpg,jpeg,png, rule max:4096
    // =========================================================================
    public function test_tc02_validasi_format_dan_ukuran_berkas(): void
    {
        $vendor = $this->buatVendorMenunggu();

        // .exe → ditolak
        $this->unggah($vendor->user, $vendor, [
            'jenis_dokumen' => 'KTP', 'no_dokumen' => '1',
            'berkas' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
        ])->assertSessionHasErrors('berkas');

        // .docx → ditolak
        $this->unggah($vendor->user, $vendor, [
            'jenis_dokumen' => 'NIB', 'no_dokumen' => '1',
            'berkas' => UploadedFile::fake()->create('dokumen.docx', 50,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHasErrors('berkas');

        // text/plain berekstensi .txt (file palsu bukan PDF) → ditolak
        $this->unggah($vendor->user, $vendor, [
            'jenis_dokumen' => 'KTP', 'no_dokumen' => '1',
            'berkas' => UploadedFile::fake()->create('ktp_palsu.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('berkas');

        // Semua yang ditolak tidak boleh tersimpan
        $this->assertSame(0, DokumenLegalitas::count());
        $this->assertEmpty(Storage::disk('local')->allFiles('legalitas'));

        // 4096 KB (batas atas valid) → diterima
        $this->unggah($vendor->user, $vendor, [
            'jenis_dokumen' => 'KTP', 'no_dokumen' => '1',
            'berkas' => $this->filePdf('ktp.pdf', 4096),
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, DokumenLegalitas::count());

        // 4097 KB (melebihi batas) → ditolak
        $vendor2 = $this->buatVendorMenunggu();
        $this->unggah($vendor2->user, $vendor2, [
            'jenis_dokumen' => 'NIB', 'no_dokumen' => '1',
            'berkas' => $this->filePdf('nib.pdf', 4097),
        ])->assertSessionHasErrors('berkas');
        $this->assertSame(1, DokumenLegalitas::count()); // tetap 1, tidak bertambah
    }

    // =========================================================================
    // TC-03 — AC-03
    // Setelah unggah: status "menunggu", catatan_admin & id_admin null,
    // status vendor kembali "menunggu", vendor muncul di antrean admin.
    // Cabang: updateOrCreate(MENUNGGU, null, null), $vendor->update(MENUNGGU),
    //         AdminController::verifikasi query Vendor::MENUNGGU
    // CATATAN: fitur audit_log belum diimplementasikan (tidak ada AuditLogger
    //          maupun migration tabel audit_log) → pengujian audit log di-skip.
    // =========================================================================
    public function test_tc03_status_menunggu_dan_muncul_di_antrean_verifikasi(): void
    {
        $admin  = $this->buatAdmin();
        $vendor = $this->buatVendor(['status_verifikasi' => Vendor::TERVERIFIKASI]);

        $this->unggah($vendor->user, $vendor, [
            'jenis_dokumen' => 'KTP',
            'no_dokumen'    => '321',
            'berkas'        => $this->filePdf(),
        ])->assertSessionHasNoErrors();

        // Status dokumen = menunggu, label = "Menunggu pemeriksaan"
        $dok = DokumenLegalitas::firstOrFail();
        $this->assertSame(DokumenLegalitas::MENUNGGU, $dok->status_verifikasi);
        $this->assertSame('Menunggu pemeriksaan', $dok->status_label);
        $this->assertNull($dok->catatan_admin);
        $this->assertNull($dok->id_admin);

        // Status vendor kembali ke menunggu
        $this->assertSame(Vendor::MENUNGGU, $vendor->fresh()->status_verifikasi);

        // Vendor muncul di antrean verifikasi admin
        $this->actingAs($admin, 'web')
            ->get(route('admin.verifikasi'))
            ->assertOk()
            ->assertSee($vendor->nama_usaha);

        // Unggah ulang setelah dokumen valid → reset catatan & id_admin
        $dok->update([
            'status_verifikasi' => DokumenLegalitas::VALID,
            'catatan_admin'     => 'Sudah diperiksa',
            'id_admin'          => $admin->id_user,
        ]);
        $this->unggah($vendor->user, $vendor, [
            'jenis_dokumen' => 'KTP',
            'no_dokumen'    => '999',
            'berkas'        => $this->filePdf('ktp-baru.pdf'),
        ])->assertSessionHasNoErrors();

        $dok->refresh();
        $this->assertSame(DokumenLegalitas::MENUNGGU, $dok->status_verifikasi);
        $this->assertNull($dok->catatan_admin);
        $this->assertNull($dok->id_admin);
    }

    // =========================================================================
    // TC-04 — AC-04
    // Unggah ulang jenis yang sama: id_legalitas tetap, berkas lama terhapus,
    // hanya ada satu baris + satu berkas.
    // Cabang: $lama = dokumenLegalitas()->where(...)->first(),
    //         updateOrCreate (upsert), Storage::delete($lama->media_url)
    // =========================================================================
    public function test_tc04_unggah_ulang_menggantikan_dokumen_lama(): void
    {
        $vendor = $this->buatVendorMenunggu();
        $user   = $vendor->user;

        // Unggah pertama
        $this->unggah($user, $vendor, [
            'jenis_dokumen' => 'KTP',
            'no_dokumen'    => 'NO-LAMA',
            'berkas'        => $this->filePdf('ktp-lama.pdf'),
        ])->assertSessionHasNoErrors();

        $idLama  = DokumenLegalitas::where('id_vendor', $vendor->id_vendor)->value('id_legalitas');
        $urlLama = DokumenLegalitas::where('id_vendor', $vendor->id_vendor)->value('media_url');

        // Unggah kedua (jenis sama)
        $this->unggah($user, $vendor, [
            'jenis_dokumen' => 'KTP',
            'no_dokumen'    => 'NO-BARU',
            'berkas'        => $this->filePdf('ktp-baru.pdf'),
        ])->assertSessionHasNoErrors();

        // Tetap 1 baris saja
        $this->assertSame(1, DokumenLegalitas::where('id_vendor', $vendor->id_vendor)->count());

        $dok = DokumenLegalitas::where('id_vendor', $vendor->id_vendor)->firstOrFail();

        // id_legalitas tidak berubah (upsert, bukan insert baru)
        $this->assertSame($idLama, $dok->id_legalitas);
        $this->assertSame('NO-BARU', $dok->no_dokumen);

        // Berkas lama terhapus, berkas baru ada
        Storage::disk('local')->assertMissing($urlLama);
        Storage::disk('local')->assertExists($dok->media_url);

        // Hanya 1 berkas di folder vendor ini
        $this->assertCount(1, Storage::disk('local')->allFiles("legalitas/{$vendor->id_vendor}"));
    }

    // =========================================================================
    // TC-05 — AC-05
    // Vendor melihat status dan catatan admin per dokumen.
    // Cabang: AdminController::periksaDokumen (update + requiredIf catatan),
    //         VendorPortalController::profil (load dokumenLegalitas),
    //         view vendor/profil.blade.php (status_label, catatan_admin)
    // =========================================================================
    public function test_tc05_vendor_melihat_status_dan_catatan_dokumen(): void
    {
        $admin  = $this->buatAdmin();
        $vendor = $this->buatVendorMenunggu();

        $ktp = $vendor->dokumenLegalitas()->create([
            'jenis_dokumen'    => 'KTP',
            'no_dokumen'       => 'KTP-001',
            'media_url'        => "legalitas/{$vendor->id_vendor}/ktp.pdf",
            'status_verifikasi' => DokumenLegalitas::MENUNGGU,
        ]);
        $nib = $vendor->dokumenLegalitas()->create([
            'jenis_dokumen'    => 'NIB',
            'no_dokumen'       => 'NIB-001',
            'media_url'        => "legalitas/{$vendor->id_vendor}/nib.pdf",
            'status_verifikasi' => DokumenLegalitas::MENUNGGU,
        ]);

        // Admin periksa KTP → valid
        $this->actingAs($admin, 'web')
            ->patch(route('admin.dokumen.periksa', $ktp), [
                'status_verifikasi' => DokumenLegalitas::VALID,
            ])->assertSessionHasNoErrors();

        // Admin periksa NIB → ditolak tanpa catatan dulu (harus gagal)
        $this->actingAs($admin, 'web')
            ->patch(route('admin.dokumen.periksa', $nib), [
                'status_verifikasi' => DokumenLegalitas::DITOLAK,
            ])->assertSessionHasErrors('catatan_admin');

        // Admin periksa NIB → ditolak dengan catatan (berhasil)
        $this->actingAs($admin, 'web')
            ->patch(route('admin.dokumen.periksa', $nib), [
                'status_verifikasi' => DokumenLegalitas::DITOLAK,
                'catatan_admin'     => 'Nomor NIB tidak terbaca',
            ])->assertSessionHasNoErrors();

        // Periksa database
        $this->assertSame(DokumenLegalitas::VALID,   $ktp->fresh()->status_verifikasi);
        $this->assertSame(DokumenLegalitas::DITOLAK, $nib->fresh()->status_verifikasi);
        $this->assertSame($admin->id_user,           $nib->fresh()->id_admin);

        // Halaman profil vendor menampilkan status + catatan
        $this->actingAs($vendor->user, 'web')
            ->get(route('vendor.profil', ['vendor' => $vendor->id_vendor]))
            ->assertOk()
            ->assertSee('Valid')
            ->assertSee('Ditolak')
            ->assertSee('Catatan admin: Nomor NIB tidak terbaca');
    }

    // =========================================================================
    // TC-06 — AC-06
    // Berkas privat: hanya pemilik dan admin aktif yang boleh akses.
    // Publik tidak melihat nomor dokumen / link /media/dokumen/.
    // Cabang: MediaController::dokumen → isPetugas() || owner,
    //         isPetugas() → status_aktif && role in [admin, super_admin],
    //         CatalogController::show → tidak load dokumenLegalitas
    // =========================================================================
    public function test_tc06_akses_berkas_dokumen_terbatas_dan_tidak_tampil_publik(): void
    {
        $admin    = $this->buatAdmin();
        $vendor   = $this->buatVendorMenunggu();
        $userLain = User::factory()->role('vendor')->create();
        $pelanggan = $this->buatPelanggan();

        Storage::disk('local')->put("legalitas/{$vendor->id_vendor}/ktp.pdf", 'isi-file');
        $dok = $vendor->dokumenLegalitas()->create([
            'jenis_dokumen'    => 'KTP',
            'no_dokumen'       => 'RAHASIA-9876543210',
            'media_url'        => "legalitas/{$vendor->id_vendor}/ktp.pdf",
            'status_verifikasi' => DokumenLegalitas::MENUNGGU,
        ]);

        // Pemilik → 200 OK
        $this->actingAs($vendor->user, 'web')
            ->get(route('media.dokumen', $dok))->assertOk();

        // Admin aktif → 200 OK
        $this->actingAs($admin, 'web')
            ->get(route('media.dokumen', $dok))->assertOk();

        // Tamu (tidak login) → 403
        auth('web')->logout();
        $this->get(route('media.dokumen', $dok))->assertForbidden();

        // Vendor lain → 403
        $this->actingAs($userLain, 'web')
            ->get(route('media.dokumen', $dok))->assertForbidden();

        // Pelanggan → 403
        $this->actingAs($pelanggan, 'web')
            ->get(route('media.dokumen', $dok))->assertForbidden();

        // Berkas ada di disk local (privat), tidak di disk public
        Storage::disk('local')->assertExists($dok->media_url);
        Storage::disk('public')->assertMissing($dok->media_url);

        // Halaman publik vendor tidak menampilkan nomor dokumen / link /media/dokumen/
        $vendor->update(['status_verifikasi' => Vendor::TERVERIFIKASI]);
        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertDontSee('RAHASIA-9876543210')
            ->assertDontSee('/media/dokumen/');
    }
}
