<?php

namespace Tests\Feature;

use App\Models\DokumenLegalitas;
use App\Models\User;
use App\Models\Vendor;

/**
 * US-11 — administrator mengelola akun administrator (membuat dan menonaktifkan).
 */
class Us11KelolaAdministratorTest extends KolaboraTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Mulai dari kondisi tanpa admin bawaan migrasi agar jumlah admin aktif mudah dihitung.
        User::where('role', User::ROLE_ADMIN)->delete();
    }

    public function test_ac01_admin_membuat_akun_administrator_baru_yang_bisa_login(): void
    {
        $admin = $this->buatAdmin();

        $this->sebagaiAdmin($admin)->get('/admin/administrator')->assertOk()->assertSee('Kelola administrator');
        $this->post('/admin/administrator', [
            'nama' => 'Rina Admin', 'email' => 'rina@kolaboraeo.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHas('status', 'Akun administrator Rina Admin berhasil dibuat.');

        $baru = User::where('email', 'rina@kolaboraeo.test')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $baru->role);
        $this->assertTrue($baru->status_aktif);
        $this->assertNotNull($baru->administrator);
        $this->get('/admin/administrator')->assertSee('Rina Admin')->assertSee('2 aktif');

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'rina@kolaboraeo.test', 'password' => 'rahasia123'])->assertRedirect('/admin');
    }

    public function test_ac01_validasi_form_buat_admin(): void
    {
        $admin = $this->buatAdmin('ada@kolaboraeo.test');

        $this->sebagaiAdmin($admin)->post('/admin/administrator', [
            'nama' => '', 'email' => 'ada@kolaboraeo.test', 'password' => '123', 'password_confirmation' => '456',
        ])->assertSessionHasErrors(['nama', 'email', 'password']);
        $this->post('/admin/administrator', [
            'nama' => 'Budi', 'email' => 'bukan-email', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('role', User::ROLE_ADMIN)->count());
    }

    public function test_ac02_admin_menonaktifkan_admin_lain_dan_yang_nonaktif_tidak_bisa_masuk(): void
    {
        $adminA = $this->buatAdmin();
        $adminB = $this->buatAdmin('b@kolaboraeo.test');

        $this->sebagaiAdmin($adminA)->patch("/admin/administrator/{$adminB->id_user}/status", ['status_aktif' => 0])
            ->assertSessionHas('status', "Akun administrator {$adminB->nama} dinonaktifkan.");
        $this->assertFalse($adminB->fresh()->status_aktif);
        $this->get('/admin/administrator')->assertSee('Nonaktif');

        // Sesi yang masih terbuka ditolak, dan login baru gagal.
        $this->sebagaiAdmin($adminB->fresh())->get('/admin')->assertForbidden();
        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'b@kolaboraeo.test', 'password' => 'password'])->assertSessionHasErrors('email');

        // Dapat diaktifkan kembali.
        $this->sebagaiAdmin($adminA)->patch("/admin/administrator/{$adminB->id_user}/status", ['status_aktif' => 1]);
        $this->assertTrue($adminB->fresh()->status_aktif);
    }

    public function test_ac03_beberapa_admin_aktif_memiliki_hak_akses_setara(): void
    {
        $adminA = $this->buatAdmin('a@kolaboraeo.test');
        $adminB = $this->buatAdmin('b@kolaboraeo.test');

        foreach ([$adminA, $adminB] as $admin) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
            foreach (['/admin', '/admin/verifikasi', '/admin/kategori', '/admin/administrator'] as $url) {
                $this->get($url)->assertOk();
            }
            $this->post('/admin/logout');
        }
    }

    public function test_ac04_antrean_verifikasi_dilanjutkan_admin_lain_saat_satu_admin_nonaktif(): void
    {
        $adminA = $this->buatAdmin();
        $adminB = $this->buatAdmin();
        $vendor = $this->buatVendor(['status_verifikasi' => Vendor::MENUNGGU]);
        foreach (['KTP', 'NIB'] as $i => $jenis) {
            $vendor->dokumenLegalitas()->create([
                'jenis_dokumen' => $jenis, 'no_dokumen' => (string) ($i + 1), 'media_url' => "legalitas/{$jenis}.pdf",
                'status_verifikasi' => DokumenLegalitas::VALID,
            ]);
        }

        $this->sebagaiAdmin($adminA)->patch("/admin/administrator/{$adminB->id_user}/status", ['status_aktif' => 0]);

        $this->get('/admin/verifikasi')->assertOk()->assertSee($vendor->nama_usaha);
        $this->patch("/admin/vendors/{$vendor->id_vendor}/status", ['status_verifikasi' => Vendor::TERVERIFIKASI])->assertSessionHasNoErrors();
        $this->assertSame(Vendor::TERVERIFIKASI, $vendor->fresh()->status_verifikasi);
    }

    public function test_ac05_minimal_satu_admin_tetap_aktif(): void
    {
        $adminA = $this->buatAdmin();
        $adminB = $this->buatAdmin();

        // Tidak bisa menonaktifkan diri sendiri.
        $this->sebagaiAdmin($adminA)->patch("/admin/administrator/{$adminA->id_user}/status", ['status_aktif' => 0])
            ->assertSessionHasErrors(['status_aktif' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);

        // Admin A menonaktifkan B; tersisa A sebagai satu-satunya admin aktif dan A tidak bisa menonaktifkan dirinya.
        $this->patch("/admin/administrator/{$adminB->id_user}/status", ['status_aktif' => 0])->assertSessionHasNoErrors();
        $this->patch("/admin/administrator/{$adminA->id_user}/status", ['status_aktif' => 0])->assertSessionHasErrors('status_aktif');
        $this->assertSame(1, User::where('role', User::ROLE_ADMIN)->where('status_aktif', true)->count());
        $this->get('/admin/administrator')->assertSee('1 aktif');
    }

    public function test_ac06_admin_tidak_bisa_didaftarkan_lewat_registrasi_publik(): void
    {
        $this->get('/register')->assertOk()->assertDontSee('value="admin"', false);
        $this->post('/register', [
            'nama' => 'Penyusup', 'email' => 'penyusup@kolaboraeo.test', 'no_hp' => '081234567890',
            'role' => 'admin', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@kolaboraeo.test']);
    }

    public function test_halaman_kelola_admin_hanya_untuk_administrator(): void
    {
        $this->get('/admin/administrator')->assertRedirect('/admin/login');
        $this->actingAs($this->buatVendor()->user, 'web')->get('/admin/administrator')->assertRedirect('/admin/login');
        $this->post('/admin/administrator', ['nama' => 'X', 'email' => 'x@kolaboraeo.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect('/admin/login');
        $this->assertDatabaseMissing('users', ['email' => 'x@kolaboraeo.test']);
    }
}
