<?php

namespace App\Http\Controllers;

use App\Models\DokumenLegalitas;
use App\Models\KalenderKetersediaan;
use App\Models\KategoriLayanan;
use App\Models\Portofolio;
use App\Models\Vendor;
use App\Services\WatermarkService;
use App\Support\KalenderBulan;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Portal vendor (satu akun dapat mengelola beberapa profil usaha):
 * PBI-01 profil usaha, PBI-02 unggah legalitas, PBI-03 portofolio + watermark,
 * US-12 kalender ketersediaan.
 */
class VendorPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $vendors = $user->vendors()
            ->with([
                'kategori',
                'dokumenLegalitas',
                'portofolio',
            ])
            ->orderBy('id_vendor')
            ->get();
        $vendor = $vendors->first();

        $checks = collect([
            ['label' => 'Profil usaha', 'complete' => (bool) $vendor],
            ['label' => 'Nomor WhatsApp', 'complete' => filled($user->no_hp)],
            ['label' => 'Dokumen KTP', 'complete' => (bool) $vendor?->dokumenLegalitas->contains('jenis_dokumen', 'KTP')],
            ['label' => 'Dokumen NIB / SIUP', 'complete' => (bool) $vendor?->dokumenLegalitas->whereIn('jenis_dokumen', ['NIB', 'SIUP'])->isNotEmpty()],
            ['label' => 'Minimal satu portofolio', 'complete' => (bool) $vendor?->portofolio->isNotEmpty()],
        ]);

        return view('vendor.dashboard', [
            'vendors' => $vendors,
            'vendor' => $vendor,
            'checks' => $checks,
            'kelengkapan' => (int) round($checks->where('complete', true)->count() / $checks->count() * 100),
            'stats' => [
                'usaha' => $vendors->count(),
                'menunggu' => $vendors->where('status_verifikasi', Vendor::MENUNGGU)->count(),
                'portofolio' => $vendors->sum(fn ($item) => $item->portofolio->count()),
            ],
        ]);
    }

    /** Halaman "Usaha saya": daftar profil usaha dan form tambah usaha. */
    public function usaha(Request $request): View
    {
        return view('vendor.usaha', [
            'vendors' => $request->user()->vendors()->with([
                'kategori',
                'portofolio',
            ])->orderBy('id_vendor')->get(),
            'kategori' => KategoriLayanan::orderBy('nama_kategori')->get(),
        ]);
    }

    public function simpanUsaha(Request $request): RedirectResponse
    {
        $data = $this->validatedProfil($request);
        $user = $request->user();

        $vendor = DB::transaction(function () use ($user, $data) {
            $user->update(['no_hp' => $data['no_hp']]);
            $vendor = $user->vendors()->create([
                ...collect($data)->except('no_hp')->all(),
                'status_verifikasi' => Vendor::MENUNGGU,
            ]);

            return $vendor;
        });

        return redirect()->route('vendor.profil', ['vendor' => $vendor->id_vendor])
            ->with('status', 'Profil usaha ditambahkan. Unggah dokumen legalitas agar dapat diverifikasi.');
    }

    /** Halaman "Profil & legalitas" untuk satu usaha (dipilih lewat ?vendor=). */
    public function profil(Request $request): View|RedirectResponse
    {
        $vendors = $request->user()->vendors()->orderBy('id_vendor')->get();
        $vendor = $request->filled('vendor')
            ? $vendors->firstWhere('id_vendor', $request->integer('vendor'))
            : $vendors->first();

        if (! $vendor) {
            return redirect()->route('vendor.usaha')->with('status', 'Tambahkan profil usaha terlebih dahulu.');
        }

        return view('vendor.profil', [
            'vendors' => $vendors,
            'vendor' => $vendor->load('dokumenLegalitas'),
            'kategori' => KategoriLayanan::orderBy('nama_kategori')->get(),
        ]);
    }

    public function updateUsaha(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->authorizeOwner($request, $vendor);
        $data = $this->validatedProfil($request);
        $user = $request->user();

        DB::transaction(function () use ($user, $vendor, $data): void {
            $user->update(['no_hp' => $data['no_hp']]);
            // Setiap perubahan profil diajukan ulang untuk verifikasi admin.
            $vendor->update([...collect($data)->except('no_hp')->all(), 'status_verifikasi' => Vendor::MENUNGGU]);
        });

        return back()->with('status', 'Profil usaha disimpan dan diajukan untuk verifikasi.');
    }

    public function unggahLegalitas(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->authorizeOwner($request, $vendor);
        $data = $request->validate([
            'jenis_dokumen' => ['required', Rule::in(DokumenLegalitas::JENIS)],
            'no_dokumen' => ['required', 'string', 'max:50'],
            'berkas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $lama = $vendor->dokumenLegalitas()->where('jenis_dokumen', $data['jenis_dokumen'])->first();
        $path = $request->file('berkas')->store("legalitas/{$vendor->id_vendor}", 'local');

        DB::transaction(function () use ($vendor, $data, $path): void {
            $vendor->dokumenLegalitas()->updateOrCreate(
                ['jenis_dokumen' => $data['jenis_dokumen']],
                [
                    'no_dokumen' => $data['no_dokumen'],
                    'media_url' => $path,
                    'status_verifikasi' => DokumenLegalitas::MENUNGGU,
                    'catatan_admin' => null,
                    'id_admin' => null,
                ],
            );
            $vendor->update(['status_verifikasi' => Vendor::MENUNGGU]);
        });

        if ($lama) {
            Storage::disk('local')->delete($lama->media_url);
        }

        return redirect()->route('vendor.profil', ['vendor' => $vendor->id_vendor])
            ->with('status', 'Dokumen '.$data['jenis_dokumen'].' berhasil diunggah dan menunggu pemeriksaan admin.');
    }

    public function portofolio(Request $request): View
    {
        return view('vendor.portofolio', [
            'vendors' => $request->user()->vendors()->with('portofolio')->orderBy('id_vendor')->get(),
        ]);
    }

    public function simpanPortofolio(Request $request, Vendor $vendor, WatermarkService $watermark): RedirectResponse
    {
        $this->authorizeOwner($request, $vendor);
        $data = $request->validate([
            'judul_proyek' => ['required', 'string', 'max:120'],
            'deskripsi_proyek' => ['nullable', 'string', 'max:500'],
            'media' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $media = $watermark->simpanPortofolio($request->file('media'), $vendor->id_vendor, $vendor->nama_usaha);
        $portofolio = $vendor->portofolio()->create([
            'judul_proyek' => $data['judul_proyek'],
            'deskripsi_proyek' => $data['deskripsi_proyek'] ?? null,
            ...$media,
        ]);

        return back()->with('status', 'Portofolio ditambahkan dan watermark diterapkan otomatis.');
    }

    public function hapusPortofolio(Request $request, Portofolio $portofolio): RedirectResponse
    {
        $this->authorizeOwner($request, $portofolio->vendor);
        Storage::disk('local')->delete([$portofolio->media_url, $portofolio->media_watermark_url]);
        $portofolio->delete();

        return back()->with('status', 'Portofolio dihapus.');
    }

    /** US-12 — halaman kalender ketersediaan untuk satu usaha (dipilih lewat ?vendor=). */
    public function kalender(Request $request): View
    {
        $vendors = $request->user()->vendors()->orderBy('id_vendor')->get();
        $vendor = $request->filled('vendor')
            ? $vendors->firstWhere('id_vendor', $request->integer('vendor'))
            : $vendors->first();

        return view('vendor.kalender', [
            'vendors' => $vendors,
            'vendor' => $vendor,
            'kalender' => $vendor ? KalenderBulan::untuk($vendor, $request->query('bulan')) : null,
        ]);
    }

    /** US-12 — menandai satu tanggal atau rentang tanggal sebagai tersedia / penuh, atau menghapus tandanya. */
    public function simpanKalender(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->authorizeOwner($request, $vendor);
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai', 'before_or_equal:'.Carbon::parse($request->input('tanggal_mulai', 'today'))->addDays(61)->toDateString()],
            'status' => ['required', Rule::in([KalenderKetersediaan::TERSEDIA, KalenderKetersediaan::PENUH, 'hapus'])],
        ], [
            'tanggal_selesai.before_or_equal' => 'Rentang tanggal paling lama 62 hari.',
        ], [
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal akhir',
        ]);

        $mulai = Carbon::parse($data['tanggal_mulai']);
        $selesai = Carbon::parse($data['tanggal_selesai'] ?? $data['tanggal_mulai']);
        $jumlah = 0;

        DB::transaction(function () use ($vendor, $data, $mulai, $selesai, &$jumlah): void {
            for ($tanggal = $mulai->copy(); $tanggal->lte($selesai); $tanggal->addDay(), $jumlah++) {
                $ada = $vendor->kalender()->whereDate('tanggal', $tanggal)->first();
                if ($data['status'] === 'hapus') {
                    $ada?->delete();
                } elseif ($ada) {
                    $ada->update(['status' => $data['status']]);
                } else {
                    $vendor->kalender()->create(['tanggal' => $tanggal->toDateString(), 'status' => $data['status']]);
                }
            }
        });

        $keterangan = $data['status'] === 'hapus' ? 'dihapus tandanya' : 'ditandai '.KalenderKetersediaan::STATUS_LABEL[$data['status']];

        return redirect()->route('vendor.kalender', ['vendor' => $vendor->id_vendor, 'bulan' => $mulai->format('Y-m')])
            ->with('status', $jumlah.' tanggal '.$keterangan.'.');
    }

    private function validatedProfil(Request $request): array
    {
        return $request->validate([
            'nama_usaha' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'exists:kategori_layanan,id_kategori'],
            'deskripsi_usaha' => ['required', 'string', 'max:3000'],
            'lokasi_layanan' => ['required', 'string', 'max:150'],
            'kisaran_harga' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'spesifikasi_layanan' => ['nullable', 'string', 'max:2000'],
            'garansi' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ]);
    }

    private function authorizeOwner(Request $request, Vendor $vendor): void
    {
        abort_unless($vendor->id_user === $request->user()->id_user, 403);
    }
}
