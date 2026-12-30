<?php

namespace Tests\Feature;

use App\Mail\VerifikasiEmailMail;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Mail;

/**
 * US-14 — pelanggan memberi rating dan ulasan pada vendor.
 */
class Us14RatingUlasanTest extends KolaboraTestCase
{
    private function pelangganTerverifikasi(string $nama = 'Pelanggan Uji'): User
    {
        $user = $this->buatPelanggan();
        $user->forceFill(['nama' => $nama, 'email_verified_at' => now()])->save();

        return $user;
    }

    public function test_ac01_registrasi_pelanggan_mengirim_email_verifikasi_dan_tautan_memverifikasi_akun(): void
    {
        Mail::fake();

        $this->post('/register', [
            'nama' => 'Sinta', 'email' => 'sinta@kolaboraeo.test', 'no_hp' => '081234567890',
            'role' => 'pelanggan', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHas('status', 'Akun pelanggan berhasil dibuat. Cek email Anda untuk verifikasi akun agar dapat memberi ulasan.');

        $user = User::where('email', 'sinta@kolaboraeo.test')->firstOrFail();
        $this->assertFalse($user->emailTerverifikasi());

        $tautan = null;
        Mail::assertSent(VerifikasiEmailMail::class, function ($mail) use (&$tautan) {
            $tautan = $mail->tautan;

            return $mail->hasTo('sinta@kolaboraeo.test');
        });

        // Tautan yang diubah ditolak.
        $this->get(str_replace('signature=', 'signature=x', $tautan))->assertForbidden();
        $this->get($tautan)->assertRedirect('/')->assertSessionHas('status', 'Email berhasil diverifikasi. Akun Anda kini dapat memberi ulasan.');
        $this->assertTrue($user->fresh()->emailTerverifikasi());
    }

    public function test_ac01_vendor_mendaftar_tidak_dikirimi_email_verifikasi_pelanggan(): void
    {
        Mail::fake();
        $this->post('/register', [
            'nama' => 'Vendor', 'email' => 'v@kolaboraeo.test', 'no_hp' => '081234567890',
            'role' => 'vendor', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);
        Mail::assertNothingSent();
    }

    public function test_ac01_hanya_pelanggan_login_dan_terverifikasi_yang_bisa_mengulas(): void
    {
        Mail::fake();
        $vendor = $this->buatVendor();
        $data = ['rating' => 5, 'komentar' => 'Pelayanan sangat memuaskan.'];

        // Tamu diarahkan ke login.
        $this->get("/vendors/{$vendor->id_vendor}/ulasan")->assertSee('Masuk sebagai pelanggan');
        $this->post("/vendors/{$vendor->id_vendor}/ulasan", $data)->assertRedirect('/login');

        // Vendor tidak boleh mengulas.
        $this->actingAs($this->buatVendor()->user)->post("/vendors/{$vendor->id_vendor}/ulasan", $data)->assertForbidden();

        // Pelanggan belum verifikasi email ditolak dan dapat meminta kirim ulang email.
        $belum = $this->buatPelanggan();
        $this->actingAs($belum)->get("/vendors/{$vendor->id_vendor}/ulasan")->assertSee('Verifikasi email akun Anda untuk memberi ulasan');
        $this->post("/vendors/{$vendor->id_vendor}/ulasan", $data)
            ->assertSessionHasErrors(['ulasan' => 'Verifikasi email akun Anda terlebih dahulu untuk memberi ulasan.']);
        $this->post('/email/verifikasi/kirim-ulang')->assertSessionHas('status');
        Mail::assertSent(VerifikasiEmailMail::class);

        // Pelanggan terverifikasi berhasil.
        $this->actingAs($this->pelangganTerverifikasi())->get("/vendors/{$vendor->id_vendor}/ulasan")->assertSee('Kirim ulasan');
        $this->post("/vendors/{$vendor->id_vendor}/ulasan", $data)->assertRedirect("/vendors/{$vendor->id_vendor}/ulasan")
            ->assertSessionHas('status', 'Terima kasih, ulasan Anda telah ditambahkan.');
        $this->assertSame(1, Ulasan::count());
    }

    public function test_ac02_rating_1_sampai_5_dan_komentar_tersimpan(): void
    {
        $vendor = $this->buatVendor();

        foreach ([1, 5] as $rating) {
            $this->actingAs($this->pelangganTerverifikasi())->post("/vendors/{$vendor->id_vendor}/ulasan", [
                'rating' => $rating, 'komentar' => "Ulasan dengan rating {$rating} bintang.",
            ])->assertSessionHasNoErrors();
        }

        $this->assertEqualsCanonicalizing([1, 5], Ulasan::pluck('rating')->all());
    }

    public function test_ac03_satu_pelanggan_satu_ulasan_per_vendor(): void
    {
        $vendor = $this->buatVendor();
        $lain = $this->buatVendor();
        $this->actingAs($this->pelangganTerverifikasi());

        $this->post("/vendors/{$vendor->id_vendor}/ulasan", ['rating' => 4, 'komentar' => 'Ulasan pertama saya.'])->assertSessionHasNoErrors();
        $this->post("/vendors/{$vendor->id_vendor}/ulasan", ['rating' => 1, 'komentar' => 'Ulasan kedua untuk vendor sama.'])
            ->assertSessionHasErrors(['ulasan' => 'Anda sudah memberi ulasan untuk vendor ini.']);
        $this->get("/vendors/{$vendor->id_vendor}/ulasan")->assertSee('Anda sudah memberi ulasan untuk vendor ini.')->assertDontSee('Kirim ulasan');

        // Vendor lain tetap bisa diulas.
        $this->post("/vendors/{$lain->id_vendor}/ulasan", ['rating' => 5, 'komentar' => 'Vendor lain juga bagus.'])->assertSessionHasNoErrors();
        $this->assertSame(2, Ulasan::count());
    }

    public function test_ac04_ulasan_dan_rata_rata_tampil_di_halaman_detail(): void
    {
        $vendor = $this->buatVendor();
        $this->get("/vendors/{$vendor->id_vendor}")->assertSee('★ – <small>(0 ulasan)</small>', false);

        $this->actingAs($this->pelangganTerverifikasi('Andi'))->post("/vendors/{$vendor->id_vendor}/ulasan", ['rating' => 5, 'komentar' => 'Dekorasinya rapi sekali.']);
        $this->actingAs($this->pelangganTerverifikasi('Budi'))->post("/vendors/{$vendor->id_vendor}/ulasan", ['rating' => 4, 'komentar' => 'Tepat waktu dan ramah.']);

        $this->get("/vendors/{$vendor->id_vendor}")->assertSee('★ 4,5 <small>(2 ulasan)</small>', false)->assertSee('Ulasan (2)');
        $this->get("/vendors/{$vendor->id_vendor}/ulasan")->assertOk()
            ->assertSee('2 ulasan')
            ->assertSeeInOrder(['Budi', 'Tepat waktu dan ramah.', 'Andi', 'Dekorasinya rapi sekali.']);
    }

    public function test_ac05_validasi_rating_dan_komentar_dengan_pesan_jelas(): void
    {
        $vendor = $this->buatVendor();
        $url = "/vendors/{$vendor->id_vendor}/ulasan";
        $this->actingAs($this->pelangganTerverifikasi());

        $this->post($url, ['komentar' => 'Komentar cukup panjang.'])->assertSessionHasErrors(['rating' => 'Pilih rating 1 sampai 5 bintang.']);
        $this->post($url, ['rating' => 0, 'komentar' => 'Komentar cukup panjang.'])->assertSessionHasErrors(['rating' => 'Rating harus bernilai 1 sampai 5.']);
        $this->post($url, ['rating' => 6, 'komentar' => 'Komentar cukup panjang.'])->assertSessionHasErrors(['rating' => 'Rating harus bernilai 1 sampai 5.']);
        $this->post($url, ['rating' => 'lima', 'komentar' => 'Komentar cukup panjang.'])->assertSessionHasErrors(['rating' => 'Rating harus berupa angka 1 sampai 5.']);
        $this->post($url, ['rating' => 5, 'komentar' => ''])->assertSessionHasErrors(['komentar' => 'Komentar ulasan wajib diisi.']);
        $this->post($url, ['rating' => 5, 'komentar' => 'Bagus'])->assertSessionHasErrors(['komentar' => 'Komentar minimal 10 karakter.']);
        $this->post($url, ['rating' => 5, 'komentar' => str_repeat('a', 1001)])->assertSessionHasErrors(['komentar' => 'Komentar maksimal 1000 karakter.']);
        $this->assertSame(0, Ulasan::count());
    }

    public function test_vendor_belum_terverifikasi_tidak_bisa_diulas(): void
    {
        $vendor = $this->buatVendor(['status_verifikasi' => Vendor::MENUNGGU]);
        $this->actingAs($this->pelangganTerverifikasi())->post("/vendors/{$vendor->id_vendor}/ulasan", ['rating' => 5, 'komentar' => 'Komentar cukup panjang.'])->assertNotFound();
    }
}
