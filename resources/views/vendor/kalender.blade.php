@extends('layouts.portal')

@section('title', 'Kalender ketersediaan')

@section('portal-content')
    <section class="portal-page">
        <div class="portal-heading"><div><span class="section-kicker">Jadwal layanan</span><h1>Kalender ketersediaan</h1><p>Tandai tanggal sebagai Tersedia atau Penuh. Perubahan langsung tampil di halaman detail vendor sebagai gambaran awal bagi pelanggan.</p></div></div>
        @if(! $vendor)
            <div class="empty-state"><div>▦</div><h3>Tambahkan usaha terlebih dahulu</h3><p>Kalender ketersediaan diatur untuk setiap profil usaha.</p><a class="button button-dark" href="{{ route('vendor.usaha') }}">Kelola usaha</a></div>
        @else
            @if($vendors->count() > 1)
                <form method="GET" class="business-switcher">
                    <label>Usaha<select name="vendor" onchange="this.form.submit()">
                        @foreach($vendors as $item)
                            <option value="{{ $item->id_vendor }}" @selected($item->is($vendor))>{{ $item->nama_usaha }}</option>
                        @endforeach
                    </select></label>
                    <noscript><button class="button button-outline" type="submit">Pilih</button></noscript>
                </form>
            @endif
            <div class="calendar-manage-layout">
                <section class="portal-panel">
                    <div class="panel-heading"><div><h2>{{ $vendor->nama_usaha }}</h2><p>Kalender yang dilihat pelanggan</p></div></div>
                    @include('partials.kalender-bulan', ['urlBulan' => fn ($bulan) => route('vendor.kalender', ['vendor' => $vendor->id_vendor, 'bulan' => $bulan])])
                </section>
                <section class="portal-panel">
                    <div class="panel-heading"><div><h2>Tandai tanggal</h2><p>Isi tanggal akhir untuk menandai beberapa hari sekaligus.</p></div></div>
                    <form method="POST" action="{{ route('vendor.kalender.simpan', $vendor) }}" class="stack-form">@csrf @method('PUT')
                        <input type="hidden" name="bulan" value="{{ $kalender['awal']->format('Y-m') }}">
                        <label>Tanggal mulai<input type="date" name="tanggal_mulai" required min="{{ now()->toDateString() }}" value="{{ old('tanggal_mulai') }}"></label>
                        <label><span>Tanggal akhir <small class="muted">(opsional)</small></span><input type="date" name="tanggal_selesai" min="{{ now()->toDateString() }}" value="{{ old('tanggal_selesai') }}"></label>
                        <fieldset class="status-choice">
                            <legend>Status</legend>
                            <label class="checkbox-line"><input type="radio" name="status" value="tersedia" required @checked(old('status') === 'tersedia')> Tersedia</label>
                            <label class="checkbox-line"><input type="radio" name="status" value="penuh" @checked(old('status') === 'penuh')> Penuh</label>
                            <label class="checkbox-line"><input type="radio" name="status" value="hapus" @checked(old('status') === 'hapus')> Hapus tanda</label>
                        </fieldset>
                        <button class="button button-dark" type="submit">Simpan kalender</button>
                    </form>
                    <p class="calendar-disclaimer">{{ \App\Models\KalenderKetersediaan::DISCLAIMER }}</p>
                </section>
            </div>
        @endif
    </section>
@endsection
