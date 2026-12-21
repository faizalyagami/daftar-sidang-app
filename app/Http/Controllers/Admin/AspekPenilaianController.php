<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AspekPenilaianSkripsi;
use Illuminate\Http\Request;

class AspekPenilaianController extends Controller
{
    public function index()
    {
        $aspeks = AspekPenilaianSkripsi::orderBy('kategori')->orderBy('urutan')->get();
        return view('admin.aspek-penilaian.index', compact('aspeks'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kategori' => 'required|string|in:Skripsi,Presentasi',
            'nama_aspek' => 'required|string|max:255',
            'bobot' => 'required|integer|min:1',
            'urutan' => 'nullable|integer',
        ]);

        AspekPenilaianSkripsi::create([
            'kategori' => $request->kategori,
            'nama_aspek' => $request->nama_aspek,
            'bobot' => $request->bobot,
            'urutan' => $request->urutan ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Aspek penilaian ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $aspek = AspekPenilaianSkripsi::findOrFail($id);
        $request->validate([
            'kategori' => 'required|string|in:Skripsi,Presentasi',
            'nama_aspek' => 'required|string|max:255',
            'bobot' => 'required|integer|min:1',
            'urutan' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $aspek->update($request->only(['kategori', 'nama_aspek', 'bobot', 'urutan', 'is_active']));
        return back()->with('success', 'Aspek penilaian diperbarui.');
    }

    public function destroy($id)
    {
        AspekPenilaianSkripsi::findOrFail($id)->delete();
        return back()->with('success', 'Aspek penilaian dihapus.');
    }
}
