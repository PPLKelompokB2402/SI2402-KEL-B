@extends('layouts.admin')

@section('title', 'Laporan pengguna')

@section('portal-content')
    <section class="portal-page">
        <div class="admin-page-heading"><div><span class="section-kicker">Admin console</span><h1>Laporan pengguna</h1><p>Tinjau profil, portofolio, dan ulasan yang dilaporkan, lalu perbarui status tindak lanjutnya.</p></div></div>
        <nav class="report-status-tabs" aria-label="Filter status laporan">
            <a class="{{ $statusAktif === null ? 'active' : '' }}" href="{{ route('admin.laporan') }}">Semua <span>{{ $jumlah->sum() }}</span></a>
            @foreach(\App\Models\Laporan::STATUS_LABEL as $kode => $label)
                <a class="{{ $statusAktif === $kode ? 'active' : '' }}" href="{{ route('admin.laporan', ['status' => $kode]) }}">{{ $label }} <span>{{ $jumlah[$kode] ?? 0 }}</span></a>
            @endforeach
        </nav>
        <section class="portal-panel admin-list-panel">
            <div class="panel-heading"><div><h2>Daftar laporan</h2><p>{{ $laporan->count() }} laporan ditampilkan</p></div></div>
            <div class="report-rows">
                @forelse($laporan as $item)
                    @php($target = $item->target())
                    <article class="report-row" id="laporan-{{ $item->id_laporan }}">
                        <div class="report-row-head">
                            <div>
                                <strong>#{{ $item->id_laporan }} · {{ $item->target_label }} — {{ $item->vendor->nama_usaha }}</strong>
                                <small>Dilaporkan {{ $item->pelapor?->nama ?? 'pengguna terhapus' }} · {{ $item->created_at->format('d M Y, H:i') }}</small>
                            </div>
                            <span class="status-tag {{ $item->status }}">{{ $item->status_label }}</span>
                        </div>
                        <dl class="report-detail">
                            <div><dt>Alasan</dt><dd>{{ $item->alasan }}</dd></div>
                            <div><dt>Konten dilaporkan</dt><dd>
                                @if(! $target)
                                    <span class="muted">Konten sudah dihapus</span>
                                @elseif($item->jenis_target === 'profil')
                                    <a href="{{ route('vendors.show', $item->vendor) }}" target="_blank" rel="noopener">Lihat profil vendor ↗</a>
                                @elseif($item->jenis_target === 'portofolio')
                                    <a href="{{ route('media.portofolio', $target) }}" target="_blank" rel="noopener">{{ $target->judul_proyek }} ↗</a>
                                @else
                                    “{{ \Illuminate\Support\Str::limit($target->komentar, 120) }}” — {{ $target->pelanggan->user->nama }} (★ {{ $target->rating }})
                                @endif
                            </dd></div>
                            <div><dt>Deskripsi</dt><dd>{{ $item->deskripsi ?: '—' }}</dd></div>
                            <div><dt>Bukti</dt><dd>@if($item->bukti_path)<a href="{{ route('admin.laporan.bukti', $item) }}" target="_blank" rel="noopener">Lihat bukti ↗</a>@else — @endif</dd></div>
                            @if($item->admin)<div><dt>Ditangani</dt><dd>{{ $item->admin->nama }} · {{ $item->updated_at->format('d M Y, H:i') }}</dd></div>@endif
                        </dl>
                        <form method="POST" action="{{ route('admin.laporan.update', $item) }}" class="report-action-form">@csrf @method('PATCH')
                            <select name="status" aria-label="Status laporan #{{ $item->id_laporan }}">
                                @foreach(\App\Models\Laporan::STATUS_LABEL as $kode => $label)<option value="{{ $kode }}" @selected($item->status === $kode)>{{ $label }}</option>@endforeach
                            </select>
                            <input name="catatan_admin" maxlength="1000" value="{{ $item->catatan_admin }}" placeholder="Catatan tindak lanjut (opsional)">
                            <button class="button button-dark" type="submit">Simpan status</button>
                        </form>
                    </article>
                @empty
                    <div class="empty-cell">Belum ada laporan{{ $statusAktif ? ' dengan status '.\App\Models\Laporan::STATUS_LABEL[$statusAktif] : '' }}.</div>
                @endforelse
            </div>
        </section>
    </section>
@endsection
