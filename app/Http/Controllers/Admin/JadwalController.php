<?php

namespace App\Http\Controllers\Admin;

use App\Exports\JadwalMetodologiExport;
use App\Exports\JadwalSkripsiExport;
use App\Exports\JadwalSkripsiTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\JadwalSkripsiImport;
use App\Models\AcademicPeriod;
use App\Models\Dosen;
use App\Models\Gelombang;
use App\Models\PendaftaranSkripsi;
use App\Models\PendaftaranMetodologi;
use App\Models\JadwalSkripsi;
use App\Models\JadwalMetodologi;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class JadwalController extends Controller
{
    // Daftar pendaftaran yang statusnya approved (lanjut sidang/ujian)
    public function index(Request $request)
    {
        // 1. Query Skripsi
        $querySkripsi = PendaftaranSkripsi::with('mahasiswa.user', 'jadwal', 'gelombang', 'academicPeriod')
            ->where('status', 'approved');

        // Filter Periode
        if ($request->filled('academic_period_id')) {
            $querySkripsi->where('academic_period_id', $request->academic_period_id);
        }

        // Filter Gelombang
        if ($request->filled('gelombang_id')) {
            $querySkripsi->where('gelombang_id', $request->gelombang_id);
        }

        // Filter Status Jadwal (Terjadwal / Belum)
        if ($request->filled('status_jadwal')) {
            if ($request->status_jadwal == 'belum') {
                $querySkripsi->whereDoesntHave('jadwal');
            } elseif ($request->status_jadwal == 'terjadwal') {
                $querySkripsi->whereHas('jadwal');
            }
        }

        $skripsi = $querySkripsi->get()
            ->sortBy(function ($item) {
                return $item->jadwal ? 1 : 0;
            })
            ->values();

        $queryMetodologi = PendaftaranMetodologi::with('mahasiswa.user', 'jadwal')
            ->where('status', 'approved');

        if ($request->filled('status_jadwal')) {
            if ($request->status_jadwal == 'belum') {
                $queryMetodologi->whereDoesntHave('jadwal');
            } elseif ($request->status_jadwal == 'terjadwal') {
                $queryMetodologi->whereHas('jadwal');
            }
        }

        $metodologi = $queryMetodologi->get()
            ->sortBy(function ($item) {
                return $item->jadwal ? 1 : 0;
            })
            ->values();

        // 3. Data untuk Dropdown Filter
        $periods = AcademicPeriod::orderBy('tahun_akademik', 'desc')
            ->orderBy('semester', 'desc')
            ->get();

        $gelombangs = Gelombang::orderBy('name')->get();

        return view('admin.jadwal.index', compact('skripsi', 'metodologi', 'periods', 'gelombangs'));
    }

    public function createSkripsi($id)
    {
        $pendaftaran = PendaftaranSkripsi::with('mahasiswa.user')->findOrFail($id);
        $dosens = Dosen::active()->orderBy('name')->get();
        $gelombangs = Gelombang::where('is_active', true)
            ->orderBy('id', 'asc')
            ->get();
        return view('admin.jadwal.create-skripsi', compact('pendaftaran', 'dosens', 'gelombangs'));
    }

    public function storeSkripsi(Request $request, $id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'waktu_mulai' => 'required',
            'waktu_selesai' => 'required|after:waktu_mulai',
            'ruang' => 'nullable|string',
            'gelombang_id' => 'required|exists:gelombangs,id',
            'dosen_penguji_1_id' => 'nullable|exists:dosens,id',
            'dosen_penguji_2_id' => 'nullable|exists:dosens,id',
            'dosen_penguji_3_id' => 'nullable|exists:dosens,id',
            'keterangan' => 'nullable|string',
        ]);

        $pendaftaran = PendaftaranSkripsi::findOrFail($id);

        if ($pendaftaran->jadwal) {
            return redirect()->back()->with('error', 'Jadwal sudah ada untuk pendaftaran ini.');
        }

        $pendaftaran->update([
            'gelombang_id' => $request->gelombang_id,
        ]);

        // Ambil nama dosen untuk kolom teks (opsional, untuk kompatibilitas)
        $dosen1 = Dosen::find($request->dosen_penguji_1_id);
        $dosen2 = Dosen::find($request->dosen_penguji_2_id);
        $dosen3 = Dosen::find($request->dosen_penguji_3_id);

        // Jika penguji 1 tidak dipilih, gunakan dosen pembimbing dari pendaftaran
        $penguji1Id = $request->dosen_penguji_1_id;
        if (!$penguji1Id && $pendaftaran->dosen_pembimbing_id) {
            $penguji1Id = $pendaftaran->dosen_pembimbing_id;
            $dosen1 = Dosen::find($penguji1Id);
        }

        JadwalSkripsi::create([
            'pendaftaran_id' => $id,
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai,
            'waktu_selesai' => $request->waktu_selesai,
            'ruang' => $request->ruang,

            'dosen_penguji_1_id' => $penguji1Id,
            'dosen_penguji_2_id' => $request->dosen_penguji_2_id,
            'dosen_penguji_3_id' => $request->dosen_penguji_3_id,

            'dosen_penguji_1' => $dosen1 ? $dosen1->name : null,
            'dosen_penguji_2' => $dosen2 ? $dosen2->name : null,
            'dosen_penguji_3' => $dosen3 ? $dosen3->name : null,

            'keterangan' => $request->keterangan,
            'status' => 'terjadwal',
        ]);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Jadwal sidang skripsi berhasil ditambahkan.');
    }

    public function createMetodologi($id)
    {
        $pendaftaran = PendaftaranMetodologi::with('mahasiswa.user')->findOrFail($id);
        return view('admin.jadwal.create-metodologi', compact('pendaftaran'));
    }

    public function storeMetodologi(Request $request, $id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'waktu_mulai' => 'required',
            'waktu_selesai' => 'required|after:waktu_mulai',
            'ruang' => 'nullable|string',
            'dosen_penguji_1' => 'nullable|string',
            'dosen_penguji_2' => 'nullable|string',
            'keterangan' => 'nullable|string',
        ]);

        $pendaftaran = PendaftaranMetodologi::findOrFail($id);
        if ($pendaftaran->jadwal) {
            return redirect()->back()->with('error', 'Jadwal sudah ada.');
        }

        JadwalMetodologi::create([
            'pendaftaran_id' => $id,
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai,
            'waktu_selesai' => $request->waktu_selesai,
            'ruang' => $request->ruang,
            'dosen_penguji_1' => $request->dosen_penguji_1,
            'dosen_penguji_2' => $request->dosen_penguji_2,
            'keterangan' => $request->keterangan,
            'status' => 'terjadwal'
        ]);

        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal ujian metodologi berhasil ditambahkan.');
    }

    public function editSkripsi($id)
    {
        $jadwal = JadwalSkripsi::with([
            'pendaftaran.mahasiswa.user',
            'pendaftaran.academicPeriod',
            'pendaftaran.gelombang'
        ])->findOrFail($id);

        $pendaftaran = $jadwal->pendaftaran;
        $dosens = Dosen::active()->orderBy('name')->get();
        $gelombangs = Gelombang::where('is_active', true)->orderBy('id', 'asc')->get();
        return view('admin.jadwal.edit-skripsi', compact(
            'jadwal',
            'pendaftaran',
            'dosens',
            'gelombangs'
        ));
    }



    public function updateSkripsi(Request $request, $id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'waktu_mulai' => 'required',
            'waktu_selesai' => 'required|after:waktu_mulai',
            'ruang' => 'nullable|string',
            'gelombang_id' => 'required|exists:gelombangs,id',
            'dosen_penguji_2' => 'nullable|string',
            'dosen_penguji_3' => 'nullable|string',
            'keterangan' => 'nullable|string',
        ]);

        $jadwal = JadwalSkripsi::with('pendaftaran')->findOrFail($id);

        $jadwal->pendaftaran->update([
            'gelombang_id' => $request->gelombang_id,
        ]);

        $jadwal->update([
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai,
            'waktu_selesai' => $request->waktu_selesai,
            'ruang' => $request->ruang,
            'dosen_penguji_2' => $request->dosen_penguji_2,
            'dosen_penguji_3' => $request->dosen_penguji_3,
            'keterangan' => $request->keterangan,
        ]);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Jadwal sidang skripsi berhasil diupdate.');
    }


    public function destroySkripsi($id)
    {
        $jadwal = JadwalSkripsi::findOrFail($id);
        $jadwal->delete();
        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal sidang skripsi dihapus.');
    }

    public function exportSkripsi()
    {
        return Excel::download(
            new JadwalSkripsiExport,
            'jadwal_sidang_skripsi_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function exportMetodologi()
    {
        $jadwal = JadwalMetodologi::with('pendaftaran.mahasiswa.user')->get();
        return Excel::download(new JadwalMetodologiExport($jadwal), 'jadwal_metodologi.xlsx');
    }

    public function exportTemplateSkripsi()
    {
        $belumDijadwalkan = PendaftaranSkripsi::where('status', 'approved')
            ->whereDoesntHave('jadwal')
            ->count();

        if ($belumDijadwalkan === 0) {
            return redirect()->route('admin.jadwal.index')
                ->with('warning', 'Semua mahasiswa yang approved sudah memiliki jadwal. Tidak ada data untuk diexport.');
        }

        return Excel::download(
            new JadwalSkripsiTemplateExport,
            'template_jadwal_skripsi_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function importSkripsi(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.required' => 'File wajib dipilih.',
            'file.mimes'    => 'Format file harus xlsx, xls, atau csv.',
            'file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $import = new JadwalSkripsiImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.jadwal.index')
                ->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $msg    = "Import selesai. Berhasil: {$import->successCount}, Dilewati: {$import->skipCount}.";
        $status = $import->successCount > 0 ? 'success' : 'warning';

        $redirect = redirect()->route('admin.jadwal.index')->with($status, $msg);

        if (!empty($import->errors)) {
            $redirect->with('import_errors', $import->errors);
        }

        return $redirect;
    }
}
