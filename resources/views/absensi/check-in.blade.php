@extends('layouts.app')

@section('title', 'Konfirmasi Absensi')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Layanan akademik</span>
            <h1>Konfirmasi Absensi</h1>
            <p>Pastikan sesi dan akun Anda sudah benar sebelum mencatat kehadiran.</p>
        </div>
    </div>

    <section class="panel form-panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">{{ $pertemuan->session_name ?: 'Pertemuan '.$pertemuan->pertemuan_ke }}</h2>
                <p class="section-subtitle">{{ $pertemuan->tanggal?->format('d M Y') ?? 'Tanggal belum ditentukan' }}</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="detail-grid">
                <div class="detail-item">
                    <div class="detail-label">Nama mahasiswa</div>
                    <div class="detail-value">{{ auth()->user()->nama }}</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Jadwal sesi</div>
                    <div class="detail-value">{{ $pertemuan->waktu_mulai?->format('H:i') ?? '—' }}–{{ $pertemuan->waktu_selesai?->format('H:i') ?? '—' }}</div>
                </div>
            </div>

            @if ($attendance)
                <div class="alert" role="status">Kehadiran Anda sudah tercatat pada {{ $attendance->jam_masuk ?? 'waktu yang tercatat' }}.</div>
            @elseif (! $isOpen)
                <div class="alert alert-error" role="alert">Sesi ini belum dimulai atau sudah ditutup. Kehadiran tidak dapat dicatat saat ini.</div>
            @else
                <p class="form-hint">Waktu dan tanggal kehadiran dicatat otomatis oleh server.</p>
                <form method="POST" action="{{ route('attendance.check-in.store', [$pertemuan, $kodeAbsensi]) }}">
                    @csrf
                    <div class="form-actions">
                        <button class="button button-gold" type="submit">Konfirmasi Kehadiran</button>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection
