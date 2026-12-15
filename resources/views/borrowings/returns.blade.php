@extends('layouts.app')
@section('title', 'Pengembalian Buku')
@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Sirkulasi koleksi</span>
            <h1>Pengembalian Buku</h1>
            <p>{{ auth()->user()->role === 'admin' ? 'Pantau status pengembalian dan denda keterlambatan.' : 'Pantau buku yang masih dipinjam dan riwayat pengembalian Anda.' }}</p>
        </div>
        <a class="button button-light" href="{{ auth()->user()->role === 'admin' ? route('borrowings.index') : route('user.borrowings') }}">Kembali ke Peminjaman</a>
    </div>
    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">{{ auth()->user()->role === 'admin' ? 'Daftar pengembalian' : 'Peminjaman dan pengembalian' }}</h2>
                <p class="section-subtitle">{{ $borrowings->total() }} transaksi</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            @if (auth()->user()->role === 'admin')
                                <th>Peminjam</th>
                            @endif
                            <th>Buku</th>
                            <th>Tanggal pinjam</th>
                            <th>Jatuh tempo</th>
                            <th>Status</th>
                            <th>Denda</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($borrowings as $borrowing)
                            @php($status = $borrowing->displayStatus())
                            <tr>
                                @if (auth()->user()->role === 'admin')
                                    <td>
                                        <a class="cell-title" href="{{ route('borrowings.show', $borrowing) }}">{{ $borrowing->user?->nama ?? '—' }}</a>
                                        <span class="cell-meta">{{ $borrowing->user?->email }}</span>
                                    </td>
                                @endif
                                <td>
                                    @foreach ($borrowing->details as $detail)
                                        <span class="cell-title">{{ $detail->book?->judul ?? 'Buku tidak tersedia' }}</span>
                                        <span class="cell-meta">{{ $detail->jumlah }} eksemplar · {{ ucfirst($detail->status) }}</span>
                                    @endforeach
                                </td>
                                <td>{{ $borrowing->tanggal_pinjam?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $borrowing->tanggal_kembali?->format('d M Y') ?? '—' }}</td>
                                <td><span class="badge {{ $status === 'dikembalikan' ? 'badge-green' : ($status === 'terlambat' ? 'badge-red' : 'badge-gold') }}">{{ ucfirst($status) }}</span></td>
                                <td>Rp{{ number_format($borrowing->fineAmount(), 0, ',', '.') }}<span class="cell-meta">{{ $borrowing->lateDays() }} hari terlambat × Rp1.000</span></td>
                                <td>
                                    @if (auth()->user()->role === 'admin')
                                        <div class="inline-actions">
                                            <a class="button button-light button-small" href="{{ route('borrowings.show', $borrowing) }}">Detail</a>
                                            <a class="button button-light button-small" href="{{ route('borrowings.edit', $borrowing) }}">Proses</a>
                                        </div>
                                    @else
                                        @if ($status !== 'dikembalikan')
                                            <form method="POST" action="{{ route('borrowings.return', $borrowing) }}" onsubmit="return confirm('Kembalikan buku ini?')">
                                                @csrf
                                                <button class="button button-gold button-small" type="submit">Kembalikan Buku</button>
                                            </form>
                                        @else
                                            <span class="cell-meta">Selesai dikembalikan</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->role === 'admin' ? 7 : 6 }}">
                                    <div class="empty-state">
                                        <strong>{{ auth()->user()->role === 'admin' ? 'Belum ada transaksi pengembalian' : 'Tidak ada buku yang perlu dikembalikan' }}</strong>
                                        {{ auth()->user()->role === 'admin' ? 'Data peminjaman akan tampil di sini.' : 'Buku aktif yang Anda pinjam akan tampil di sini.' }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($borrowings->hasPages())
                <div class="pagination-wrap"><span>{{ $borrowings->total() }} transaksi</span>{{ $borrowings->links() }}</div>
            @endif
        </div>
    </section>
@endsection
