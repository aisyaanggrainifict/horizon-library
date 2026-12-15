@extends('layouts.app')
@section('title', 'Edit Dosen')
@section('content')
    <div class="page-heading"><div><span class="eyebrow">Komunitas kampus</span><h1>Edit Dosen</h1><p>Perbarui data {{ $dosen->nama }}.</p></div></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('dosen.update', $dosen) }}">@csrf @method('PUT') @include('dosen._form')</form></section>
@endsection