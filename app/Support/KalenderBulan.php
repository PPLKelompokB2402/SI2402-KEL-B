<?php

namespace App\Support;

use App\Models\Vendor;
use Illuminate\Support\Carbon;

/**
 * US-12 — data satu bulan kalender ketersediaan untuk ditampilkan (portal vendor & halaman detail).
 */
class KalenderBulan
{
    public static function untuk(Vendor $vendor, ?string $bulan): array
    {
        $awal = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $bulan)
            ? Carbon::createFromFormat('!Y-m', $bulan)
            : now()->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $status = $vendor->kalender()
            ->whereDate('tanggal', '>=', $awal->toDateString())
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->get()
            ->mapWithKeys(fn ($item) => [$item->tanggal->toDateString() => $item->status]);

        return [
            'awal' => $awal,
            'status' => $status,
            'sebelum' => $awal->copy()->subMonth()->format('Y-m'),
            'berikut' => $awal->copy()->addMonth()->format('Y-m'),
        ];
    }
}
