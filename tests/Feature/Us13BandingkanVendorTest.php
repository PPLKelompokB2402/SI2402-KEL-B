<?php

namespace Tests\Feature;

use App\Models\KategoriLayanan;
use App\Models\Vendor;

/**
 * US-13 — pelanggan membandingkan harga, spesifikasi, dan garansi antarvendor.
 */
class Us13BandingkanVendorTest extends KolaboraTestCase
{
    private function vendorLengkap(string $nama, int $harga, string $spesifikasi, string $garansi, string $lokasi): Vendor
    {
        return $this->buatVendor([
            'nama_usaha' => $nama, 'kisaran_harga' => $harga, 'lokasi_layanan' => $lokasi,
            'spesifikasi_layanan' => $spesifikasi, 'garansi' => $garansi,
        ]);
    }

    public function test_ac01_pilih_vendor_dari_katalog_dan_halaman_detail(): void
    {
        $a = $this->buatVendor(['nama_usaha' => 'Alpha Dekor']);
        $b = $this->buatVendor(['nama_usaha' => 'Beta Katering']);
        $this->actingAs($this->buatPelanggan());

        $this->get('/')->assertSee('Bandingkan');
        $this->from('/')->post("/vendors/{$a->id_vendor}/bandingkan")->assertRedirect('/')
            ->assertSessionHas('status', 'Alpha Dekor ditambahkan ke perbandingan (1/3).');
        $this->get('/')->assertSee('Bandingkan vendor terpilih (1)');

        $this->get("/vendors/{$b->id_vendor}")->assertSee('⇄ Bandingkan');
        $this->from("/vendors/{$b->id_vendor}")->post("/vendors/{$b->id_vendor}/bandingkan")->assertRedirect("/vendors/{$b->id_vendor}");
        $this->get("/vendors/{$b->id_vendor}")->assertSee('✓ Dibandingkan');

        $this->assertSame([$a->id_vendor, $b->id_vendor], session('bandingkan'));
    }

    public function test_ac01_maksimal_tiga_vendor(): void
    {
        [$a, $b, $c, $d] = [$this->buatVendor(), $this->buatVendor(), $this->buatVendor(), $this->buatVendor()];

        foreach ([$a, $b, $c] as $vendor) {
            $this->post("/vendors/{$vendor->id_vendor}/bandingkan")->assertSessionHasNoErrors();
        }
        $this->post("/vendors/{$d->id_vendor}/bandingkan")
            ->assertSessionHasErrors(['bandingkan' => 'Maksimal 3 vendor dapat dibandingkan sekaligus. Hapus salah satu vendor terlebih dahulu.']);
        $this->assertCount(3, session('bandingkan'));
        $this->get('/bandingkan')->assertDontSee('Tambah vendor (');
    }

    public function test_ac02_tabel_menampilkan_harga_spesifikasi_garansi_lokasi(): void
    {
        $a = $this->vendorLengkap('Alpha Dekor', 7500000, 'Pelaminan 6 meter, 3 kru', 'Revisi gratis 1x', 'Bandung');
        $b = $this->vendorLengkap('Beta Dekor', 9000000, 'Pelaminan 8 meter, 5 kru', 'Uang kembali 50%', 'Jakarta');

        $this->withSession(['bandingkan' => [$a->id_vendor, $b->id_vendor]])->get('/bandingkan')->assertOk()
            ->assertSeeInOrder(['Harga', 'Rp7.500.000', 'Rp9.000.000'])
            ->assertSeeInOrder(['Spesifikasi layanan', 'Pelaminan 6 meter, 3 kru', 'Pelaminan 8 meter, 5 kru'])
            ->assertSeeInOrder(['Garansi', 'Revisi gratis 1x', 'Uang kembali 50%'])
            ->assertSeeInOrder(['Lokasi', 'Bandung', 'Jakarta'])
            ->assertDontSee('Pilih minimal 2 vendor');
    }

    public function test_ac02_atribut_kosong_ditandai_belum_diisi(): void
    {
        $a = $this->buatVendor();
        $b = $this->buatVendor();

        $this->withSession(['bandingkan' => [$a->id_vendor, $b->id_vendor]])->get('/bandingkan')->assertSee('Belum diisi vendor');
    }

