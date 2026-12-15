@extends('layouts.guest')
@section('title', 'Daftar Akun')
@section('content')
    <main class="auth-shell">
        <section class="auth-card">
            <a class="brand auth-brand" href="{{ route('login') }}">
                <span class="brand-mark"><img src="{{ asset('images/horizon-library-mark.svg') }}" alt=""></span>
                <span><span class="brand-name">LIBRARY</span><span class="brand-caption">Campus Library</span></span>
            </a>
            <div class="auth-heading">
                <span class="eyebrow">Akun kampus</span>
                <h1>Daftar</h1>
                <p>Buat akun mahasiswa atau dosen menggunakan email kampus.</p>
            </div>
            @if ($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" id="registration-form">
                @csrf
                <div class="field">
                    <label for="nama">Nama lengkap</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama') }}" autocomplete="name" maxlength="255" required autofocus>
                    @error('nama')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="email">Email kampus</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@krw.horizon.ac.id" autocomplete="username" required>
                    <span class="form-hint">Gunakan alamat dengan domain @krw.horizon.ac.id.</span>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="role">Daftar sebagai</label>
                    <select id="role" name="role" required>
                        <option value="">Pilih jenis akun</option>
                        <option value="mahasiswa" @selected(old('role') === 'mahasiswa')>Mahasiswa</option>
                        <option value="dosen" @selected(old('role') === 'dosen')>Dosen</option>
                    </select>
                    @error('role')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="prodi">Program studi</label>
                    <input id="prodi" name="prodi" type="text" value="{{ old('prodi') }}" maxlength="255" required>
                    @error('prodi')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field" data-registration-field="mahasiswa">
                    <label for="NIM">NIM</label>
                    <input id="NIM" name="NIM" type="text" value="{{ old('NIM') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" autocomplete="off">
                    <span class="form-hint">16 digit angka, tanpa spasi atau huruf.</span>
                    @error('NIM')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field" data-registration-field="mahasiswa">
                    <label for="angkatan">Tahun angkatan</label>
                    <input id="angkatan" name="angkatan" type="text" value="{{ old('angkatan') }}" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off">
                    @error('angkatan')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field" data-registration-field="dosen">
                    <label for="NIDN">NIDN</label>
                    <input id="NIDN" name="NIDN" type="text" value="{{ old('NIDN') }}" maxlength="255" autocomplete="off">
                    @error('NIDN')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                    <span class="form-hint">Minimal 8 karakter.</span>
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
                </div>
                <button class="button button-gold auth-submit" type="submit">Buat Akun</button>
            </form>
            <p class="auth-register-link">Sudah punya akun? <a class="text-link" href="{{ route('login') }}">Login</a></p>
        </section>
    </main>
    <script>
        (() => {
            const role = document.getElementById('role');
            const fields = document.querySelectorAll('[data-registration-field]');

            const updateProfileFields = () => {
                fields.forEach((field) => {
                    const visible = field.dataset.registrationField === role.value;
                    field.hidden = !visible;
                    const input = field.querySelector('input');
                    input.required = visible;
                    input.disabled = !visible;
                });
            };

            role.addEventListener('change', updateProfileFields);
            updateProfileFields();
        })();
    </script>
@endsection
