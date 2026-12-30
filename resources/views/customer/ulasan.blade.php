@extends('layouts.app')
@section('title', $vendor->nama_usaha.' — Ulasan')
@section('content')
    <div class="container detail-page">
        @include('customer.partials.detail-header')
        <div class="detail-content">
            <section class="detail-panel detail-section">
                <div class="panel-heading"><div><span class="section-kicker">Cerita pelanggan</span><h2>Ulasan pelanggan</h2></div></div>
                <div class="review-summary">
                    <div><strong>{{ $vendor->ulasan_count ? number_format($vendor->ulasan_avg_rating, 1, ',', '.') : '–' }}</strong><br><span aria-hidden="true">{{ str_repeat('★', (int) round($vendor->ulasan_avg_rating ?? 0)) }}{{ str_repeat('☆', 5 - (int) round($vendor->ulasan_avg_rating ?? 0)) }}</span></div>
                    <div><strong>{{ $vendor->ulasan_count }} ulasan</strong><br><small>Rata-rata rating dari pelanggan terverifikasi.</small></div>
                </div>

                <div class="review-form-area" id="beri-ulasan">
                    @switch($statusUlasan)
                        @case('boleh')
                            <form method="POST" action="{{ route('ulasan.store', $vendor) }}" class="stack-form review-form" novalidate>@csrf
                                <strong>Beri ulasan</strong>
                                <div class="star-input" role="radiogroup" aria-label="Rating">
                                    @for($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="rating-{{ $i }}" name="rating" value="{{ $i }}" @checked((int) old('rating') === $i)><label for="rating-{{ $i }}" title="{{ $i }} bintang">★</label>
                                    @endfor
                                </div>
                                <label>Komentar<textarea name="komentar" rows="3" maxlength="1000" placeholder="Ceritakan pengalaman Anda memakai layanan vendor ini (minimal 10 karakter)">{{ old('komentar') }}</textarea></label>
                                <button class="button button-dark" type="submit">Kirim ulasan</button>
                            </form>
                            @break
                        @case('tamu')
                            <p class="review-note"><a href="{{ route('login') }}">Masuk sebagai pelanggan</a> untuk memberi ulasan.</p>
                            @break
                        @case('bukan-pelanggan')
                            <p class="review-note">Hanya akun pelanggan yang dapat memberi ulasan.</p>
                            @break
                        @case('belum-verifikasi')
                            <div class="review-note">Verifikasi email akun Anda untuk memberi ulasan. Cek kotak masuk email Anda.
                                <form method="POST" action="{{ route('verifikasi.kirim') }}">@csrf<button class="text-button" type="submit">Kirim ulang email verifikasi</button></form>
                            </div>
                            @break
                        @case('sudah-mengulas')
                            <p class="review-note">Anda sudah memberi ulasan untuk vendor ini.</p>
                            @break
                    @endswitch
                </div>

                @forelse($vendor->ulasan as $ulasan)
                    <article class="review-item" id="ulasan-{{ $ulasan->id_ulasan }}">
                        <div><strong>{{ $ulasan->pelanggan->user->nama }}</strong><span class="review-rating" aria-label="Rating {{ $ulasan->rating }} dari 5">{{ str_repeat('★', $ulasan->rating) }}{{ str_repeat('☆', 5 - $ulasan->rating) }} <small>· {{ $ulasan->created_at->copy()->locale('id')->translatedFormat('j M Y') }}</small></span></div>
                        <p>{!! nl2br(e($ulasan->komentar)) !!}</p>
                        @include('customer.partials.lapor', ['jenis' => 'ulasan', 'id' => $ulasan->id_ulasan, 'label' => 'Laporkan ulasan', 'summaryClass' => 'report-link'])
                    </article>
                @empty
                    <p class="muted">Belum ada ulasan untuk vendor ini.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
