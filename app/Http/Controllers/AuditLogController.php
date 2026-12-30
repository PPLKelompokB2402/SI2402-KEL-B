<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * US-16 — super admin melihat daftar audit log (hanya baca; tidak ada rute ubah/hapus).
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'aksi' => ['nullable', 'string', 'max:60'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return view('super-admin.audit-log', [
            'logs' => AuditLog::with('pelaku')
                ->when($filter['aksi'] ?? null, fn ($query, $aksi) => $query->where('aksi', $aksi))
                ->when($filter['q'] ?? null, fn ($query, $q) => $query->where(function ($cari) use ($q) {
                    $cari->where('keterangan', 'like', "%{$q}%")
                        ->orWhereHas('pelaku', fn ($pelaku) => $pelaku->where('nama', 'like', "%{$q}%"));
                }))
                ->latest('created_at')
                ->latest('id_audit')
                ->paginate(25)
                ->withQueryString(),
            'filter' => $filter,
        ]);
    }
}
