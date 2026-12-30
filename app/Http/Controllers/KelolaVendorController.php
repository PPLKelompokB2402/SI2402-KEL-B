<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * US-18 — administrator menghapus permanen akun vendor yang terbukti melanggar atau menipu.
 * Penghapusan mencakup seluruh usaha milik akun beserta portofolio, dokumen legalitas, kalender, ulasan,
 * dan laporan terkait (termasuk berkasnya), lalu dicatat di audit log (US-16).
 */
class KelolaVendorController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.vendor', [
            'akun' => User::where('role', User::ROLE_VENDOR)
                ->with(['vendors' => fn ($query) => $query->withCount('laporan')])
                ->when($q !== '', fn ($query) => $query->where(function ($cari) use ($q) {
                    $cari->where('nama', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereHas('vendors', fn ($vendor) => $vendor->where('nama_usaha', 'like', "%{$q}%"));
                }))
                ->orderBy('nama')
                ->paginate(20)
                ->withQueryString(),
            'q' => $q,
        ]);
    }

    public function konfirmasi(User $user): View
    {
        abort_unless($user->role === User::ROLE_VENDOR, 404);
        $user->load(['vendors' => fn ($query) => $query->withCount(['portofolio', 'dokumenLegalitas', 'ulasan', 'laporan', 'kalender'])]);

        return view('admin.vendor-hapus', ['akun' => $user]);
    }

    public function destroy(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_VENDOR, 404);
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
            'konfirmasi_email' => ['required', 'string'],
        ], [
            'alasan.required' => 'Tuliskan alasan penghapusan akun vendor.',
            'alasan.min' => 'Alasan penghapusan minimal 10 karakter.',
            'konfirmasi_email.required' => 'Ketik email vendor untuk mengonfirmasi penghapusan.',
        ]);

        if (strcasecmp(trim($data['konfirmasi_email']), $user->email) !== 0) {
            return back()->withInput()->withErrors(['konfirmasi_email' => 'Email konfirmasi tidak sesuai dengan email akun vendor.']);
        }

        $user->load(['vendors.portofolio', 'vendors.dokumenLegalitas', 'vendors.laporan']);
        $usaha = $user->vendors->pluck('nama_usaha')->join(', ') ?: 'tanpa usaha';
        $berkas = $user->vendors->flatMap(fn ($vendor) => [
            ...$vendor->portofolio->flatMap(fn ($item) => [$item->media_url, $item->media_watermark_url]),
            ...$vendor->dokumenLegalitas->pluck('media_url'),
            ...$vendor->laporan->pluck('bukti_path'),
        ])->filter()->unique()->values()->all();
        $admin = $request->user();

        DB::transaction(function () use ($user, $usaha, $data, $admin, $audit): void {
            $audit->catat($admin, 'vendor.dihapus', 'users', $user->id_user, sprintf(
                'Menghapus permanen akun vendor %s (%s) beserta usaha: %s. Alasan: %s',
                $user->nama, $user->email, $usaha, $data['alasan'],
            ));
            // Vendor, portofolio, dokumen legalitas, kalender, ulasan, dan laporan ikut terhapus (FK cascade).
            $user->delete();
        });

        Storage::disk('local')->delete($berkas);
        foreach ($user->vendors as $vendor) {
            Storage::disk('local')->deleteDirectory("legalitas/{$vendor->id_vendor}");
            Storage::disk('local')->deleteDirectory("portofolio/{$vendor->id_vendor}");
        }


        return redirect()->route('admin.vendor')->with('status', 'Akun vendor '.$user->nama.' beserta '.$user->vendors->count().' usaha telah dihapus permanen.');
    }
}
