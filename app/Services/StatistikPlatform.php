<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Vendor;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * US-17 — data dashboard statistik platform dan akun berisiko. Dihitung ulang setiap kali halaman dibuka.
 */
class StatistikPlatform
{
    /** Vendor dianggap berisiko bila menerima laporan sebanyak ini atau lebih. */
    public const AMBANG_LAPORAN = 3;

    public const MAKS_WILAYAH = 8;

    public function data(): array
    {
        return [
            'stats' => [
                'terdaftar' => Vendor::count(),
                'terverifikasi' => Vendor::where('status_verifikasi', Vendor::TERVERIFIKASI)->count(),
                'menunggu' => Vendor::where('status_verifikasi', Vendor::MENUNGGU)->count(),
                'ditolak' => Vendor::where('status_verifikasi', Vendor::DITOLAK)->count(),
                'laporanBaru' => Laporan::where('status', Laporan::BARU)->count(),
            ],
            'wilayah' => $this->persebaranWilayah(),
            'akunBerisiko' => Vendor::with('user')
                ->has('laporan', '>=', self::AMBANG_LAPORAN)
                ->withCount([
                    'laporan as jumlah_laporan',
                    'laporan as laporan_terbuka' => fn ($query) => $query->where('status', '!=', Laporan::SELESAI),
                ])
                ->orderByDesc('jumlah_laporan')
                ->orderBy('nama_usaha')
                ->limit(10)
                ->get(),
            'diperbarui' => now(),
        ];
    }

    /** Persebaran vendor berdasarkan wilayah layanan (huruf besar/kecil dan spasi diabaikan). */
    private function persebaranWilayah(): Collection
    {
        $baris = Vendor::query()
            ->selectRaw('lower(trim(lokasi_layanan)) as kunci, count(*) as total')
            ->selectRaw("sum(case when status_verifikasi = 'terverifikasi' then 1 else 0 end) as terverifikasi")
            ->groupByRaw('lower(trim(lokasi_layanan))')
            ->orderByDesc('total')
            ->orderBy('kunci')
            ->get()
            ->map(fn ($row) => [
                'wilayah' => Str::title($row->kunci),
                'total' => (int) $row->total,
                'terverifikasi' => (int) $row->terverifikasi,
            ]);

        if ($baris->count() <= self::MAKS_WILAYAH) {
            return $baris;
        }

        $lainnya = $baris->slice(self::MAKS_WILAYAH - 1);

        return $baris->take(self::MAKS_WILAYAH - 1)->push([
            'wilayah' => 'Lainnya ('.$lainnya->count().' wilayah)',
            'total' => $lainnya->sum('total'),
            'terverifikasi' => $lainnya->sum('terverifikasi'),
        ]);
    }
}
