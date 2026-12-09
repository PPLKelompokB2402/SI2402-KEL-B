<?php

namespace App\Http\Controllers;

use App\Models\KategoriLayanan;
use App\Models\Vendor;
use App\Support\KalenderBulan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-04 katalog vendor terverifikasi, PBI-05 pencarian & filter,
 * PBI-06 detail vendor, US-13 perbandingan vendor.
 */
class CatalogController extends Controller
{
    public const MIN_BANDING = 2;

    public const MAKS_BANDING = 3;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'harga_min' => ['nullable', 'numeric', 'min:0'],
            'harga_max' => ['nullable', 'numeric', 'min:0', 'gte:harga_min'],
            'urut' => ['nullable', 'in:relevan,harga'],
        ]);

        $vendors = $this->baseQuery()
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($search) use ($term) {
                    $search->where('nama_usaha', 'like', "%{$term}%")
                        ->orWhere('deskripsi_usaha', 'like', "%{$term}%")
                        ->orWhereHas('kategori', fn ($kategori) => $kategori->where('nama_kategori', 'like', "%{$term}%"));
                });
            })
            ->when($filters['kategori'] ?? null, fn ($query, $id) => $query->where('id_kategori', $id))
            ->when($filters['lokasi'] ?? null, fn ($query, $lokasi) => $query->where('lokasi_layanan', 'like', "%{$lokasi}%"))
            ->when(isset($filters['harga_min']), fn ($query) => $query->where('kisaran_harga', '>=', $filters['harga_min']))
            ->when(isset($filters['harga_max']), fn ($query) => $query->where('kisaran_harga', '<=', $filters['harga_max']))
            ->when(($filters['urut'] ?? null) === 'harga', fn ($query) => $query->orderBy('kisaran_harga'))
            ->orderBy('nama_usaha')
            ->paginate(6)
            ->withQueryString();

        return view('customer.index', [
            'vendors' => $vendors,
            'kategori' => KategoriLayanan::orderBy('nama_kategori')->get(),
            'filters' => $filters,
            'dibandingkan' => $this->daftarBanding($request),
        ]);
    }

    public function show(Request $request, Vendor $vendor): View
    {
        return $this->detail($request, $vendor, 'show');
    }

    public function portofolio(Request $request, Vendor $vendor): View
    {
        return $this->detail($request, $vendor, 'portofolio');
    }

    public function harga(Request $request, Vendor $vendor): View
    {
        return $this->detail($request, $vendor, 'harga');
    }

    public function ulasan(Request $request, Vendor $vendor): View
    {
        return $this->detail($request, $vendor, 'ulasan');
    }

    private function detail(Request $request, Vendor $vendor, string $tab): View
    {
        abort_unless($vendor->status_verifikasi === Vendor::TERVERIFIKASI, 404);

        $vendor->load([
            'kategori',
            'user',
            'portofolio',
        ])->loadAvg('ulasan', 'rating')->loadCount('ulasan');

        if ($tab === 'ulasan') {
            $vendor->load('ulasan.pelanggan.user');
        }

        return view('customer.'.$tab, [
            'vendor' => $vendor,
            'activeTab' => $tab,
            'dibandingkan' => in_array($vendor->id_vendor, $this->daftarBanding($request), true),
            'kalender' => $tab === 'show' ? KalenderBulan::untuk($vendor, $request->query('bulan')) : null,
            'statusUlasan' => $tab === 'ulasan' ? $this->statusUlasan($request, $vendor) : null,
        ]);
    }

    /** US-13 — tabel perbandingan 2 sampai 3 vendor yang dipilih (disimpan di sesi). */
    public function bandingkan(Request $request): View
    {
        $ids = $this->daftarBanding($request);
        $vendors = Vendor::terverifikasi()->with('kategori', 'portofolio')->whereIn('id_vendor', $ids)->get()
            ->sortBy(fn ($vendor) => array_search($vendor->id_vendor, $ids, true))->values();
        // Vendor yang sudah tidak terverifikasi otomatis keluar dari daftar.
        $request->session()->put('bandingkan', $vendors->pluck('id_vendor')->all());

        return view('customer.bandingkan', [
            'vendors' => $vendors,
            'pilihan' => $vendors->count() < self::MAKS_BANDING
                ? Vendor::terverifikasi()->whereNotIn('id_vendor', $vendors->pluck('id_vendor'))->orderBy('nama_usaha')->get(['id_vendor', 'nama_usaha', 'lokasi_layanan'])
                : collect(),
        ]);
    }

    /** US-13 — menambah vendor dari halaman perbandingan (pilihan dropdown). */
    public function tambahBanding(Request $request): RedirectResponse
    {
        $data = $request->validate(['id_vendor' => ['required', 'integer']], ['id_vendor.required' => 'Pilih vendor yang ingin ditambahkan.']);
        $vendor = Vendor::terverifikasi()->find($data['id_vendor']);
        if (! $vendor) {
            return back()->withErrors(['id_vendor' => 'Vendor tidak ditemukan di katalog.']);
        }

        return $this->simpanBanding($request, $vendor, true);
    }

    /** US-13 — tombol Bandingkan di katalog/detail: menambah atau menghapus vendor dari perbandingan. */
    public function toggleBanding(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($vendor->status_verifikasi === Vendor::TERVERIFIKASI, 404);

        return $this->simpanBanding($request, $vendor, ! in_array($vendor->id_vendor, $this->daftarBanding($request), true));
    }

    private function simpanBanding(Request $request, Vendor $vendor, bool $tambah): RedirectResponse
    {
        $daftar = $this->daftarBanding($request);

        if (! $tambah) {
            $daftar = array_values(array_diff($daftar, [$vendor->id_vendor]));
            $pesan = $vendor->nama_usaha.' dihapus dari perbandingan.';
        } elseif (in_array($vendor->id_vendor, $daftar, true)) {
            $pesan = $vendor->nama_usaha.' sudah ada di perbandingan.';
        } elseif (count($daftar) >= self::MAKS_BANDING) {
            return back()->withErrors(['bandingkan' => 'Maksimal '.self::MAKS_BANDING.' vendor dapat dibandingkan sekaligus. Hapus salah satu vendor terlebih dahulu.']);
        } else {
            $daftar[] = $vendor->id_vendor;
            $pesan = $vendor->nama_usaha.' ditambahkan ke perbandingan ('.count($daftar).'/'.self::MAKS_BANDING.').';
        }

        $request->session()->put('bandingkan', $daftar);

        return back()->with('status', $pesan);
    }

    /** US-14 — siapa yang sedang membuka halaman ulasan: tamu, bukan pelanggan, belum verifikasi, sudah mengulas, atau boleh mengulas. */
    private function statusUlasan(Request $request, Vendor $vendor): string
    {
        $user = $request->user('web');

        return match (true) {
            ! $user => 'tamu',
            $user->role !== \App\Models\User::ROLE_PELANGGAN => 'bukan-pelanggan',
            ! $user->emailTerverifikasi() => 'belum-verifikasi',
            $vendor->ulasan->contains('id_pelanggan', $user->id_user) => 'sudah-mengulas',
            default => 'boleh',
        };
    }

    private function daftarBanding(Request $request): array
    {
        return array_values(array_map('intval', (array) $request->session()->get('bandingkan', [])));
    }

    private function baseQuery()
    {
        return Vendor::terverifikasi()
            ->with([
                'kategori',
                'portofolio',
                'user',
            ]);
    }
}
