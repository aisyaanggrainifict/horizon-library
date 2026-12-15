@extends('layouts.guest')
@section('title', 'Atur Ulang Password')
@section('content')
    <main class="auth-shell"><section class="auth-card">
        <a class="brand auth-brand" href="{{ route('login') }}"><span class="brand-mark"><img src="{{ asset('images/horizon-library-mark.svg') }}" alt=""></span><span><span class="brand-name">LIBRARY</span><span class="brand-caption">Campus Library</span></span></a>
        <div class="auth-heading"><span class="eyebrow">Pemulihan akun</span><h1>Atur Ulang Password</h1><p>Buat password baru untuk akun Anda.</p></div>
        @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.update.reset') }}">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password">Password baru</label><input id="password" name="password" type="password" autocomplete="new-password" required>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password_confirmation">Konfirmasi password baru</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
            <button class="button button-gold auth-submit" type="submit">Simpan Password Baru</button>
        </form>
    </section></main>
@endsection
