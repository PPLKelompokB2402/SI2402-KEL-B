<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * US-16 — catatan audit perubahan data sensitif (tabel audit_logs).
 * Catatan bersifat permanen: tidak dapat diubah atau dihapus melalui aplikasi.
 */
class AuditLog extends Model
{
    public const AKSI_LABEL = [
        'vendor.status_verifikasi' => 'Status verifikasi vendor',
        'admin.dibuat' => 'Akun admin dibuat',
        'admin.diubah' => 'Akun admin diubah',
        'admin.dinonaktifkan' => 'Akun admin dinonaktifkan',
        'admin.diaktifkan' => 'Akun admin diaktifkan',
        'admin.dihapus' => 'Akun admin dihapus',
        'vendor.dihapus' => 'Akun vendor dihapus',
    ];

    protected $table = 'audit_logs';

    protected $primaryKey = 'id_audit';

    public const UPDATED_AT = null;

    protected $fillable = ['id_admin', 'aksi', 'entitas', 'id_entitas', 'keterangan'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Catatan audit log tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Catatan audit log tidak dapat dihapus.'));
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin', 'id_user');
    }

    public function getAksiLabelAttribute(): string
    {
        return self::AKSI_LABEL[$this->aksi] ?? $this->aksi;
    }
}
