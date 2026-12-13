<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * US-12 — satu tanggal pada kalender ketersediaan vendor.
 */
class KalenderKetersediaan extends Model
{
    public const TERSEDIA = 'tersedia';
    public const PENUH = 'penuh';

    public const STATUS_LABEL = [
        self::TERSEDIA => 'Tersedia',
        self::PENUH => 'Penuh',
    ];

    public const DISCLAIMER = 'Informasi ketersediaan hanya gambaran awal dan bukan konfirmasi pemesanan. Hubungi vendor untuk memastikan jadwal.';

    protected $table = 'kalender_ketersediaan';

    protected $primaryKey = 'id_kalender';

    public const CREATED_AT = null;

    protected $fillable = ['id_vendor', 'tanggal', 'status'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }
}
