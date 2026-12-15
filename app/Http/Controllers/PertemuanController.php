<?php

namespace App\Http\Controllers;

use App\Models\Pertemuan;

class PertemuanController extends Controller
{
    public function index()
    {
        $pertemuans = Pertemuan::withCount('absensi')->latest('tanggal')->paginate(12);

        return view('pertemuan.index', compact('pertemuans'));
    }

    public function show(Pertemuan $pertemuan)
    {
        $pertemuan->load('absensi.mahasiswa');

        return view('pertemuan.show', compact('pertemuan'));
    }
}