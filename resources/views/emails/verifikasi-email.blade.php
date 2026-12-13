<!DOCTYPE html>
<html lang="id">
<body style="font-family: Arial, sans-serif; color: #25334a; line-height: 1.6;">
    <p>Halo {{ $user->nama }},</p>
    <p>Terima kasih telah mendaftar di KolaboraEO. Konfirmasi email Anda melalui tautan berikut agar akun terverifikasi dan dapat memberi ulasan vendor:</p>
    <p><a href="{{ $tautan }}">{{ $tautan }}</a></p>
    <p>Tautan berlaku selama {{ \App\Http\Controllers\VerifikasiEmailController::MASA_BERLAKU_MENIT }} menit. Abaikan email ini jika Anda tidak merasa mendaftar.</p>
    <p>— Tim KolaboraEO</p>
</body>
</html>
