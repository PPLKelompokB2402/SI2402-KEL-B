<?php

namespace Tests\Feature\US10_LoginAdministrator;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Feature\KolaboraTestCase;

/**
 * WHITE BOX TESTING — US-10 Login Admin, Vendor, dan Pengguna
 * Penguji : I Komang Arya W.T.W (102042400169)
 *
 * Kode yang diuji:
 *  - routes/web.php                       → /admin/login (guard admin) dan /login (guard web)
 *  - AuthController::authenticate()       → jalur sukses: attempt() berhasil + role sesuai → redirect dashboardFor()
 *  - AuthController::dashboardFor()       → admin → /admin, vendor → /vendor/dashboard, pelanggan → /
 *
 * Nama method = Case ID pada sheet "Anggota 5".
 */
class LoginAdministratorTest extends KolaboraTestCase
{
    /** Tahap 1 — Login sebagai Admin. Kata sandi akun uji dari UserFactory = "password". */
    #[TestDox('TC.Auth.010.01.001 — admin login sampai dashboard admin')]
    public function test_TC_Auth_010_01_001_admin_login_sampai_dashboard_admin(): void
    {
        $admin = $this->buatAdmin('admin.uji@kolaboraeo.test');

        // Langkah 1: buka halaman login admin
        $this->get('/admin/login')->assertOk()->assertSee('Masuk Administrator');

        // Langkah 2–4: isi email, kata sandi, klik "Masuk ke portal admin"
        $this->post('/admin/login', ['email' => 'admin.uji@kolaboraeo.test', 'password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin, 'admin');

        // Dashboard admin tampil
        $this->get('/admin')->assertOk()
            ->assertSee('Admin console')
            ->assertSee('Halo, '.$admin->nama);
    }

    /** Tahap 2 — Login sebagai Vendor. */
    #[TestDox('TC.Auth.010.02.001 — vendor login sampai dashboard vendor')]
    public function test_TC_Auth_010_02_001_vendor_login_sampai_dashboard_vendor(): void
    {
        $vendor = $this->buatVendor();
        $user = $vendor->user;

        // Langkah 1: buka halaman login
        $this->get('/login')->assertOk()->assertSee('Masuk ke KolaboraEO');

        // Langkah 2–4: isi email, kata sandi, klik "Masuk"
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/vendor/dashboard');

        $this->assertAuthenticatedAs($user, 'web');

        // Dashboard vendor tampil
        $this->get('/vendor/dashboard')->assertOk()->assertSee('Ringkasan bisnis');
    }

    /** Tahap 3 — Login sebagai Pengguna (pelanggan). */
    #[TestDox('TC.Auth.010.03.001 — pengguna login sampai halaman katalog')]
    public function test_TC_Auth_010_03_001_pengguna_login_sampai_halaman_katalog(): void
    {
        $pengguna = $this->buatPelanggan();

        // Langkah 1: buka halaman login
        $this->get('/login')->assertOk()->assertSee('Masuk ke KolaboraEO');

        // Langkah 2–4: isi email, kata sandi, klik "Masuk"
        $this->post('/login', ['email' => $pengguna->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($pengguna, 'web');

        // Halaman utama katalog vendor tampil
        $this->get('/')->assertOk();
    }
}