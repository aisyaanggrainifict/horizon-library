@extends('layouts.app')
@section('title', 'Tambah Dosen')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Komunitas kampus</span><h1>Tambah Dosen</h1><p>Hubungkan dosen ke akun pengguna yang tersedia.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('dosen.store') }}">@csrf @include('dosen._form')</form></section>
@endsection