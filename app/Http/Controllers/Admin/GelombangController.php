<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gelombang;
use App\Models\AcademicPeriod;
use Illuminate\Http\Request;

class GelombangController extends Controller
{
    public function index()
    {
        $gelombangs = Gelombang::with('academicPeriod')->orderBy('id', 'desc')->get();
        $periods = AcademicPeriod::orderBy('tahun_akademik', 'desc')->orderBy('semester', 'desc')->get();
        return view('admin.gelombang.index', compact('gelombangs', 'periods'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'academic_period_id' => 'required|exists:academic_periods,id',
            'name' => 'required|string|max:255'
        ]);

        Gelombang::create([
            'academic_period_id' => $request->academic_period_id,
            'name' => $request->name,
            'is_active' => true
        ]);

        return back()->with('success', 'Gelombang berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'academic_period_id' => 'required|exists:academic_periods,id',
            'name' => 'required|string|max:255'
        ]);

        $gelombang = Gelombang::findOrFail($id);
        $gelombang->update([
            'academic_period_id' => $request->academic_period_id,
            'name' => $request->name,
        ]);

        return back()->with('success', 'Gelombang berhasil diperbarui.');
    }

    public function toggleActive($id)
    {
        $gelombang = Gelombang::findOrFail($id);
        $gelombang->update(['is_active' => !$gelombang->is_active]);
        return back()->with('success', 'Status gelombang berhasil diubah.');
    }

    public function destroy($id)
    {
        Gelombang::findOrFail($id)->delete();
        return back()->with('success', 'Gelombang berhasil dihapus.');
    }
}
