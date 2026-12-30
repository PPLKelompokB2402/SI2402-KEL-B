@extends('layouts.app')

@section('title', 'Bandingkan Vendor — KolaboraEO')

@section('content')
    @php($maks = \App\Http\Controllers\CatalogController::MAKS_BANDING)
    <section class="container compare-page">
        <div class="breadcrumbs"><a href="{{ route('vendors.index') }}">Vendor</a><span>/</span><span>Bandingkan</span></div>
        <div class="section-heading"><span class="section-kicker">Pilih dengan yakin</span><h1>Bandingkan vendor</h1><p>Lihat harga, spesifikasi layanan, garansi, dan lokasi 2 sampai {{ $maks }} vendor secara berdampingan.</p></div>

        @if($vendors->count() < \App\Http\Controllers\CatalogController::MIN_BANDING)
            <div class="compare-notice" role="status">Pilih minimal 2 vendor untuk dibandingkan. Saat ini {{ $vendors->count() }} vendor dipilih.</div>
        @endif

        @if($pilihan->isNotEmpty())
            <form method="POST" action="{{ route('vendors.bandingkan.tambah') }}" class="compare-picker">@csrf
                <label>Tambah vendor ({{ $vendors->count() }}/{{ $maks }})
                    <select name="id_vendor" required>
                        <option value="">Pilih vendor dari katalog</option>
                        @foreach($pilihan as $item)
                            <option value="{{ $item->id_vendor }}">{{ $item->nama_usaha }} — {{ $item->lokasi_layanan }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button button-dark" type="submit">＋ Tambah ke perbandingan</button>
            </form>
        @endif

        @if($vendors->count() >= \App\Http\Controllers\CatalogController::MIN_BANDING)
            <div class="comparison-table-wrap"><table class="comparison-table">
                <thead><tr><th>Informasi</th>
                    @foreach($vendors as $vendor)
                        <th><div class="compare-vendor-header">
                            <form class="compare-remove" method="POST" action="{{ route('vendors.bandingkan.toggle', $vendor) }}">@csrf<button type="submit" aria-label="Hapus {{ $vendor->nama_usaha }} dari perbandingan" title="Hapus dari perbandingan">×</button></form>
                            <a href="{{ route('vendors.show', $vendor) }}"><span class="compare-vendor-cover" @if($vendor->sampul_url) style="--cover: url('{{ $vendor->sampul_url }}')" @endif></span></a>
                            <span class="category-tag">{{ $vendor->kategori->nama_kategori }}</span>
                            <strong>{{ $vendor->nama_usaha }}</strong>
                        </div></th>
                    @endforeach
                </tr></thead>
                <tbody>
                    <tr><th>Harga</th>@foreach($vendors as $vendor)<td>Mulai {{ $vendor->harga_format }}</td>@endforeach</tr>
                    <tr><th>Spesifikasi layanan</th>@foreach($vendors as $vendor)<td class="wrap-cell">{!! $vendor->spesifikasi_layanan ? nl2br(e($vendor->spesifikasi_layanan)) : '<span class="muted">Belum diisi vendor</span>' !!}</td>@endforeach</tr>
                    <tr><th>Garansi</th>@foreach($vendors as $vendor)<td class="wrap-cell">{!! $vendor->garansi ? e($vendor->garansi) : '<span class="muted">Belum diisi vendor</span>' !!}</td>@endforeach</tr>
                    <tr><th>Lokasi</th>@foreach($vendors as $vendor)<td>{{ $vendor->lokasi_layanan }}</td>@endforeach</tr>
                    <tr><th></th>@foreach($vendors as $vendor)<td><a class="button button-outline" href="{{ route('vendors.show', $vendor) }}">Lihat detail</a></td>@endforeach</tr>
                </tbody>
            </table></div>
        @elseif($vendors->isNotEmpty())
            <div class="compare-selected">
                @foreach($vendors as $vendor)
                    <div class="compare-chip"><strong>{{ $vendor->nama_usaha }}</strong><small>{{ $vendor->lokasi_layanan }}</small>
                        <form method="POST" action="{{ route('vendors.bandingkan.toggle', $vendor) }}">@csrf<button class="text-button" type="submit">Hapus</button></form>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state"><div>⇄</div><h3>Belum ada vendor yang dipilih</h3><p>Tekan tombol "Bandingkan" pada kartu vendor di katalog atau di halaman detail vendor.</p><a class="button button-dark" href="{{ route('vendors.index') }}">Ke katalog vendor</a></div>
        @endif
    </section>
@endsection
