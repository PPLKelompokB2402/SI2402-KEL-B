<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vendor extends Model
{
    public const MENUNGGU = 'menunggu';
    public const TERVERIFIKASI = 'terverifikasi';
    public const DITOLAK = 'ditolak';

    public const STATUS_LABEL = [
        self::MENUNGGU => 'Menunggu verifikasi',
        self::TERVERIFIKASI => 'Terverifikasi',
        self::DITOLAK => 'Ditolak',
    ];

    protected $table = 'vendor';

    protected $primaryKey = 'id_vendor';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'id_kategori',
        'nama_usaha',
        'deskripsi_usaha',
        'lokasi_layanan',
        'kisaran_harga',
        'spesifikasi_layanan',
        'garansi',
        'status_verifikasi',
    ];

    protected function casts(): array
    {
        return ['kisaran_harga' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriLayanan::class, 'id_kategori', 'id_kategori');
    }

    public function dokumenLegalitas(): HasMany
    {
        return $this->hasMany(DokumenLegalitas::class, 'id_vendor', 'id_vendor');
    }

    public function portofolio(): HasMany
    {
        return $this->hasMany(Portofolio::class, 'id_vendor', 'id_vendor')->latest('tanggal_unggah')->latest('id_portofolio');
    }

    /** US-12 — kalender ketersediaan milik usaha ini. */
    public function kalender(): HasMany
    {
        return $this->hasMany(KalenderKetersediaan::class, 'id_vendor', 'id_vendor')->orderBy('tanggal');
    }

    /** US-14 — ulasan pelanggan, terbaru di atas. */
    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'id_vendor', 'id_vendor')->latest('created_at')->latest('id_ulasan');
    }

    /** US-15 — laporan pengguna terkait usaha ini (profil, portofolio, ulasan). */
    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_vendor', 'id_vendor');
    }

    public function scopeTerverifikasi(Builder $query): Builder
    {
        return $query->where('status_verifikasi', self::TERVERIFIKASI);
    }

    public function getHargaFormatAttribute(): string
    {
        return 'Rp'.number_format((float) $this->kisaran_harga, 0, ',', '.');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABEL[$this->status_verifikasi] ?? $this->status_verifikasi;
    }

    public function getSampulUrlAttribute(): ?string
    {
        $portofolio = $this->relationLoaded('portofolio') ? $this->portofolio->first() : $this->portofolio()->first();

        return $portofolio ? route('media.portofolio', $portofolio) : null;
    }

    /** Link WhatsApp dari no_hp akun vendor agar pelanggan dapat menghubungi langsung. */
    public function getKontakUrlAttribute(): ?string
    {
        $nomor = preg_replace('/\D+/', '', (string) $this->user?->no_hp);
        if ($nomor === '') {
            return null;
        }
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        return 'https://wa.me/'.$nomor;
    }
}
