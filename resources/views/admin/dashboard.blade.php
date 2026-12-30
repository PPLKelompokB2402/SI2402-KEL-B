@extends('layouts.admin')

@section('title', 'Admin console')

@section('portal-content')
    <section class="portal-page admin-dashboard-page">
        <div class="admin-page-heading">
            <div><span class="section-kicker">Admin console</span><h1>Halo, {{ auth()->user()->nama }}</h1><p>Pantau kondisi platform dan tindak lanjuti hal yang perlu ditangani.</p></div>
            <span class="last-updated">Data per {{ $diperbarui->format('d M Y, H:i') }}</span>
        </div>

        <div class="portal-stats admin-overview-stats">
            <article><span class="metric-icon"><x-icon name="store" /></span><strong>{{ number_format($stats['terdaftar'], 0, ',', '.') }}</strong><span>Vendor terdaftar</span></article>
            <article><span class="metric-icon"><x-icon name="shield" /></span><small class="metric-trend">{{ $stats['terdaftar'] ? round($stats['terverifikasi'] / $stats['terdaftar'] * 100) : 0 }}%</small><strong>{{ number_format($stats['terverifikasi'], 0, ',', '.') }}</strong><span>Vendor terverifikasi</span></article>
            <article><span class="metric-icon"><x-icon name="clock" /></span>@if($stats['menunggu'])<small class="metric-warning">Perlu aksi</small>@endif<strong>{{ number_format($stats['menunggu'], 0, ',', '.') }}</strong><span>Menunggu verifikasi</span></article>
            <article><span class="metric-icon"><x-icon name="flag" /></span>@if($stats['laporanBaru'])<small class="metric-warning">Baru</small>@endif<strong>{{ number_format($stats['laporanBaru'], 0, ',', '.') }}</strong><span>Laporan baru</span></article>
        </div>

        <div class="admin-stats-grid">
            <section class="portal-panel admin-list-panel">
                <div class="panel-heading"><div><h2>Persebaran vendor per wilayah</h2><p>Berdasarkan lokasi layanan seluruh vendor terdaftar</p></div></div>
                @php($maks = max(1, $wilayah->max('total') ?? 1))
                <div class="region-bars">
                    @forelse($wilayah as $baris)
                        <div class="region-row">
                            <div class="region-label"><strong>{{ $baris['wilayah'] }}</strong><small>{{ $baris['terverifikasi'] }} terverifikasi</small></div>
                            <div class="region-track" role="img" aria-label="{{ $baris['wilayah'] }}: {{ $baris['total'] }} vendor"><span style="width: {{ round($baris['total'] / $maks * 100) }}%"></span></div>
                            <strong class="region-total">{{ $baris['total'] }}</strong>
                        </div>
                    @empty
                        <p class="muted">Belum ada vendor terdaftar.</p>
                    @endforelse
                </div>
            </section>

            <section class="portal-panel admin-list-panel risk-panel">
                <div class="panel-heading"><div><h2>Akun berisiko</h2><p>Vendor dengan {{ \App\Services\StatistikPlatform::AMBANG_LAPORAN }} laporan atau lebih</p></div><a href="{{ route('admin.laporan') }}">Lihat laporan →</a></div>
                @forelse($akunBerisiko as $vendor)
                    <div class="risk-row">
                        <span class="avatar">{{ $vendor->user->inisial }}</span>
                        <div><strong>{{ $vendor->nama_usaha }}</strong><small>{{ $vendor->user->nama }} · {{ $vendor->user->email }} · {{ $vendor->status_label }}</small></div>
                        <span class="status-tag ditolak" title="{{ $vendor->laporan_terbuka }} belum selesai ditangani">{{ $vendor->jumlah_laporan }} laporan</span>
                        <a class="button button-outline" href="{{ route('admin.vendor', ['q' => $vendor->user->email]) }}">Tinjau</a>
                    </div>
                @empty
                    <p class="muted">Tidak ada vendor yang banyak dilaporkan.</p>
                @endforelse
            </section>
        </div>

        <div class="admin-shortcuts">
            <a href="{{ route('admin.verifikasi') }}"><span><x-icon name="shield" /></span><strong>Verifikasi vendor</strong><small>Tinjau dokumen legalitas</small></a>
            <a href="{{ route('admin.vendor') }}"><span><x-icon name="store" /></span><strong>Kelola vendor</strong><small>Hapus akun vendor yang melanggar</small></a>
            <a href="{{ route('admin.laporan') }}"><span><x-icon name="flag" /></span><strong>Laporan pengguna</strong><small>Tinjau konten yang dilaporkan</small></a>
            <a href="{{ route('admin.kategori') }}"><span><x-icon name="briefcase" /></span><strong>Kategori layanan</strong><small>Kelola kategori katalog</small></a>
            <a href="{{ route('admin.administrator') }}"><span><x-icon name="users" /></span><strong>Administrator</strong><small>Buat dan nonaktifkan admin</small></a>
            <a href="{{ route('admin.audit-log') }}"><span><x-icon name="file" /></span><strong>Audit log</strong><small>Riwayat perubahan data sensitif</small></a>
        </div>
    </section>
@endsection
