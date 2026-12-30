@extends('layouts.admin')

@section('title', 'Kelola vendor')

@section('portal-content')
    <section class="portal-page">
        <div class="admin-page-heading"><div><span class="section-kicker">Admin console</span><h1>Kelola akun vendor</h1><p>Cari akun vendor dan hapus permanen akun yang terbukti melanggar aturan atau melakukan penipuan.</p></div></div>
        <section class="portal-panel admin-list-panel">
            <div class="panel-heading"><div><h2>Akun vendor</h2><p>{{ $akun->total() }} akun{{ $q !== '' ? ' cocok dengan “'.$q.'”' : ' terdaftar' }}</p></div></div>
            <form method="GET" class="report-action-form audit-filter">
                <input name="q" value="{{ $q }}" maxlength="100" placeholder="Cari nama, email, atau nama usaha">
                <button class="button button-dark" type="submit">Cari</button>
            </form>
            <div class="table-scroll"><table class="admin-table"><thead><tr><th>Pemilik akun</th><th>Usaha</th><th>Laporan</th><th>Aksi</th></tr></thead><tbody>
                @forelse($akun as $user)
                    <tr>
                        <td><strong>{{ $user->nama }}</strong><small>{{ $user->email }} · daftar {{ $user->created_at?->format('d M Y') }}</small></td>
                        <td>
                            @forelse($user->vendors as $vendor)
                                <strong>{{ $vendor->nama_usaha }}</strong><small>{{ $vendor->status_label }}</small>
                            @empty
                                <small>Belum ada usaha</small>
                            @endforelse
                        </td>
                        <td>{{ $user->vendors->sum('laporan_count') }}</td>
                        <td><a class="button button-danger-solid" href="{{ route('admin.vendor.hapus', $user) }}">Hapus permanen</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty-cell">Tidak ada akun vendor yang cocok.</div></td></tr>
                @endforelse
            </tbody></table></div>
            <div class="pagination-wrap">{{ $akun->links() }}</div>
        </section>
    </section>
@endsection
