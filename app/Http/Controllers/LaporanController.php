<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Portofolio;
use App\Models\Ulasan;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * US-15 — pengguna melaporkan profil, portofolio, atau ulasan mencurigakan;
 * administrator meninjau dan mengubah status laporan (Baru → Diproses → Selesai).
 */
class LaporanController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis_target' => ['required', Rule::in(array_keys(Laporan::TARGET_LABEL))],
            'id_target' => ['required', 'integer'],
            'alasan' => ['required', Rule::in(Laporan::ALASAN)],
            'deskripsi' => ['nullable', 'required_without:bukti', 'string', 'max:2000'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'alasan.required' => 'Pilih alasan laporan.',
            'alasan.in' => 'Pilih alasan laporan dari daftar yang tersedia.',
            'deskripsi.required_without' => 'Isi deskripsi atau lampirkan bukti pendukung.',
            'bukti.mimes' => 'Bukti harus berupa gambar JPG/PNG atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 4 MB.',
        ]);

        $vendor = $this->vendorDariTarget($data['jenis_target'], (int) $data['id_target']);
        abort_unless($vendor && $vendor->status_verifikasi === Vendor::TERVERIFIKASI, 404);
        $pelapor = $request->user();

        if ($vendor->id_user === $pelapor->id_user) {
            return back()->withErrors(['laporan' => 'Anda tidak dapat melaporkan konten milik usaha Anda sendiri.']);
        }

        $sudahAda = Laporan::where('id_pelapor', $pelapor->id_user)
            ->where('jenis_target', $data['jenis_target'])
            ->where('id_target', $data['id_target'])
            ->where('status', '!=', Laporan::SELESAI)
            ->exists();
        if ($sudahAda) {
            return back()->withErrors(['laporan' => 'Anda sudah melaporkan konten ini dan laporan masih ditinjau administrator.']);
        }

        $bukti = $request->file('bukti')?->store('laporan', 'local');

        DB::transaction(fn () => Laporan::create([
            'id_pelapor' => $pelapor->id_user,
            'id_vendor' => $vendor->id_vendor,
            'jenis_target' => $data['jenis_target'],
            'id_target' => $data['id_target'],
            'alasan' => $data['alasan'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'bukti_path' => $bukti,
            'status' => Laporan::BARU,
        ]));

        return back()->with('status', 'Laporan berhasil terkirim dan akan ditinjau administrator. Terima kasih telah membantu menjaga KolaboraEO.');
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = array_key_exists((string) $status, Laporan::STATUS_LABEL) ? $status : null;

        return view('admin.laporan', [
            'laporan' => Laporan::with(['pelapor', 'vendor', 'admin'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->orderByRaw("case status when 'baru' then 0 when 'diproses' then 1 else 2 end")
                ->latest()
                ->latest('id_laporan')
                ->get(),
            'jumlah' => Laporan::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'statusAktif' => $status,
        ]);
    }

    public function update(Request $request, Laporan $laporan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Laporan::STATUS_LABEL))],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(fn () => $laporan->update([...$data, 'id_admin' => $request->user()->id_user]));

        return back()->with('status', 'Status laporan #'.$laporan->id_laporan.' diubah menjadi '.$laporan->status_label.'.');
    }

    public function bukti(Laporan $laporan): StreamedResponse
    {
        abort_unless($laporan->bukti_path && Storage::disk('local')->exists($laporan->bukti_path), 404);

        return Storage::disk('local')->response($laporan->bukti_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function vendorDariTarget(string $jenis, int $id): ?Vendor
    {
        return match ($jenis) {
            'profil' => Vendor::find($id),
            'portofolio' => Portofolio::find($id)?->vendor,
            'ulasan' => Ulasan::find($id)?->vendor,
            default => null,
        };
    }
}
