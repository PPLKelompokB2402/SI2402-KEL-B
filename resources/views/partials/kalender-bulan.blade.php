{{-- US-12 — kalender satu bulan. Parameter: $kalender (App\Support\KalenderBulan::untuk), $urlBulan (fn (string $bulan) => url) --}}
@php
    $awal = $kalender['awal'];
    $hariIni = now()->toDateString();
    $label = ['tersedia' => 'Tersedia', 'penuh' => 'Penuh'];
@endphp
<div class="availability-calendar">
    <div class="calendar-head">
        <a class="calendar-nav" href="{{ $urlBulan($kalender['sebelum']) }}" aria-label="Bulan sebelumnya">‹</a>
        <strong>{{ $awal->copy()->locale('id')->translatedFormat('F Y') }}</strong>
        <a class="calendar-nav" href="{{ $urlBulan($kalender['berikut']) }}" aria-label="Bulan berikutnya">›</a>
    </div>
    <div class="calendar-grid">
        @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
            <span class="calendar-dow">{{ $hari }}</span>
        @endforeach
        @for($i = 1; $i < $awal->dayOfWeekIso; $i++)
            <span class="calendar-day kosong" aria-hidden="true"></span>
        @endfor
        @for($tanggal = $awal->copy(); $tanggal->month === $awal->month; $tanggal->addDay())
            @php($kunci = $tanggal->toDateString())
            @php($status = $kalender['status'][$kunci] ?? null)
            <span class="calendar-day {{ $status }} {{ $kunci < $hariIni ? 'lewat' : '' }}" data-tanggal="{{ $kunci }}" title="{{ $tanggal->copy()->locale('id')->translatedFormat('j F Y') }}{{ $status ? ' — '.$label[$status] : '' }}">
                {{ $tanggal->day }}@if($status)<small>{{ $label[$status] }}</small>@endif
            </span>
        @endfor
    </div>
    <div class="calendar-legend"><span><i class="tersedia"></i>Tersedia</span><span><i class="penuh"></i>Penuh</span><span><i></i>Belum ditandai</span></div>
</div>
