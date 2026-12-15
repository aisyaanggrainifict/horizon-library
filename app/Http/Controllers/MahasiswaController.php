<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\Request;

class MahasiswaController extends Controller
{
    public function index()
    {
        $query = Mahasiswa::with('user')->latest('id_mahasiswa');

        if (request()->filled('q')) {
            $search = request('q');
            $query->where(function ($builder) use ($search): void {
                $builder->where('nama', 'like', "%{$search}%")
                    ->orWhere('NIM', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('nama', 'like', "%{$search}%");
                    });
            });
        }

        $mahasiswa = $query->paginate(12)->withQueryString();

        return view('mahasiswa.index', compact('mahasiswa'));
    }

    public function create()
    {
        $users = User::whereDoesntHave('mahasiswa')->orderBy('nama')->get(['id_user', 'nama', 'email']);

        return view('mahasiswa.create', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_user' => 'required|exists:users,id_user|unique:mahasiswa,id_user',
            'NIM' => ['required', 'string', 'digits:16', 'unique:mahasiswa,NIM'],
            'nama' => 'required|string|max:255',
            'prodi' => 'required|string|max:255',
            'angkatan' => 'required|string|max:255',
            'status' => 'required|string|max:255',
        ], [
            'NIM.digits' => 'NIM harus terdiri tepat 16 digit angka.',
        ]);

        Mahasiswa::create($data);

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function show(Mahasiswa $mahasiswa)
    {
        $mahasiswa->load('user');

        return view('mahasiswa.show', compact('mahasiswa'));
    }

    public function edit(Mahasiswa $mahasiswa)
    {
        $users = User::whereDoesntHave('mahasiswa')
            ->orWhere('id_user', $mahasiswa->id_user)
            ->orderBy('nama')
            ->get(['id_user', 'nama', 'email']);

        return view('mahasiswa.edit', compact('mahasiswa', 'users'));
    }

    public function update(Request $request, Mahasiswa $mahasiswa)
    {
        $nimRules = [
            'required',
            'string',
            'unique:mahasiswa,NIM,'.$mahasiswa->id_mahasiswa.',id_mahasiswa',
        ];

        if ($request->input('NIM') !== $mahasiswa->NIM) {
            $nimRules[] = 'digits:16';
        }

        $data = $request->validate([
            'id_user' => 'required|exists:users,id_user|unique:mahasiswa,id_user,'.$mahasiswa->id_mahasiswa.',id_mahasiswa',
            'NIM' => $nimRules,
            'nama' => 'required|string|max:255',
            'prodi' => 'required|string|max:255',
            'angkatan' => 'required|string|max:255',
            'status' => 'required|string|max:255',
        ], [
            'NIM.digits' => 'NIM harus terdiri tepat 16 digit angka.',
        ]);

        $mahasiswa->update($data);

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil diperbarui.');
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        if ($mahasiswa->absensi()->exists()) {
            return redirect()->route('mahasiswa.index')
                ->with('error', 'Data mahasiswa tidak dapat dihapus karena memiliki riwayat absensi.');
        }

        $mahasiswa->delete();

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil dihapus.');
    }
}