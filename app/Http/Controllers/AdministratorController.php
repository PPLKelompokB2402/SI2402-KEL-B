<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * US-11 — administrator mengelola akun administrator lain: membuat akun baru serta
 * menonaktifkan/mengaktifkan kembali. Minimal satu administrator harus tetap aktif.
 * Pembuatan dan perubahan status akun tercatat di audit log (US-16).
 */
class AdministratorController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.administrator', [
            'admins' => User::where('role', User::ROLE_ADMIN)
                ->orderByDesc('status_aktif')
                ->orderBy('nama')
                ->get(),
            'jumlahAktif' => $this->jumlahAdminAktif(),
        ]);
    }

    /** AC-01: membuat akun administrator baru yang langsung aktif. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], ['nama' => 'nama administrator', 'password' => 'kata sandi']);
        $pelaku = $request->user();

        DB::transaction(function () use ($data, $pelaku): void {
            $admin = User::create([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'password_hash' => $data['password'],
                'role' => User::ROLE_ADMIN,
                'status_aktif' => true,
            ]);
            $admin->administrator()->create(['level_admin' => 'operasional']);
            $this->audit->catat($pelaku, 'admin.dibuat', 'users', $admin->id_user, "Membuat akun administrator {$admin->nama} ({$admin->email}).");
        });

        return back()->with('status', 'Akun administrator '.$data['nama'].' berhasil dibuat.');
    }

    /** AC-02 & AC-05: menonaktifkan administrator lain atau mengaktifkannya kembali. */
    public function ubahStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_ADMIN, 404);
        $data = $request->validate(['status_aktif' => ['required', 'boolean']]);
        $aktif = (bool) $data['status_aktif'];
        $pelaku = $request->user();

        if (! $aktif) {
            if ($user->is($pelaku)) {
                return back()->withErrors(['status_aktif' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
            }
            if ($user->status_aktif && $this->jumlahAdminAktif() <= 1) {
                return back()->withErrors(['status_aktif' => 'Minimal satu akun administrator harus tetap aktif.']);
            }
        }

        if ($user->status_aktif === $aktif) {
            return back()->with('status', 'Akun administrator '.$user->nama.' sudah '.($aktif ? 'aktif.' : 'nonaktif.'));
        }

        DB::transaction(function () use ($user, $aktif, $pelaku): void {
            $user->update(['status_aktif' => $aktif]);
            $this->audit->catat($pelaku, $aktif ? 'admin.diaktifkan' : 'admin.dinonaktifkan', 'users', $user->id_user, sprintf(
                '%s akun administrator %s (%s).', $aktif ? 'Mengaktifkan kembali' : 'Menonaktifkan', $user->nama, $user->email,
            ));
        });

        return back()->with('status', 'Akun administrator '.$user->nama.' '.($aktif ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
    }

    private function jumlahAdminAktif(): int
    {
        return User::where('role', User::ROLE_ADMIN)->where('status_aktif', true)->count();
    }
}
