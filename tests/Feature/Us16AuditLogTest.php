<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Route;
use LogicException;

/**
 * US-16 — perubahan data sensitif tercatat otomatis di audit log.
 */
class Us16AuditLogTest extends KolaboraTestCase
{
    private function vendorSiapVerifikasi(): Vendor
    {
        $vendor = $this->buatVendor(['nama_usaha' => 'Senja Dekor', 'status_verifikasi' => Vendor::MENUNGGU]);
        foreach (['KTP', 'NIB'] as $i => $jenis) {
            $vendor->dokumenLegalitas()->create(['jenis_dokumen' => $jenis, 'no_dokumen' => (string) $i, 'media_url' => "l/{$jenis}.pdf", 'status_verifikasi' => 'valid']);
        }

        return $vendor;
    }

    public function test_ac01_ac02_perubahan_status_verifikasi_vendor_tercatat_lengkap(): void
    {
        $this->travelTo(now()->setTime(10, 15, 0));
        $admin = $this->buatAdmin();
        $vendor = $this->vendorSiapVerifikasi();

        $this->sebagaiAdmin($admin)->patch("/admin/vendors/{$vendor->id_vendor}/status", ['status_verifikasi' => 'terverifikasi']);

        $log = AuditLog::sole();
        $this->assertSame($admin->id_user, $log->id_admin, 'pelaku');
        $this->assertSame('vendor.status_verifikasi', $log->aksi, 'aksi');
        $this->assertSame(['vendor', $vendor->id_vendor], [$log->entitas, $log->id_entitas], 'objek');
        $this->assertSame('Status verifikasi Senja Dekor diubah dari Menunggu verifikasi menjadi Terverifikasi.', $log->keterangan);
        $this->assertSame(now()->format('Y-m-d H:i'), $log->created_at->format('Y-m-d H:i'), 'waktu');

        // Penolakan juga tercatat; status yang tidak berubah tidak menambah catatan.
        $this->patch("/admin/vendors/{$vendor->id_vendor}/status", ['status_verifikasi' => 'ditolak']);
        $this->patch("/admin/vendors/{$vendor->id_vendor}/status", ['status_verifikasi' => 'ditolak']);
        $this->assertSame(2, AuditLog::count());
    }

    public function test_ac02_pengelolaan_akun_administrator_tercatat(): void
    {
        $admin = $this->buatAdmin();
        $this->sebagaiAdmin($admin);

        $this->post('/admin/administrator', ['nama' => 'Rina', 'email' => 'rina@kolaboraeo.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);
        $rina = User::where('email', 'rina@kolaboraeo.test')->first();
        $this->patch("/admin/administrator/{$rina->id_user}/status", ['status_aktif' => 0]);
        $this->patch("/admin/administrator/{$rina->id_user}/status", ['status_aktif' => 1]);

        $this->assertSame(['admin.dibuat', 'admin.dinonaktifkan', 'admin.diaktifkan'], AuditLog::orderBy('id_audit')->pluck('aksi')->all());
        $this->assertSame([$admin->id_user], AuditLog::distinct()->pluck('id_admin')->all());
        $this->assertSame('Membuat akun administrator Rina (rina@kolaboraeo.test).', AuditLog::where('aksi', 'admin.dibuat')->value('keterangan'));
        $this->assertSame('Menonaktifkan akun administrator Rina (rina@kolaboraeo.test).', AuditLog::where('aksi', 'admin.dinonaktifkan')->value('keterangan'));

        // Aksi yang ditolak (menonaktifkan diri sendiri) tidak tercatat.
        $this->patch("/admin/administrator/{$admin->id_user}/status", ['status_aktif' => 0]);
        $this->assertSame(3, AuditLog::count());
    }

    public function test_ac03_audit_log_tidak_dapat_diubah_atau_dihapus(): void
    {
        $log = app(AuditLogger::class)->catat($this->buatAdmin(), 'vendor.status_verifikasi', 'vendor', 1, 'Catatan asli.');

        // Tidak ada rute yang mengubah atau menghapus audit log.
        $ruteAudit = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_contains($r->uri(), 'audit'));
        $this->assertSame([['GET', 'HEAD']], $ruteAudit->map(fn ($r) => $r->methods())->values()->all());

        $this->sebagaiAdmin($this->buatAdmin());
        $this->patch('/admin/audit-log/'.$log->id_audit, ['keterangan' => 'diubah'])->assertNotFound();
        $this->delete('/admin/audit-log')->assertStatus(405);

        // Model juga menolak perubahan langsung.
        try {
            $log->update(['keterangan' => 'diubah']);
            $this->fail('Audit log seharusnya tidak dapat diubah.');
        } catch (LogicException) {
        }
        try {
            $log->delete();
            $this->fail('Audit log seharusnya tidak dapat dihapus.');
        } catch (LogicException) {
        }
        $this->assertSame('Catatan asli.', $log->fresh()->keterangan);
    }

    public function test_ac05_admin_melihat_daftar_audit_log(): void
    {
        $admin = $this->buatAdmin();
        $admin->update(['nama' => 'Admin Satu']);
        $logger = app(AuditLogger::class);
        $logger->catat($admin, 'vendor.status_verifikasi', 'vendor', 7, 'Status verifikasi Senja Dekor diubah dari Menunggu verifikasi menjadi Terverifikasi.');
        $logger->catat($admin, 'admin.dibuat', 'users', 9, 'Membuat akun administrator Rina (rina@kolaboraeo.test).');

        $this->sebagaiAdmin($admin)->get('/admin/audit-log')->assertOk()
            ->assertSee('2 catatan')
            ->assertSeeInOrder(['Akun admin dibuat', 'Status verifikasi vendor'])
            ->assertSee('Admin Satu')->assertSee('vendor #7');
        $this->get('/admin/audit-log?aksi=admin.dibuat')->assertSee('Membuat akun administrator Rina')->assertDontSee('Senja Dekor');
        $this->get('/admin/audit-log?q=Senja')->assertSee('Senja Dekor')->assertDontSee('Membuat akun administrator Rina');
    }

    public function test_ac05_audit_log_hanya_untuk_admin(): void
    {
        $this->get('/admin/audit-log')->assertRedirect('/admin/login');
        $this->actingAs($this->buatVendor()->user)->get('/admin/audit-log')->assertRedirect('/admin/login');
    }
}