    public function test_ac03_tambah_dan_hapus_vendor_dari_halaman_perbandingan(): void
    {
        $a = $this->buatVendor(['nama_usaha' => 'Alpha']);
        $b = $this->buatVendor(['nama_usaha' => 'Beta']);
        $c = $this->buatVendor(['nama_usaha' => 'Gamma']);
        $this->withSession(['bandingkan' => [$a->id_vendor, $b->id_vendor]]);

        $this->get('/bandingkan')->assertSee('Tambah vendor (2/3)')->assertSee('Gamma');
        $this->from('/bandingkan')->post('/bandingkan', ['id_vendor' => $c->id_vendor])->assertRedirect('/bandingkan');
        $this->assertSame([$a->id_vendor, $b->id_vendor, $c->id_vendor], session('bandingkan'));

        $this->from('/bandingkan')->post("/vendors/{$b->id_vendor}/bandingkan")->assertSessionHas('status', 'Beta dihapus dari perbandingan.');
        $this->assertSame([$a->id_vendor, $c->id_vendor], session('bandingkan'));

        $this->post('/bandingkan', ['id_vendor' => ''])->assertSessionHasErrors(['id_vendor' => 'Pilih vendor yang ingin ditambahkan.']);
    }

    public function test_ac04_pesan_bila_vendor_kurang_dari_dua(): void
    {
        $a = $this->buatVendor(['nama_usaha' => 'Alpha']);

        $this->get('/bandingkan')->assertOk()->assertSee('Pilih minimal 2 vendor untuk dibandingkan')->assertDontSee('comparison-table', false);
        $this->withSession(['bandingkan' => [$a->id_vendor]])->get('/bandingkan')
            ->assertSee('Pilih minimal 2 vendor untuk dibandingkan. Saat ini 1 vendor dipilih.')
            ->assertSee('Alpha')->assertDontSee('comparison-table', false);
    }

    public function test_vendor_belum_terverifikasi_tidak_bisa_dibandingkan(): void
    {
        $a = $this->buatVendor();
        $menunggu = $this->buatVendor(['status_verifikasi' => Vendor::MENUNGGU]);

        $this->post("/vendors/{$menunggu->id_vendor}/bandingkan")->assertNotFound();
        $this->post('/bandingkan', ['id_vendor' => $menunggu->id_vendor])->assertSessionHasErrors('id_vendor');

        // Vendor yang statusnya berubah setelah dipilih otomatis keluar dari daftar.
        $b = $this->buatVendor();
        $this->withSession(['bandingkan' => [$a->id_vendor, $b->id_vendor]]);
        $b->update(['status_verifikasi' => Vendor::DITOLAK]);
        $this->get('/bandingkan')->assertSee('Pilih minimal 2 vendor');
        $this->assertSame([$a->id_vendor], session('bandingkan'));
    }

    public function test_ac05_vendor_mengisi_garansi_dan_spesifikasi_di_profil_usaha(): void
    {
        $vendor = $this->buatVendor();

        $this->actingAs($vendor->user)->get("/vendor/profil?vendor={$vendor->id_vendor}")
            ->assertSee('name="spesifikasi_layanan"', false)->assertSee('name="garansi"', false);

        $this->put("/vendor/usaha/{$vendor->id_vendor}", [
            'nama_usaha' => $vendor->nama_usaha, 'id_kategori' => KategoriLayanan::first()->id_kategori,
            'deskripsi_usaha' => 'Deskripsi', 'lokasi_layanan' => 'Bandung', 'kisaran_harga' => 5000000, 'no_hp' => '081234567890',
            'spesifikasi_layanan' => 'Paket 300 porsi, 4 menu', 'garansi' => 'Penggantian menu bila tidak sesuai',
        ])->assertSessionHasNoErrors();

        $vendor->refresh();
        $this->assertSame('Paket 300 porsi, 4 menu', $vendor->spesifikasi_layanan);
        $this->assertSame('Penggantian menu bila tidak sesuai', $vendor->garansi);

        $this->put("/vendor/usaha/{$vendor->id_vendor}", [
            'nama_usaha' => $vendor->nama_usaha, 'id_kategori' => KategoriLayanan::first()->id_kategori,
            'deskripsi_usaha' => 'Deskripsi', 'lokasi_layanan' => 'Bandung', 'kisaran_harga' => 5000000, 'no_hp' => '081234567890',
            'garansi' => str_repeat('a', 256),
        ])->assertSessionHasErrors('garansi');
    }
}
