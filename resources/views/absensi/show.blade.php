@extends('layouts.app')

@section('title', 'Detail Sesi Absensi')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Layanan akademik</span>
            <h1>{{ $pertemuan->session_name ?: 'Pertemuan '.$pertemuan->pertemuan_ke }}</h1>
            <p>{{ $pertemuan->tanggal?->format('d M Y') ?? 'Tanggal belum ditentukan' }}</p>
        </div>
        <div class="inline-actions">
            <a class="button button-light" href="{{ route('admin.attendance.index') }}">Kembali ke Absensi</a>
            @if ($attendanceQrReady && $pertemuan->kode_absensi && $pertemuan->status === 'active')
                <a class="button button-gold" href="{{ route('admin.attendance.sessions.qr', $pertemuan) }}">Unduh QR Sesi</a>
            @endif
        </div>
    </div>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Mahasiswa hadir</h2>
                <p class="section-subtitle">{{ $pertemuan->absensi->count() }} mahasiswa tercatat hadir.</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Nama</th><th>NIM</th><th>Tanggal</th><th>Jam masuk</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($pertemuan->absensi as $absensi)
                            <tr>
                                <td>{{ $absensi->mahasiswa?->nama ?? 'Mahasiswa tidak tersedia' }}</td>
                                <td>{{ $absensi->mahasiswa?->NIM ?? '—' }}</td>
                                <td>{{ $absensi->tanggal_absen?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $absensi->jam_masuk ?? '—' }}</td>
                                <td>{{ $absensi->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty-state"><strong>Belum ada kehadiran</strong>Catatan mahasiswa akan tampil setelah check-in.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Belum hadir</h2>
                <p class="section-subtitle">{{ $belumHadir->count() }} mahasiswa belum tercatat hadir.</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Nama</th><th>NIM</th><th>Program studi</th></tr></thead>
                    <tbody>
                        @forelse ($belumHadir as $mahasiswa)
                            <tr><td>{{ $mahasiswa->nama }}</td><td>{{ $mahasiswa->NIM }}</td><td>{{ $mahasiswa->prodi }}</td></tr>
                        @empty
                            <tr><td colspan="3"><div class="empty-state"><strong>Semua mahasiswa telah tercatat</strong>Tidak ada mahasiswa lain yang menunggu konfirmasi.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
