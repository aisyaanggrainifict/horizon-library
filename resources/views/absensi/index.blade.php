@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Layanan akademik</span>
            <h1>Absensi</h1>
            <p>Kelola sesi dan bagikan QR absensi kepada mahasiswa.</p>
        </div>
    </div>

    <section class="panel guestbook-qr-panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">QR Website Horizon Library</h2>
                <p class="section-subtitle">QR ini membuka alamat website dari konfigurasi APP_URL, bukan alamat IP laptop.</p>
            </div>
        </div>
        <div class="panel-body guestbook-qr-content">
            @if ($websiteQrReady)
                <img
                    class="guestbook-qr"
                    src="{{ route('admin.website.qr.preview') }}"
                    alt="QR Code website Horizon Library"
                    width="240"
                    height="240"
                >
                <div>
                    <strong>Alamat website</strong>
                    <p><a class="text-link" href="{{ rtrim(config('app.url'), '/') }}/">{{ rtrim(config('app.url'), '/') }}/</a></p>
                    <div class="inline-actions">
                        <a class="button button-light button-small" href="{{ route('admin.website.qr') }}">Unduh QR Website (SVG)</a>
                    </div>
                </div>
            @else
                <div class="alert" role="status">
                    QR permanen belum tersedia. Setelah domain dan HTTPS siap, atur APP_URL ke alamat seperti
                    <code>https://library.domainanda.id</code>. QR buku tamu yang lama tetap tidak diubah.
                </div>
            @endif
        </div>
    </section>

    <section class="panel form-panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Buat sesi absensi</h2>
                <p class="section-subtitle">Sesi harus aktif dan waktu saat ini berada di antara waktu mulai dan selesai agar check-in dibuka.</p>
            </div>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.attendance.sessions.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field field-wide">
                        <label for="session_name">Nama sesi</label>
                        <input id="session_name" name="session_name" value="{{ old('session_name') }}" maxlength="120" required>
                        @error('session_name')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="tanggal">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', today()->toDateString()) }}" required>
                        @error('tanggal')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="status">Status sesi</label>
                        <select id="status" name="status" required>
                            <option value="inactive" @selected(old('status', 'inactive') === 'inactive')>Tidak aktif</option>
                            <option value="active" @selected(old('status') === 'active')>Aktif</option>
                        </select>
                        @error('status')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="waktu_mulai">Waktu mulai</label>
                        <input id="waktu_mulai" name="waktu_mulai" type="datetime-local" value="{{ old('waktu_mulai') }}" required>
                        @error('waktu_mulai')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="waktu_selesai">Waktu selesai</label>
                        <input id="waktu_selesai" name="waktu_selesai" type="datetime-local" value="{{ old('waktu_selesai') }}" required>
                        @error('waktu_selesai')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-actions">
                    <button class="button button-gold" type="submit">Buat Sesi</button>
                </div>
            </form>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Sesi absensi</h2>
                <p class="section-subtitle">{{ $sessions->total() }} sesi tercatat</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sesi</th>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Hadir</th>
                            <th>Aksi</th>
                            @if ($websiteQrReady)<th>QR Sesi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sessions as $session)
                            <tr>
                                <td>
                                    <a class="cell-title" href="{{ route('admin.attendance.sessions.show', $session) }}">{{ $session->session_name ?: 'Pertemuan '.$session->pertemuan_ke }}</a>
                                    <span class="cell-meta">{{ $session->tanggal?->format('d M Y') ?? '—' }}</span>
                                </td>
                                <td>{{ $session->waktu_mulai?->format('H:i') ?? '—' }}–{{ $session->waktu_selesai?->format('H:i') ?? '—' }}</td>
                                <td><span class="badge {{ $session->status === 'active' ? 'badge-green' : 'badge-gold' }}">{{ $session->status === 'active' ? 'Aktif' : 'Tidak aktif' }}</span></td>
                                <td>{{ $session->absensi_count }}</td>
                                <td>
                                    <div class="inline-actions">
                                        <a class="button button-light button-small" href="{{ route('admin.attendance.sessions.show', $session) }}">Detail</a>
                                        <form method="POST" action="{{ route('admin.attendance.sessions.toggle', $session) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="button button-light button-small" type="submit">{{ $session->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    </div>
                                </td>
                                @if ($websiteQrReady)
                                    <td>
                                        @if ($session->kode_absensi)
                                            <a href="{{ route('admin.attendance.sessions.qr.preview', $session) }}" target="_blank" rel="noopener">Lihat QR</a>
                                            <a href="{{ route('admin.attendance.sessions.qr', $session) }}">Unduh</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $websiteQrReady ? 6 : 5 }}"><div class="empty-state"><strong>Belum ada sesi</strong>Sesi yang dibuat akan tampil di sini.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sessions->hasPages())<div class="pagination-wrap">{{ $sessions->links() }}</div>@endif
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="section-title">Riwayat kehadiran</h2>
                <p class="section-subtitle">Filter data absensi yang tersimpan.</p>
            </div>
        </div>
        <div class="panel-body">
            <form method="GET" action="{{ route('admin.attendance.index') }}" class="filter-form">
                <select name="session_id" aria-label="Filter sesi">
                    <option value="">Semua sesi</option>
                    @foreach ($sessionOptions as $option)
                        <option value="{{ $option->id_pertemuan }}" @selected(request('session_id') == $option->id_pertemuan)>
                            {{ $option->session_name ?: 'Pertemuan '.$option->pertemuan_ke }}
                        </option>
                    @endforeach
                </select>
                <input type="date" name="tanggal" value="{{ request('tanggal') }}" aria-label="Filter tanggal">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau NIM" aria-label="Cari mahasiswa">
                <button class="button button-light button-small" type="submit">Filter</button>
            </form>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Mahasiswa</th><th>Sesi</th><th>Tanggal</th><th>Jam masuk</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($absensis as $absensi)
                            <tr>
                                <td>{{ $absensi->mahasiswa?->nama ?? 'Mahasiswa tidak tersedia' }}<span class="cell-meta">{{ $absensi->mahasiswa?->NIM ?? '—' }}</span></td>
                                <td>{{ $absensi->pertemuan?->session_name ?: 'Pertemuan '.$absensi->pertemuan?->pertemuan_ke }}</td>
                                <td>{{ $absensi->tanggal_absen?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $absensi->jam_masuk ?? '—' }}</td>
                                <td>{{ $absensi->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty-state"><strong>Belum ada catatan kehadiran</strong>Absensi akan tampil di sini setelah mahasiswa melakukan check-in.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($absensis->hasPages())<div class="pagination-wrap">{{ $absensis->links() }}</div>@endif
        </div>
    </section>
@endsection
