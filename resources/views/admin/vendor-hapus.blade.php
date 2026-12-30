@extends('layouts.admin')

@section('title', 'Hapus akun vendor')

@section('portal-content')
    <section class="portal-page">
        <div class="breadcrumbs"><a href="{{ route('admin.vendor') }}">Kelola vendor</a><span>/</span><span>Hapus akun</span></div>
        <div class="admin-page-heading"><div><span class="section-kicker">Tindakan permanen</span><h1>Hapus akun vendor</h1><p>Akun <strong>{{ $akun->nama }}</strong> ({{ $akun->email }}) akan dihapus permanen dan tidak dapat dipulihkan.</p></div></div>
        <div class="delete-layout">
            <section class="portal-panel admin-list-panel">
                <div class="panel-heading"><div><h2>Data yang ikut dihapus</h2><p>Vendor hilang dari katalog dan pemilik tidak dapat login kembali.</p></div></div>
                @forelse($akun->vendors as $vendor)
                    <div class="delete-item">
                        <strong>{{ $vendor->nama_usaha }}</strong> <span class="status-tag {{ $vendor->status_verifikasi }}">{{ $vendor->status_label }}</span>
                        <ul>
                            <li>{{ $vendor->portofolio_count }} portofolio beserta berkas foto</li>
                            <li>{{ $vendor->dokumen_legalitas_count }} dokumen legalitas beserta berkasnya</li>
                            <li>{{ $vendor->kalender_count }} tanggal kalender ketersediaan</li>
                            <li>{{ $vendor->ulasan_count }} ulasan pelanggan</li>
                            <li>{{ $vendor->laporan_count }} laporan pengguna terkait usaha ini</li>
                        </ul>
                    </div>
                @empty
                    <p class="muted">Akun ini belum memiliki usaha.</p>
                @endforelse
                <p class="muted">Catatan penghapusan disimpan di audit log.</p>
            </section>
            <section class="portal-panel admin-list-panel danger-panel">
                <div class="panel-heading"><div><h2>Konfirmasi penghapusan</h2><p>Isi alasan dan ketik ulang email vendor.</p></div></div>
                <form method="POST" action="{{ route('admin.vendor.destroy', $akun) }}" class="stack-form">@csrf @method('DELETE')
                    <label>Alasan penghapusan<textarea name="alasan" rows="4" maxlength="500" placeholder="Contoh: Terbukti menipu pelanggan berdasarkan laporan #12 dan #15">{{ old('alasan') }}</textarea></label>
                    <label><span>Ketik <code>{{ $akun->email }}</code> untuk konfirmasi</span><input name="konfirmasi_email" value="{{ old('konfirmasi_email') }}" autocomplete="off"></label>
                    <button class="button button-danger-solid" type="submit">Hapus permanen akun vendor</button>
                    <a class="button button-outline" href="{{ route('admin.vendor') }}">Batal</a>
                </form>
            </section>
        </div>
    </section>
@endsection
