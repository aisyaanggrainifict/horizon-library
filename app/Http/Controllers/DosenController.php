<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\User;
use Illuminate\Http\Request;

class DosenController extends Controller
{
    public function index()
    {
        $dosen = Dosen::with('user')->latest('id_dosen')->paginate(12);

        return view('dosen.index', compact('dosen'));
    }

    public function create()
    {
        $users = User::whereDoesntHave('dosen')->orderBy('nama')->get(['id_user', 'nama', 'email']);

        return view('dosen.create', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_user' => 'required|exists:users,id_user|unique:dosen,id_user',
            'NIDN' => 'required|string|max:255|unique:dosen,NIDN',
            'nama' => 'required|string|max:255',
            'prodi' => 'required|string|max:255',
            'status' => 'required|string|max:255',
        ]);

        Dosen::create($data);

        return redirect()->route('dosen.index')->with('success', 'Data dosen berhasil ditambahkan.');
    }

    public function show(Dosen $dosen)
    {
        $dosen->load('user');

        return view('dosen.show', compact('dosen'));
    }

    public function edit(Dosen $dosen)
    {
        $users = User::whereDoesntHave('dosen')
            ->orWhere('id_user', $dosen->id_user)
            ->orderBy('nama')
            ->get(['id_user', 'nama', 'email']);

        return view('dosen.edit', compact('dosen', 'users'));
    }

    public function update(Request $request, Dosen $dosen)
    {
        $data = $request->validate([
            'id_user' => 'required|exists:users,id_user|unique:dosen,id_user,'.$dosen->id_dosen.',id_dosen',
            'NIDN' => 'required|string|max:255|unique:dosen,NIDN,'.$dosen->id_dosen.',id_dosen',
            'nama' => 'required|string|max:255',
            'prodi' => 'required|string|max:255',
            'status' => 'required|string|max:255',
        ]);

        $dosen->update($data);

        return redirect()->route('dosen.index')->with('success', 'Data dosen berhasil diperbarui.');
    }

    public function destroy(Dosen $dosen)
    {
        $dosen->delete();

        return redirect()->route('dosen.index')->with('success', 'Data dosen berhasil dihapus.');
    }
}