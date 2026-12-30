<?php

namespace Tests\Feature;

use App\Services\AuditLogger;
use Illuminate\Support\Facades\Route;

/**
 * US-16 (frontend) — super admin melihat daftar audit log (hanya baca); admin biasa tidak punya akses.
 */
class Us16bAuditLogFrontendTest extends KolaboraTestCase
{
    public function test_ac05_super_admin_melihat_daftar_audit_log(): void
    {
        $admin = $this->buatAdmin();
        $admin->update(['nama' => 'Admin Satu']);
        $logger = app(AuditLogger::class);
        $logger->catat($admin, 'vendor.status_verifikasi', 'vendor', 7, 'Status verifikasi Senja Dekor diubah dari Menunggu verifikasi menjadi Terverifikasi.');
        $logger->catat($admin, 'admin.dibuat', 'users', 9, 'Membuat akun administrator Rina (rina@kolaboraeo.test).');

        $this->sebagaiSuperAdmin($this->buatSuperAdmin())->get('/super-admin/audit-log')->assertOk()
            ->assertSee('2 catatan')
            ->assertSeeInOrder(['Akun admin dibuat', 'Status verifikasi vendor'])
            ->assertSee('Admin Satu')->assertSee('vendor #7');
        $this->get('/super-admin/audit-log?aksi=admin.dibuat')->assertSee('Membuat akun administrator Rina')->assertDontSee('Senja Dekor');
        $this->get('/super-admin/audit-log?q=Senja')->assertSee('Senja Dekor')->assertDontSee('Membuat akun administrator Rina');
    }

    public function test_ac05_audit_log_hanya_untuk_super_admin(): void
    {
        $this->get('/super-admin/audit-log')->assertRedirect('/super-admin/login');
        $this->actingAs($this->buatVendor()->user, 'web')->get('/super-admin/audit-log')->assertRedirect('/super-admin/login');
        $this->actingAs($this->buatPelanggan(), 'web')->get('/super-admin/audit-log')->assertRedirect('/super-admin/login');

        // Admin biasa tidak dapat membuka audit log, dan rute lama di portal admin tidak ada.
        $this->sebagaiAdmin($this->buatAdmin());
        $this->get('/super-admin/audit-log')->assertRedirect('/super-admin/login');
        $this->get('/admin/audit-log')->assertNotFound();
        $this->get('/admin')->assertOk()->assertDontSee('Audit log');
    }

    public function test_menu_audit_log_ada_di_portal_super_admin(): void
    {
        $this->sebagaiSuperAdmin($this->buatSuperAdmin())->get('/super-admin/dashboard')
            ->assertSee(route('super-admin.audit-log'), false)->assertSee('Audit log');
        $this->get('/super-admin/audit-log')->assertSee('Catatan tidak dapat diubah atau dihapus.');
    }

    public function test_ac03_halaman_audit_log_hanya_baca(): void
    {
        $log = app(AuditLogger::class)->catat($this->buatAdmin(), 'vendor.status_verifikasi', 'vendor', 1, 'Catatan asli.');

        $ruteAudit = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_contains($r->uri(), 'audit'));
        $this->assertSame([['GET', 'HEAD']], $ruteAudit->map(fn ($r) => $r->methods())->values()->all());

        $this->sebagaiSuperAdmin($this->buatSuperAdmin());
        $this->get('/super-admin/audit-log')->assertOk()->assertDontSee('action="'.url('/super-admin/audit-log'), false);
        $this->patch('/super-admin/audit-log/'.$log->id_audit, ['keterangan' => 'diubah'])->assertNotFound();
        $this->delete('/super-admin/audit-log')->assertStatus(405);
        $this->assertSame('Catatan asli.', $log->fresh()->keterangan);
    }

    public function test_catatan_dari_admin_dan_super_admin_tampil_di_daftar(): void
    {
        $admin = $this->buatAdmin();
        $super = $this->buatSuperAdmin();
        $vendor = $this->buatVendor(['nama_usaha' => 'Kilau Katering', 'status_verifikasi' => 'menunggu']);

        $this->sebagaiAdmin($admin)->patch("/admin/vendors/{$vendor->id_vendor}/status", ['status_verifikasi' => 'ditolak']);
        $this->sebagaiSuperAdmin($super)->post('/super-admin/administrator', ['nama' => 'Rina', 'email' => 'rina@kolaboraeo.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);

        $this->get('/super-admin/audit-log')
            ->assertSee('Akun admin dibuat')->assertSee($super->nama)
            ->assertSee('Membuat akun administrator Rina (rina@kolaboraeo.test).')
            ->assertSee('Status verifikasi vendor')->assertSee($admin->nama)
            ->assertSee('Kilau Katering');
    }
}
