<?php

namespace App\Http\Controllers;

use App\Mail\VerifikasiEmailMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * US-14 — verifikasi email akun pelanggan (syarat memberi ulasan).
 */
class VerifikasiEmailController extends Controller
{
    public const MASA_BERLAKU_MENIT = 60;

    public static function kirim(User $user): void
    {
        $tautan = URL::temporarySignedRoute('verifikasi.email', now()->addMinutes(self::MASA_BERLAKU_MENIT), [
            'user' => $user->id_user,
            'hash' => sha1($user->email),
        ]);

        Mail::to($user->email)->send(new VerifikasiEmailMail($user, $tautan));
    }

    public function kirimUlang(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->emailTerverifikasi()) {
            return back()->with('status', 'Email Anda sudah terverifikasi.');
        }

        self::kirim($user);

        return back()->with('status', 'Tautan verifikasi dikirim ulang ke '.$user->email.'.');
    }

    public function verifikasi(Request $request, User $user, string $hash): RedirectResponse
    {
        abort_unless(hash_equals(sha1($user->email), $hash), 403);

        if (! $user->emailTerverifikasi()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect()->route('vendors.index')->with('status', 'Email berhasil diverifikasi. Akun Anda kini dapat memberi ulasan.');
    }
}
