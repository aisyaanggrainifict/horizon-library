@extends('layouts.guest')
@section('title', 'Login')
@section('content')
    <main class="auth-shell">
        <section class="auth-card">
            <a class="brand auth-brand" href="{{ route('login') }}">
                <span class="brand-mark"><img src="{{ asset('images/horizon-library-mark.svg') }}" alt=""></span>
                <span><span class="brand-name">LIBRARY</span><span class="brand-caption">Campus Library</span></span>
            </a>
            <div class="auth-heading">
                <span class="eyebrow">Selamat datang</span>
                <h1>Masuk ke perpustakaan</h1>
                <p>Masuk dengan akun Anda untuk melanjutkan ke LIBRARY.</p>
            </div>
            @if (session('success'))
                <div class="alert" role="status">{{ session('success') }}</div>
            @endif
            @if (session('status'))
                <div class="alert" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="field">
                    <label for="email">Email atau username</label>
                    <input id="email" name="email" type="text" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="username" required autofocus>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <p class="auth-register-link"><a class="text-link" href="{{ route('password.request') }}">Lupa password?</a></p>
                <button class="button button-gold auth-submit" type="submit">Masuk</button>
            </form>
            <p class="auth-register-link">Belum punya akun? <a class="text-link" href="{{ route('register') }}">Daftar sebagai mahasiswa atau dosen</a></p>
        </section>
    </main>
@endsection
