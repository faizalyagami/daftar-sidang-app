<?php

namespace App\Http\Controllers\Admin;

use App\Exports\JadwalMetodologiExport;
use App\Exports\JadwalSkripsiExport;
use App\Exports\JadwalSkripsiTemplateExport;
use App\Exports\NilaiSidangExport;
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
use Illuminate\Support\Facades\Auth;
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
            'dosen_penguji_1_id' => 'nullable|exists:dosens,id',
            'dosen_penguji_2_id' => 'nullable|exists:dosens,id',
            'dosen_penguji_3_id' => 'nullable|exists:dosens,id',
            'keterangan' => 'nullable|string',
        ]);

        $pendaftaran = PendaftaranSkripsi::findOrFail($id);

        if ($pendaftaran->jadwal) {
            return redirect()->back()->with('error', 'Jadwal sudah ada untuk pendaftaran ini.');
        }

        // Penguji 1 = pembimbing pendaftaran (fallback dari name jika perlu)
        $dosen1 = $this->resolveDosenPembimbing($pendaftaran);

        // Penguji 2 & 3: resolve dari ID; fallback ke nama kalau ID kosong
        $dosen2 = $this->resolveDosen($request->dosen_penguji_2_id, $request->dosen_penguji_2);
        $dosen3 = $this->resolveDosen($request->dosen_penguji_3_id, $request->dosen_penguji_3);

        // Validasi: penguji 2 & 3 harus beda, tidak boleh sama dengan pembimbing
        if ($dosen2 && $dosen3 && $dosen2->id === $dosen3->id) {
            return back()->withErrors(['dosen_penguji_3_id' => 'Penguji 2 dan 3 tidak boleh dosen yang sama.'])->withInput();
        }
        if ($dosen1 && $dosen2 && $dosen1->id === $dosen2->id) {
            return back()->withErrors(['dosen_penguji_2_id' => 'Penguji 2 tidak boleh sama dengan dosen pembimbing.'])->withInput();
        }
        if ($dosen1 && $dosen3 && $dosen1->id === $dosen3->id) {
            return back()->withErrors(['dosen_penguji_3_id' => 'Penguji 3 tidak boleh sama dengan dosen pembimbing.'])->withInput();
        }

        JadwalSkripsi::create([
            'pendaftaran_id' => $id,
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai,
            'waktu_selesai' => $request->waktu_selesai,
            'ruang' => $request->ruang,

            // ID (sumber utama untuk filter dosen)
            'dosen_penguji_1_id' => $dosen1->id ?? null,
            'dosen_penguji_2_id' => $dosen2->id ?? null,
            'dosen_penguji_3_id' => $dosen3->id ?? null,

            // Nama (sinkron dari ID)
            'dosen_penguji_1' => $dosen1->name ?? null,
            'dosen_penguji_2' => $dosen2->name ?? null,
            'dosen_penguji_3' => $dosen3->name ?? null,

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
            'dosen_penguji_2_id' => 'nullable|exists:dosens,id',
            'dosen_penguji_3_id' => 'nullable|exists:dosens,id',
            'keterangan' => 'nullable|string',
        ]);

        $jadwal = JadwalSkripsi::with('pendaftaran')->findOrFail($id);

        $jadwal->pendaftaran->update([
            'gelombang_id' => $request->gelombang_id,
        ]);

        // Penguji 1 = pembimbing pendaftaran (selalu sinkron)
        $dosen1 = $this->resolveDosenPembimbing($jadwal->pendaftaran);

        // Penguji 2 & 3: resolve dari ID; fallback nama jika ID kosong
        $dosen2 = $this->resolveDosen($request->dosen_penguji_2_id, $request->dosen_penguji_2);
        $dosen3 = $this->resolveDosen($request->dosen_penguji_3_id, $request->dosen_penguji_3);

        // Validasi silang
        if ($dosen2 && $dosen3 && $dosen2->id === $dosen3->id) {
            return back()->withErrors(['dosen_penguji_3_id' => 'Penguji 2 dan 3 tidak boleh dosen yang sama.'])->withInput();
        }
        if ($dosen1 && $dosen2 && $dosen1->id === $dosen2->id) {
            return back()->withErrors(['dosen_penguji_2_id' => 'Penguji 2 tidak boleh sama dengan dosen pembimbing.'])->withInput();
        }
        if ($dosen1 && $dosen3 && $dosen1->id === $dosen3->id) {
            return back()->withErrors(['dosen_penguji_3_id' => 'Penguji 3 tidak boleh sama dengan dosen pembimbing.'])->withInput();
        }

        $jadwal->update([
            'tanggal' => $request->tanggal,
            'waktu_mulai' => $request->waktu_mulai,
            'waktu_selesai' => $request->waktu_selesai,
            'ruang' => $request->ruang,

            // ✅ _id WAJIB diupdate juga, bukan hanya nama
            'dosen_penguji_1_id' => $dosen1->id ?? $jadwal->dosen_penguji_1_id,
            'dosen_penguji_2_id' => $dosen2->id ?? null,
            'dosen_penguji_3_id' => $dosen3->id ?? null,

            // ✅ Nama selalu sinkron dengan ID
            'dosen_penguji_1' => $dosen1->name ?? $jadwal->dosen_penguji_1,
            'dosen_penguji_2' => $dosen2->name ?? null,
            'dosen_penguji_3' => $dosen3->name ?? null,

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

    private function resolveDosen($id, $name)
    {
        if ($id) {
            $d = Dosen::find($id);
            if ($d) return $d;
        }
        if ($name) {
            $clean = preg_replace('/\s+/', ' ', trim($name));
            return Dosen::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($clean)])->first();
        }
        return null;
    }

    private function resolveDosenPembimbing($pendaftaran)
    {
        if ($pendaftaran->dosen_pembimbing_id) {
            $d = Dosen::find($pendaftaran->dosen_pembimbing_id);
            if ($d) return $d;
        }
        if ($pendaftaran->dosen_pembimbing) {
            $clean = preg_replace('/\s+/', ' ', trim($pendaftaran->dosen_pembimbing));
            return Dosen::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($clean)])->first();
        }
        return null;
    }

    public function unlockSkripsi(Request $request, $id)
    {
        // Guard: hanya role admin yang boleh unlock
        $user = Auth::user();
        $userRole = $user->role->role ?? null;

        if ($userRole !== 'admin') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Admin yang dapat membuka kunci penilaian.',
                ], 403);
            }
            abort(403, 'Hanya Admin yang dapat membuka kunci penilaian.');
        }

        $jadwal = JadwalSkripsi::findOrFail($id);

        if (!$jadwal->is_locked) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Penilaian tidak dalam keadaan terkunci.',
                ], 422);
            }
            return back()->with('warning', 'Penilaian tidak dalam keadaan terkunci.');
        }

        $jadwal->update([
            'is_locked' => false,
            'locked_at' => null,
        ]);

        $message = 'Kunci penilaian berhasil DIBUKA. Dosen penguji dapat merevisi nilai kembali.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function exportNilaiSkripsi()
    {
        return Excel::download(
            new NilaiSidangExport,
            'nilai_sidang_skripsi_' . now()->format('Ymd_His') . '.xlsx'
        );
    }
}
