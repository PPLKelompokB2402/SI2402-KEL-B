<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * US-15 — laporan konten mencurigakan (profil vendor, portofolio, atau ulasan).
 */
class Laporan extends Model
{
    public const BARU = 'baru';
    public const DIPROSES = 'diproses';
    public const SELESAI = 'selesai';

    public const STATUS_LABEL = [
        self::BARU => 'Baru',
        self::DIPROSES => 'Diproses',
        self::SELESAI => 'Selesai',
    ];

    public const TARGET_LABEL = [
        'profil' => 'Profil vendor',
        'portofolio' => 'Portofolio',
        'ulasan' => 'Ulasan',
    ];

    public const ALASAN = [
        'Penipuan',
        'Informasi palsu',
        'Konten tidak pantas',
        'Portofolio bukan karya sendiri',
        'Ulasan palsu atau menyesatkan',
        'Lainnya',
    ];

    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_pelapor', 'id_vendor', 'jenis_target', 'id_target', 'alasan', 'deskripsi', 'bukti_path',
        'status', 'catatan_admin', 'id_admin',
    ];

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pelapor', 'id_user');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin', 'id_user');
    }

    /** Objek yang dilaporkan (Vendor, Portofolio, atau Ulasan); null bila sudah dihapus. */
    public function target(): ?Model
    {
        return match ($this->jenis_target) {
            'profil' => $this->vendor,
            'portofolio' => Portofolio::find($this->id_target),
            'ulasan' => Ulasan::with('pelanggan.user')->find($this->id_target),
            default => null,
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function getTargetLabelAttribute(): string
    {
        return self::TARGET_LABEL[$this->jenis_target] ?? $this->jenis_target;
    }
}
