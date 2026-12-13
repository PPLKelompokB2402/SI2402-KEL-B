@extends('layouts.super-admin')

@section('title', 'Audit log')

@section('portal-content')
    <section class="portal-page">
        <div class="admin-page-heading"><div><span class="section-kicker">Super administrator</span><h1>Audit log</h1><p>Catatan otomatis perubahan data sensitif. Catatan tidak dapat diubah atau dihapus.</p></div></div>
        <section class="portal-panel admin-list-panel">
            <div class="panel-heading"><div><h2>Riwayat perubahan</h2><p>{{ $logs->total() }} catatan</p></div></div>
            <form method="GET" class="report-action-form audit-filter">
                <select name="aksi" aria-label="Filter aksi">
                    <option value="">Semua aksi</option>
                    @foreach(\App\Models\AuditLog::AKSI_LABEL as $kode => $label)<option value="{{ $kode }}" @selected(($filter['aksi'] ?? '') === $kode)>{{ $label }}</option>@endforeach
                </select>
                <input name="q" value="{{ $filter['q'] ?? '' }}" maxlength="100" placeholder="Cari pelaku atau keterangan">
                <button class="button button-dark" type="submit">Terapkan</button>
            </form>
            <div class="table-scroll"><table class="admin-table audit-table"><thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Objek</th><th>Keterangan</th></tr></thead><tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                        <td><strong>{{ $log->pelaku?->nama ?? 'Akun terhapus' }}</strong><small>{{ $log->pelaku?->email }}</small></td>
                        <td><span class="category-tag">{{ $log->aksi_label }}</span></td>
                        <td>{{ $log->entitas }}@if($log->id_entitas) #{{ $log->id_entitas }}@endif</td>
                        <td class="wrap">{{ $log->keterangan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-cell">Belum ada catatan audit.</div></td></tr>
                @endforelse
            </tbody></table></div>
            <div class="pagination-wrap">{{ $logs->links() }}</div>
        </section>
    </section>
@endsection
