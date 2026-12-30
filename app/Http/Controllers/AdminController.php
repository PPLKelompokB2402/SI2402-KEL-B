<?php

namespace App\Http\Controllers;

use App\Models\DokumenLegalitas;
use App\Models\Vendor;
use App\Services\AuditLogger;
use App\Services\StatistikPlatform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Portal administrator: PBI-07 tinjau dokumen, PBI-08 status verifikasi,
 * PBI-16 tindak lanjut laporan, PBI-18 dashboard, PBI-19 hapus vendor.
 */
class AdminController extends Controller
{
    /** US-17 — dashboard statistik platform dan akun berisiko. */
    public function dashboard(StatistikPlatform $statistik): View
    {
        return view('admin.dashboard', $statistik->data());
    }

    public function verifikasi(): View
    {
        return view('admin.verifikasi', [
            'vendors' => Vendor::with(['kategori', 'user', 'dokumenLegalitas', 'portofolio'])
                ->where('status_verifikasi', Vendor::MENUNGGU)
                ->get()
                ->sortBy(fn ($vendor) => $vendor->user->created_at),
            'updatedAt' => now(),
        ]);
    }

    public function detailVerifikasi(Vendor $vendor): View
    {
        $vendor->load(['kategori', 'user', 'dokumenLegalitas.administrator.user', 'portofolio']);

        return view('admin.verifikasi-detail', [
            'vendor' => $vendor,
            'jenisDokumen' => DokumenLegalitas::JENIS,
        ]);
    }

    public function periksaDokumen(Request $request, DokumenLegalitas $dokumen): RedirectResponse
    {
        $data = $request->validate([
            'status_verifikasi' => ['required', Rule::in([DokumenLegalitas::VALID, DokumenLegalitas::DITOLAK])],
            'catatan_admin' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('status_verifikasi') === DokumenLegalitas::DITOLAK)],
        ]);
        $admin = $request->user();

        DB::transaction(function () use ($dokumen, $data, $admin): void {
            $dokumen->update([...$data, 'id_admin' => $admin->id_user]);
        });

        return back()->with('status', 'Hasil pemeriksaan dokumen disimpan.');
    }

    public function ubahStatusVendor(Request $request, Vendor $vendor, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'status_verifikasi' => ['required', Rule::in(array_keys(Vendor::STATUS_LABEL))],
        ]);
        $verifikasi = $data['status_verifikasi'] === Vendor::TERVERIFIKASI;

        if ($verifikasi && ($alasan = $this->alasanBelumBisaDiverifikasi($vendor))) {
            return back()->withErrors(['status_verifikasi' => $alasan]);
        }

        $statusLama = $vendor->status_verifikasi;
        $admin = $request->user();

        DB::transaction(function () use ($vendor, $data, $statusLama, $admin, $audit): void {
            $vendor->update(['status_verifikasi' => $data['status_verifikasi']]);
            // US-16 — perubahan status verifikasi tercatat di audit log.
            if ($statusLama !== $vendor->status_verifikasi) {
                $audit->catat($admin, 'vendor.status_verifikasi', 'vendor', $vendor->id_vendor, sprintf(
                    'Status verifikasi %s diubah dari %s menjadi %s.',
                    $vendor->nama_usaha, Vendor::STATUS_LABEL[$statusLama] ?? $statusLama, $vendor->status_label,
                ));
            }
        });


        return redirect()->route('admin.verifikasi')->with('status', 'Status verifikasi '.$vendor->nama_usaha.' diperbarui.');
    }

    /**
     * Syarat verifikasi: KTP dan NIB/SIUP sudah diunggah, tidak ditolak, dan sudah ditandai Valid oleh admin
     * di halaman detail verifikasi. Mengembalikan pesan error bila syarat belum terpenuhi, atau null bila sudah.
     */
    private function alasanBelumBisaDiverifikasi(Vendor $vendor): ?string
    {
        $dokumen = $vendor->dokumenLegalitas()->get();
        $lengkap = fn ($jenis) => $jenis->contains('KTP') && $jenis->intersect(['NIB', 'SIUP'])->isNotEmpty();

        if (! $lengkap($dokumen->where('status_verifikasi', '!=', DokumenLegalitas::DITOLAK)->pluck('jenis_dokumen'))) {
            return 'Vendor baru dapat diverifikasi jika dokumen KTP dan NIB/SIUP sudah diunggah dan tidak ada yang ditolak.';
        }
        if (! $lengkap($dokumen->where('status_verifikasi', DokumenLegalitas::VALID)->pluck('jenis_dokumen'))) {
            return 'Dokumen KTP dan NIB/SIUP belum ditandai Valid. Periksa dokumen di halaman detail vendor terlebih dahulu.';
        }

        return null;
    }
}