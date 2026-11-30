<?php

namespace Tests\Feature;

use App\Models\KalenderKetersediaan;
use Illuminate\Support\Carbon;

/**
 * US-12 — vendor memperbarui kalender ketersediaan.
 */
class Us12KalenderKetersediaanTest extends KolaboraTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-10 09:00'));
    }

    public function test_halaman_kalender_vendor_tampil(): void
    {
        $vendor = $this->buatVendor(['nama_usaha' => 'Senja Dekor']);

        $this->actingAs($vendor->user)->get('/vendor/kalender')
            ->assertOk()->assertSee('Kalender ketersediaan')->assertSee('Senja Dekor')->assertSee('November 2026');
    }

    public function test_ac01_vendor_menandai_tanggal_tersedia_dan_penuh(): void
    {
        $vendor = $this->buatVendor();

        $this->actingAs($vendor->user)->put("/vendor/usaha/{$vendor->id_vendor}/kalender", [
            'tanggal_mulai' => '2026-11-20', 'status' => 'penuh',
        ])->assertSessionHas('status', '1 tanggal ditandai Penuh.');

        $this->put("/vendor/usaha/{$vendor->id_vendor}/kalender", [
            'tanggal_mulai' => '2026-11-21', 'tanggal_selesai' => '2026-11-23', 'status' => 'tersedia',
        ])->assertSessionHas('status', '3 tanggal ditandai Tersedia.');

        $this->assertSame(
            ['2026-11-20' => 'penuh', '2026-11-21' => 'tersedia', '2026-11-22' => 'tersedia', '2026-11-23' => 'tersedia'],
            $vendor->kalender()->get()->mapWithKeys(fn ($k) => [$k->tanggal->toDateString() => $k->status])->all(),
        );

        // Tanggal yang sama dapat diubah statusnya, dan tandanya dapat dihapus.
        $this->put("/vendor/usaha/{$vendor->id_vendor}/kalender", ['tanggal_mulai' => '2026-11-20', 'status' => 'tersedia']);
        $this->assertSame('tersedia', $vendor->kalender()->whereDate('tanggal', '2026-11-20')->value('status'));
        $this->put("/vendor/usaha/{$vendor->id_vendor}/kalender", ['tanggal_mulai' => '2026-11-20', 'status' => 'hapus']);
        $this->assertSame(3, $vendor->kalender()->count());
    }

    public function test_ac01_validasi_tanggal_dan_status(): void
    {
        $vendor = $this->buatVendor();
        $url = "/vendor/usaha/{$vendor->id_vendor}/kalender";
        $this->actingAs($vendor->user);

        $this->put($url, ['tanggal_mulai' => '', 'status' => ''])->assertSessionHasErrors(['tanggal_mulai', 'status']);
        $this->put($url, ['tanggal_mulai' => '2026-11-01', 'status' => 'penuh'])->assertSessionHasErrors('tanggal_mulai');
        $this->put($url, ['tanggal_mulai' => '2026-11-20', 'tanggal_selesai' => '2026-11-19', 'status' => 'penuh'])->assertSessionHasErrors('tanggal_selesai');
        $this->put($url, ['tanggal_mulai' => '2026-11-20', 'tanggal_selesai' => '2027-02-20', 'status' => 'penuh'])
            ->assertSessionHasErrors(['tanggal_selesai' => 'Rentang tanggal paling lama 62 hari.']);
        $this->put($url, ['tanggal_mulai' => '2026-11-20', 'status' => 'dipesan'])->assertSessionHasErrors('status');
        $this->assertSame(0, KalenderKetersediaan::count());
    }

    public function test_ac02_ac05_kalender_langsung_tampil_di_halaman_detail_vendor(): void
    {
        $vendor = $this->buatVendor();

        $this->get("/vendors/{$vendor->id_vendor}")->assertOk()->assertSee('Kalender ketersediaan')
            ->assertDontSee('data-tanggal="2026-11-25" title="25 November 2026 — Penuh"', false);

        $this->actingAs($vendor->user)->put("/vendor/usaha/{$vendor->id_vendor}/kalender", ['tanggal_mulai' => '2026-11-25', 'status' => 'penuh']);
        $this->put("/vendor/usaha/{$vendor->id_vendor}/kalender", ['tanggal_mulai' => '2026-12-31', 'status' => 'tersedia']);

        $this->get("/vendors/{$vendor->id_vendor}")
            ->assertSee('class="calendar-day penuh "', false)
            ->assertSee('title="25 November 2026 — Penuh"', false);
        $this->get("/vendors/{$vendor->id_vendor}?bulan=2026-12")
            ->assertSee('Desember 2026')
            ->assertSee('title="31 Desember 2026 — Tersedia"', false);
    }

    public function test_ac03_vendor_tidak_bisa_mengubah_kalender_vendor_lain(): void
    {
        $milikSaya = $this->buatVendor();
        $milikOrang = $this->buatVendor();

        $this->actingAs($milikSaya->user)->put("/vendor/usaha/{$milikOrang->id_vendor}/kalender", [
            'tanggal_mulai' => '2026-11-20', 'status' => 'penuh',
        ])->assertForbidden();
        $this->assertSame(0, $milikOrang->kalender()->count());

        // Pelanggan dan tamu juga tidak bisa.
        $this->actingAs($this->buatPelanggan())->put("/vendor/usaha/{$milikOrang->id_vendor}/kalender", ['tanggal_mulai' => '2026-11-20', 'status' => 'penuh'])->assertForbidden();
        // ?vendor= milik orang lain tidak membuka kalender orang lain di portal.
        $this->actingAs($milikSaya->user)->get("/vendor/kalender?vendor={$milikOrang->id_vendor}")->assertDontSee($milikOrang->nama_usaha);
    }

    public function test_ac04_keterangan_bukan_konfirmasi_pemesanan_tampil(): void
    {
        $vendor = $this->buatVendor();

        $this->get("/vendors/{$vendor->id_vendor}")->assertSee('bukan konfirmasi pemesanan');
        $this->actingAs($vendor->user)->get('/vendor/kalender')->assertSee('bukan konfirmasi pemesanan');
    }
}
