<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

/**
 * US-16 — mencatat otomatis pelaku, aksi, objek, dan waktu setiap perubahan data sensitif.
 */
class AuditLogger
{
    public function catat(?User $pelaku, string $aksi, string $entitas, ?int $idEntitas, string $keterangan): AuditLog
    {
        return AuditLog::create([
            'id_admin' => $pelaku?->id_user,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'id_entitas' => $idEntitas,
            'keterangan' => $keterangan,
        ]);
    }
}
