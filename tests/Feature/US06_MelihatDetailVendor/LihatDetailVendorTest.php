<?php

namespace Tests\Feature\US06_MelihatDetailVendor;

use App\Models\Vendor;
use Tests\Feature\KolaboraTestCase;

class LihatDetailVendorTest extends KolaboraTestCase
{
    public function test_detail_profil_vendor_terverifikasi_menampilkan_informasi_lengkap(): void
    {
        $vendor = $this->buatVendor([
            'nama_usaha' => 'Senja Dekor',
            'deskripsi_usaha' => 'Dekorasi acara pernikahan.',
            'lokasi_layanan' => 'Bandung',
            'kisaran_harga' => 9500000,
            'status_verifikasi' => Vendor::TERVERIFIKASI,
        ]);

        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertViewIs('customer.show')
            ->assertViewHas('activeTab', 'show')
            ->assertViewHas('vendor', fn (Vendor $detail): bool => $detail->is($vendor)
                && $detail->status_verifikasi === Vendor::TERVERIFIKASI
                && $detail->relationLoaded('kategori')
                && $detail->relationLoaded('user')
                && $detail->relationLoaded('portofolio'))
            ->assertSee('Senja Dekor')
            ->assertSee('Dekorasi')
            ->assertSee('Bandung')
            ->assertSee('Dekorasi acara pernikahan.')
            ->assertSee('Mulai Rp9.500.000');
    }

    public function test_detail_vendor_menunggu_ditolak_atau_tidak_ditemukan_mengembalikan_404(): void
    {
        $vendorMenunggu = $this->buatVendor(['status_verifikasi' => Vendor::MENUNGGU]);
        $vendorDitolak = $this->buatVendor(['status_verifikasi' => Vendor::DITOLAK]);

        $this->get(route('vendors.show', $vendorMenunggu))->assertNotFound();
        $this->get(route('vendors.show', $vendorDitolak))->assertNotFound();
        $this->get('/vendors/999999')->assertNotFound();
    }

    public function test_tab_portofolio_menampilkan_galeri_karya_vendor(): void
    {
        $vendor = $this->buatVendor();
        $portofolio = $vendor->portofolio()->create([
            'judul_proyek' => 'Wedding Garden',
            'deskripsi_proyek' => 'Dekorasi taman untuk acara pernikahan.',
            'media_url' => 'portofolio/asli.jpg',
            'media_watermark_url' => 'portofolio/watermark.jpg',
        ]);

        $this->get(route('vendors.portofolio', $vendor))
            ->assertOk()
            ->assertViewIs('customer.portofolio')
            ->assertViewHas('activeTab', 'portofolio')
            ->assertViewHas('vendor', fn (Vendor $detail): bool => $detail->portofolio
                ->contains(fn ($item): bool => $item->is($portofolio)))
            ->assertSee('Wedding Garden')
            ->assertSee('Dekorasi taman untuk acara pernikahan.');
    }

    public function test_tab_harga_menampilkan_rincian_harga_vendor(): void
    {
        $vendor = $this->buatVendor(['kisaran_harga' => 9500000]);

        $this->get(route('vendors.harga', $vendor))
            ->assertOk()
            ->assertViewIs('customer.harga')
            ->assertViewHas('activeTab', 'harga')
            ->assertViewHas('vendor', fn (Vendor $detail): bool => $detail->is($vendor)
                && $detail->kisaran_harga === '9500000.00')
            ->assertSee('Harga & detail layanan')
            ->assertSee('Mulai Rp9.500.000');
    }

    public function test_detail_menampilkan_kontak_whatsapp_vendor(): void
    {
        $vendor = $this->buatVendor();
        $vendor->user()->update(['no_hp' => '0812-3456-7890']);

        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertViewHas('vendor', fn (Vendor $detail): bool => $detail->kontak_url
                === 'https://wa.me/6281234567890')
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('Hubungi vendor');
    }
}
