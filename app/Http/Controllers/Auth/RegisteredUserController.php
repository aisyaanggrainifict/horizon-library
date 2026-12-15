<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'regex:/^[^@]+@krw\.horizon\.ac\.id$/i',
                'unique:users,email',
            ],
            'role' => ['required', Rule::in(['mahasiswa', 'dosen'])],
            'prodi' => ['required', 'string', 'max:255'],
            'NIM' => [
                Rule::requiredIf($request->input('role') === 'mahasiswa'),
                'nullable',
                'string',
                'digits:16',
                'unique:mahasiswa,NIM',
            ],
            'angkatan' => [
                Rule::requiredIf($request->input('role') === 'mahasiswa'),
                'nullable',
                'digits:4',
            ],
            'NIDN' => [
                Rule::requiredIf($request->input('role') === 'dosen'),
                'nullable',
                'string',
                'max:255',
                'unique:dosen,NIDN',
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.regex' => 'Gunakan email kampus dengan domain @krw.horizon.ac.id.',
            'NIM.digits' => 'NIM harus terdiri tepat 16 digit angka.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'] === 'mahasiswa' ? 'member' : 'dosen',
            ]);

            if ($validated['role'] === 'mahasiswa') {
                Mahasiswa::create([
                    'id_user' => $user->id_user,
                    'NIM' => $validated['NIM'],
                    'nama' => $validated['nama'],
                    'prodi' => $validated['prodi'],
                    'angkatan' => $validated['angkatan'],
                    'status' => 'Aktif',
                ]);

                return;
            }

            Dosen::create([
                'id_user' => $user->id_user,
                'NIDN' => $validated['NIDN'],
                'nama' => $validated['nama'],
                'prodi' => $validated['prodi'],
                'status' => 'Aktif',
            ]);
        });

        return redirect()
            ->route('login')
            ->with('success', 'Akun berhasil dibuat. Silakan login menggunakan email kampus dan password Anda.');
    }
}
