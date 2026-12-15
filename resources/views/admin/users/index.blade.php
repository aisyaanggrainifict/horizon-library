@extends('layouts.app')
@section('title', 'Data Pengguna')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Administrasi akun</span><h1>Data Pengguna</h1><p>Kelola profil pengguna berdasarkan kelompok akun yang sudah tersedia.</p></div></div>
    <section class="stats-grid">
        <a class="stat-card" href="{{ route('mahasiswa.index') }}"><span class="stat-mark">M</span><div class="stat-label">Mahasiswa</div><div class="stat-number">{{ number_format($memberCount) }}</div><span class="text-link">Kelola mahasiswa</span></a>
        <a class="stat-card" href="{{ route('dosen.index') }}"><span class="stat-mark">D</span><div class="stat-label">Dosen</div><div class="stat-number">{{ number_format($lecturerCount) }}</div><span class="text-link">Kelola dosen</span></a>
    </section>
@endsection
