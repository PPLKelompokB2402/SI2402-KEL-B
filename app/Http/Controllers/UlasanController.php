<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * US-14 — pelanggan terverifikasi memberi rating (1-5) dan komentar; satu ulasan per vendor.
 */
class UlasanController extends Controller
{
    public function store(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($vendor->status_verifikasi === Vendor::TERVERIFIKASI, 404);
        $user = $request->user();

        if (! $user->emailTerverifikasi()) {
            return back()->withErrors(['ulasan' => 'Verifikasi email akun Anda terlebih dahulu untuk memberi ulasan.']);
        }

        $pelanggan = $user->pelanggan()->firstOrCreate([]);
        if ($vendor->ulasan()->where('id_pelanggan', $pelanggan->id_pelanggan)->exists()) {
            return back()->withErrors(['ulasan' => 'Anda sudah memberi ulasan untuk vendor ini.']);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
            'rating.integer' => 'Rating harus berupa angka 1 sampai 5.',
            'rating.between' => 'Rating harus bernilai 1 sampai 5.',
            'komentar.required' => 'Komentar ulasan wajib diisi.',
            'komentar.min' => 'Komentar minimal 10 karakter.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $vendor->ulasan()->create([...$data, 'id_pelanggan' => $pelanggan->id_pelanggan]);

        return redirect()->route('vendors.ulasan', $vendor)->with('status', 'Terima kasih, ulasan Anda telah ditambahkan.');
    }
}
