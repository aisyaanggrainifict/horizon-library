<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Export Peminjaman</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #26384a; font-size: 9px; }
        h1 { margin: 0 0 4px; font-size: 18px; }
        p { margin: 0 0 14px; color: #6b7684; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px 6px; border: 1px solid #dfe3e6; text-align: left; vertical-align: top; }
        th { color: #142a43; background: #f1f3f4; font-size: 8px; text-transform: uppercase; }
        .muted { color: #6b7684; }
    </style>
</head>
<body>
    <h1>Data Peminjaman</h1>
    <p>Diekspor pada {{ now()->format('d-m-Y H:i') }} · {{ $borrowings->count() }} transaksi</p>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Peminjam</th>
                <th>Buku</th>
                <th>Tanggal pinjam</th>
                <th>Jatuh tempo</th>
                <th>Status</th>
                <th>Denda</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($borrowings as $borrowing)
                <tr>
                    <td>{{ $borrowing->id_borrowing }}</td>
                    <td>{{ $borrowing->user?->nama ?? '—' }}<br><span class="muted">{{ $borrowing->user?->email ?? '' }}</span></td>
                    <td>
                        @forelse ($borrowing->details as $detail)
                            {{ $detail->book?->judul ?? 'Buku tidak tersedia' }} ({{ $detail->jumlah }})
                            @if (! $loop->last)<br>@endif
                        @empty
                            —
                        @endforelse
                    </td>
                    <td>{{ $borrowing->tanggal_pinjam?->format('d-m-Y') ?? '—' }}</td>
                    <td>{{ $borrowing->tanggal_kembali?->format('d-m-Y') ?? '—' }}</td>
                    <td>{{ ucfirst($borrowing->displayStatus()) }}</td>
                    <td>Rp{{ number_format($borrowing->fineAmount(), 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada data peminjaman.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
