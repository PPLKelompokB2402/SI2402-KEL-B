{{-- US-15 — tombol & form Laporkan. Parameter: $jenis (profil|portofolio|ulasan), $id (id objek), $vendor, $label, $summaryClass --}}
@php($pengguna = auth('web')->user())
<details class="report-details" @if($errors->any() && old('jenis_target') === $jenis && (int) old('id_target') === (int) $id) open @endif>
    <summary class="{{ $summaryClass ?? 'button button-outline' }}">⚑ {{ $label ?? 'Laporkan' }}</summary>
    <div class="report-popover">
        @if(! $pengguna)
            <p>Masuk sebagai pelanggan atau vendor untuk mengirim laporan.</p>
            <a class="button button-dark full-button" href="{{ route('login') }}">Masuk</a>
        @elseif($pengguna->id_user === $vendor->id_user)
            <p>Anda tidak dapat melaporkan konten milik usaha Anda sendiri.</p>
        @else
            <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="stack-form">@csrf
                <input type="hidden" name="jenis_target" value="{{ $jenis }}">
                <input type="hidden" name="id_target" value="{{ $id }}">
                <strong>{{ $label ?? 'Laporkan' }}</strong>
                <label>Alasan laporan
                    <select name="alasan">
                        <option value="">Pilih alasan</option>
                        @foreach(\App\Models\Laporan::ALASAN as $alasan)<option value="{{ $alasan }}" @selected(old('alasan') === $alasan)>{{ $alasan }}</option>@endforeach
                    </select>
                </label>
                <label>Deskripsi<textarea name="deskripsi" rows="3" maxlength="2000" placeholder="Jelaskan apa yang mencurigakan">{{ old('jenis_target') === $jenis ? old('deskripsi') : '' }}</textarea></label>
                <label>Bukti pendukung (opsional)<input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf"></label>
                <small class="muted">Isi deskripsi atau lampirkan bukti (JPG/PNG/PDF, maks. 4 MB).</small>
                <button class="button button-dark" type="submit">Kirim laporan</button>
            </form>
        @endif
    </div>
</details>
