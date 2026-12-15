@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
    <main class="auth-shell"><section class="auth-card">
        <a class="brand auth-brand" href="{{ route('login') }}"><span class="brand-mark"><img src="{{ asset('images/horizon-library-mark.svg') }}" alt=""></span><span><span class="brand-name">LIBRARY</span><span class="brand-caption">Campus Library</span></span></a>
        <div class="auth-heading"><span class="eyebrow">Pemulihan akun</span><h1>Lupa Password</h1><p>Masukkan email akun untuk menerima tautan pengaturan ulang password.</p></div>
        @if (session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.email') }}">@csrf
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
            <button class="button button-gold auth-submit" type="submit">Kirim Link Reset</button>
        </form>
        <p class="auth-register-link"><a class="text-link" href="{{ route('login') }}">Kembali ke Login</a></p>
    </section></main>
@endsection
