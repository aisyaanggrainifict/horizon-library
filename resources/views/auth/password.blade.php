@extends('layouts.app')
@section('title', 'Ubah Password')
@section('content')
    <section class="page-heading">
        <div>
            <span class="eyebrow">Keamanan akun</span>
            <h1>Ubah Password</h1>
            <p>Perbarui kata sandi akun {{ auth()->user()->email }}.</p>
        </div>
    </section>

    <section class="panel form-panel">
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
            <div class="field field-wide">
                <label for="current_password">Password lama</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                @error('current_password')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field field-wide">
                <label for="password">Password baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                <span class="form-hint">Gunakan minimal 8 karakter dan jangan gunakan password yang sama dengan password lama.</span>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field field-wide">
                <label for="password_confirmation">Konfirmasi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>
            </div>

            <div class="form-actions">
                <button class="button button-gold" type="submit">Simpan Password</button>
                <a class="button button-light" href="{{ route('dashboard') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
