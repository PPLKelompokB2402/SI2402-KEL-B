<?php

namespace Tests\Feature;

use App\Models\Vendor;

/**
 * PBI-08 — administrator memperbarui status verifikasi vendor.
 */
class Us08StatusVerifikasiTest extends KolaboraTestCase
{
    public function test_vendor_hanya_dapat_diverifikasi_jika_ktp_dan_nib_sudah_valid(): void
    {
        $admin = $this->buatAdmin();
        $vendor = $this->buatVendor(['status_verifikasi' => Vendor::MENUNGGU]);
        $verifikasi = fn () => $this->sebagaiAdmin($admin)->from(route('admin.verifikasi'))
            ->patch(route('admin.vendors.status', $vendor), ['status_verifikasi' => 'terverifikasi']);
        $belumLengkap = 'Vendor baru dapat diverifikasi jika dokumen KTP dan NIB/SIUP sudah diunggah dan tidak ada yang ditolak.';

        // Belum ada dokumen: tombol tampak nonaktif, bila diklik muncul pesan error dan vendor tetap di antrean.
        $this->sebagaiAdmin($admin)->get(route('admin.verifikasi'))->assertSee('Dokumen belum lengkap')->assertSee('aria-disabled="true"', false);
        $verifikasi()->assertRedirect(route('admin.verifikasi'))->assertSessionHasErrors(['status_verifikasi' => $belumLengkap]);
        $this->sebagaiAdmin($admin)->get(route('admin.verifikasi'))->assertSee($belumLengkap)->assertSee($vendor->nama_usaha);

        // KTP diunggah, NIB ditolak: pesan yang sama.
        $ktp = $vendor->dokumenLegalitas()->create(['jenis_dokumen' => 'KTP', 'no_dokumen' => '1', 'media_url' => 'legalitas/a.pdf']);
        $nib = $vendor->dokumenLegalitas()->create(['jenis_dokumen' => 'NIB', 'no_dokumen' => '2', 'media_url' => 'legalitas/b.pdf', 'status_verifikasi' => 'ditolak', 'catatan_admin' => 'Buram']);
        $verifikasi()->assertSessionHasErrors(['status_verifikasi' => $belumLengkap]);

        // KTP dan NIB diunggah tetapi belum ditandai Valid.
        $nib->update(['status_verifikasi' => 'menunggu', 'catatan_admin' => null]);
        $this->sebagaiAdmin($admin)->get(route('admin.verifikasi'))->assertSee('Dokumen belum divalidasi');
        $verifikasi()->assertSessionHasErrors(['status_verifikasi' => 'Dokumen KTP dan NIB/SIUP belum ditandai Valid. Periksa dokumen di halaman detail vendor terlebih dahulu.']);
        $this->assertSame(Vendor::MENUNGGU, $vendor->fresh()->status_verifikasi);

        // KTP dan NIB valid: tombol aktif dan vendor bisa diverifikasi.
        $ktp->update(['status_verifikasi' => 'valid']);
        $nib->update(['status_verifikasi' => 'valid']);
        $this->sebagaiAdmin($admin)->get(route('admin.verifikasi'))->assertSee('Dokumen valid')->assertDontSee('aria-disabled="true"', false);
        $verifikasi()->assertSessionHasNoErrors()->assertRedirect(route('admin.verifikasi'));
        $this->assertSame(Vendor::TERVERIFIKASI, $vendor->fresh()->status_verifikasi);

        // Vendor yang terverifikasi langsung tampil di katalog.
        auth('web')->logout();
        $this->get('/')->assertSee($vendor->nama_usaha);
    }

    public function test_admin_menolak_vendor(): void
    {
        $admin = $this->buatAdmin();
        $vendor = $this->buatVendor(['status_verifikasi' => Vendor::MENUNGGU]);

        $this->sebagaiAdmin($admin)->patch(route('admin.vendors.status', $vendor), ['status_verifikasi' => 'ditolak'])->assertRedirect();
        $this->assertSame(Vendor::DITOLAK, $vendor->fresh()->status_verifikasi);
        $this->actingAs($vendor->user, 'web')->get('/vendor/usaha')->assertSee('Ditolak');
    }
}
