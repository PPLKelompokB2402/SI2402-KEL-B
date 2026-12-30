<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Route;
use LogicException;

/**
 * US-16 (backend) — perubahan data sensitif tercatat otomatis di audit log dan catatannya tidak bisa diubah/dihapus.
 */
class Us16aAuditLogBackendTest extends KolaboraTestCase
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

    public function test_ac02_pengelolaan_akun_administrator_oleh_super_admin_tercatat(): void
    {
        $adminTetap = $this->buatAdmin();
        $super = $this->buatSuperAdmin();
        $this->sebagaiSuperAdmin($super);

        $this->post('/super-admin/administrator', ['nama' => 'Rina', 'email' => 'rina@kolaboraeo.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);
        $rina = User::where('email', 'rina@kolaboraeo.test')->first();
        $this->put("/super-admin/administrator/{$rina->id_user}", ['nama' => 'Rina Putri', 'email' => 'rina.putri@kolaboraeo.test']);
        $this->patch("/super-admin/administrator/{$rina->id_user}/status", ['status_aktif' => 0]);
        $this->patch("/super-admin/administrator/{$rina->id_user}/status", ['status_aktif' => 1]);
        $this->delete("/super-admin/administrator/{$rina->id_user}");

        $this->assertSame(
            ['admin.dibuat', 'admin.diubah', 'admin.dinonaktifkan', 'admin.diaktifkan', 'admin.dihapus'],
            AuditLog::orderBy('id_audit')->pluck('aksi')->all(),
        );
        $this->assertSame([$super->id_user], AuditLog::distinct()->pluck('id_admin')->all(), 'pelaku = super admin');
        $this->assertSame([$rina->id_user], AuditLog::distinct()->pluck('id_entitas')->all());
        $this->assertSame('Membuat akun administrator Rina (rina@kolaboraeo.test).', AuditLog::where('aksi', 'admin.dibuat')->value('keterangan'));
        $this->assertSame('Mengubah akun administrator Rina (rina@kolaboraeo.test) menjadi Rina Putri (rina.putri@kolaboraeo.test).', AuditLog::where('aksi', 'admin.diubah')->value('keterangan'));
        $this->assertSame('Menonaktifkan akun administrator Rina Putri (rina.putri@kolaboraeo.test).', AuditLog::where('aksi', 'admin.dinonaktifkan')->value('keterangan'));
        $this->assertSame('Menghapus akun administrator Rina Putri (rina.putri@kolaboraeo.test).', AuditLog::where('aksi', 'admin.dihapus')->value('keterangan'));

        // Aksi yang ditolak (menonaktifkan admin aktif terakhir) tidak tercatat.
        User::where('role', User::ROLE_ADMIN)->whereKeyNot($adminTetap->id_user)->delete();
        $this->patch("/super-admin/administrator/{$adminTetap->id_user}/status", ['status_aktif' => 0])->assertSessionHasErrors('status_aktif');
        $this->assertSame(5, AuditLog::count());
    }

    public function test_ac01_audit_logger_mencatat_pelaku_aksi_objek_dan_waktu(): void
    {
        $this->travelTo(now()->setTime(8, 30, 0));
        $admin = $this->buatAdmin();

        $log = app(AuditLogger::class)->catat($admin, 'admin.dibuat', 'users', 42, 'Membuat akun administrator Uji.');

        $this->assertDatabaseHas('audit_logs', ['id_audit' => $log->id_audit, 'id_admin' => $admin->id_user, 'aksi' => 'admin.dibuat', 'entitas' => 'users', 'id_entitas' => 42]);
        $this->assertTrue($log->fresh()->pelaku->is($admin));
        $this->assertSame('Akun admin dibuat', $log->aksi_label);
        $this->assertSame(now()->format('Y-m-d H:i'), $log->fresh()->created_at->format('Y-m-d H:i'));
    }

    public function test_ac03_catatan_audit_tidak_dapat_diubah_atau_dihapus(): void
    {
        $log = app(AuditLogger::class)->catat($this->buatAdmin(), 'vendor.status_verifikasi', 'vendor', 1, 'Catatan asli.');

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

        // Tidak ada rute yang mengubah atau menghapus audit log.
        $ruteUbah = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_contains($r->uri(), 'audit') && array_diff($r->methods(), ['GET', 'HEAD']));
        $this->assertCount(0, $ruteUbah);
    }

    public function test_catatan_tetap_ada_saat_akun_pelaku_dihapus(): void
    {
        $admin = $this->buatAdmin();
        $log = app(AuditLogger::class)->catat($admin, 'vendor.status_verifikasi', 'vendor', 3, 'Catatan lama.');

        User::find($admin->id_user)->delete();

        $this->assertNotNull($log->fresh());
        $this->assertNull($log->fresh()->id_admin);
    }
}
