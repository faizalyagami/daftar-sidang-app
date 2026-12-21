<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\FeedbackSkripsi;
use App\Models\JadwalSkripsi;
use App\Models\PenilaianSkripsi;
use App\Models\RekapitulasiNilaiSkripsi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\AspekPenilaianSkripsi;
use App\Models\Gelombang;
use App\Models\PenilaianSkripsiDetail;

class PenilaianController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            $userRole = $user->role ? $user->role->role : null;

            if ($userRole !== 'dosen') {
                abort(403, 'Unauthorized access.');
            }

            return $next($request);
        });
    }


    public function index(Request $request)
    {
        $dosen = Auth::user()->dosen;

        if (!$dosen) {
            abort(403, 'Data dosen tidak ditemukan. Silakan hubungi admin.');
        }

        $dosenId = $dosen->id;

        $request->validate([
            'tanggal' => 'nullable|date',
            'academic_period_id' => 'nullable|exists:academic_periods,id',
            'gelombang_id' => 'nullable|exists:gelombangs,id',
            'npm' => 'nullable|string|max:30',
            'status' => 'nullable|in:belum,siap,selesai',
        ]);

        $query = JadwalSkripsi::with([
            'pendaftaran.mahasiswa.user',
            'pendaftaran.gelombang.academicPeriod',
            'penilaian',
            'feedback',
        ])
            ->where(function ($query) use ($dosenId) {
                $query->where('dosen_penguji_1_id', $dosenId)
                    ->orWhere('dosen_penguji_2_id', $dosenId)
                    ->orWhere('dosen_penguji_3_id', $dosenId);
            });

        // Filter tanggal sidang
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        // Filter periode akademik melalui gelombang
        if ($request->filled('academic_period_id')) {
            $query->whereHas('pendaftaran.gelombang', function ($q) use ($request) {
                $q->where('academic_period_id', $request->academic_period_id);
            });
        }

        // Filter gelombang / term
        if ($request->filled('gelombang_id')) {
            $query->whereHas('pendaftaran.gelombang', function ($q) use ($request) {
                $q->where('id', $request->gelombang_id);
            });
        }

        // Filter NPM mahasiswa
        if ($request->filled('npm')) {
            $query->whereHas('pendaftaran.mahasiswa', function ($q) use ($request) {
                $q->where('npm', 'like', '%' . $request->npm . '%');
            });
        }

        // Filter status penilaian dosen yang sedang login
        if ($request->status === 'selesai') {
            $query->whereHas('penilaian', function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                    ->where('is_completed', true);
            });
        } elseif ($request->status === 'siap') {
            $query->whereHas('feedback', function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                    ->where('is_completed', true);
            })->whereDoesntHave('penilaian', function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                    ->where('is_completed', true);
            });
        } elseif ($request->status === 'belum') {
            $query->whereDoesntHave('feedback', function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                    ->where('is_completed', true);
            });
        }

        $jadwal = $query->orderBy('tanggal', 'desc')->get();

        $rekapitulasi = RekapitulasiNilaiSkripsi::whereIn(
            'jadwal_skripsi_id',
            $jadwal->pluck('id')
        )->get()->keyBy('jadwal_skripsi_id');

        $periods = AcademicPeriod::orderBy('tahun_akademik', 'desc')
            ->orderBy('semester')
            ->get();

        $gelombangs = Gelombang::with('academicPeriod')
            ->orderBy('id', 'desc')
            ->get();

        return view('dosen.penilaian.index', compact(
            'jadwal',
            'rekapitulasi',
            'periods',
            'gelombangs'
        ));
    }


    public function create($id)
    {
        $jadwal = JadwalSkripsi::with('pendaftaran.mahasiswa.user')->findOrFail($id);
        $dosen = Auth::user()->dosen;
        if (!$dosen) abort(403, 'Data dosen tidak ditemukan.');

        $dosenId = $dosen->id;
        $namaDosen = $dosen->name;

        $isPenguji = in_array($dosenId, [
            $jadwal->dosen_penguji_1_id,
            $jadwal->dosen_penguji_2_id,
            $jadwal->dosen_penguji_3_id,
        ]);
        if (!$isPenguji) abort(403, 'Anda tidak terdaftar sebagai penguji untuk sidang ini.');

        $penilaian = PenilaianSkripsi::where('jadwal_skripsi_id', $id)
            ->where('dosen_id', $dosenId)
            ->first();

        if (!$penilaian) {
            $penilaian = PenilaianSkripsi::create([
                'jadwal_skripsi_id' => $id,
                'dosen_id' => $dosenId,
                'nama_dosen_penguji' => $namaDosen,
                'bobot' => $this->getBobotPenguji($jadwal, $dosenId),
            ]);
        }

        // dosen edit form nilai
        elseif ($penilaian->is_completed && !$jadwal->is_locked && !request('saved')) {
            $penilaian->update(['is_completed' => false]);
        }

        // Readonly hanya jika jadwal sudah DIKUNCI, bukan karena sudah submit
        $isReadOnly = (bool) ($jadwal->is_locked ?? false);

        $aspeks = AspekPenilaianSkripsi::active()
            ->orderBy('kategori')->orderBy('urutan')->get()->groupBy('kategori');
        $details = $penilaian->details()->get()->keyBy('aspek_penilaian_skripsi_id');

        // Info kunci
        $kumulatif = $this->computeKumulatif($jadwal);
        $canLock = $kumulatif['all_completed'] && !$isReadOnly;

        return view('dosen.penilaian.form', compact(
            'jadwal',
            'penilaian',
            'isReadOnly',
            'aspeks',
            'details',
            'kumulatif',
            'canLock'
        ));
    }

    public function store(Request $request, $id)
    {
        $penilaian = PenilaianSkripsi::with('jadwal')->findOrFail($id);

        // Blokir jika sudah dikunci
        if ($penilaian->jadwal && $penilaian->jadwal->is_locked) {
            return redirect()->route('dosen.penilaian.create', $penilaian->jadwal_skripsi_id)
                ->with('error', 'Penilaian sudah dikunci, tidak dapat diubah.');
        }

        $request->validate([
            'catatan' => 'nullable|string',
            'nilai' => 'required|array',
            'nilai.*' => 'required|numeric|min:0|max:100',
        ]);

        $aspeks = AspekPenilaianSkripsi::active()->get();

        foreach ($aspeks as $aspek) {
            $nilai = $request->nilai[$aspek->id] ?? 0;
            $jumlah = $nilai * $aspek->bobot;

            PenilaianSkripsiDetail::updateOrCreate(
                [
                    'penilaian_skripsi_id' => $penilaian->id,
                    'aspek_penilaian_skripsi_id' => $aspek->id,
                ],
                ['nilai' => $nilai, 'jumlah' => $jumlah]
            );
        }

        $penilaian->update([
            'catatan' => $request->catatan,
            'is_completed' => true,
        ]);

        $penilaian->hitungJumlah();
        $penilaian->save();

        $this->updateRekapitulasi($penilaian->jadwal_skripsi_id);

        return redirect()->route('dosen.penilaian.create', [
            'id' => $penilaian->jadwal_skripsi_id,
            'saved' => 1,
        ])
            ->with('success', 'Penilaian berhasil disimpan. Anda masih bisa merevisi selama penilaian belum dikunci.');
    }

    public function show($id)
    {
        $dosen = Auth::user()->dosen;
        if (!$dosen) abort(403, 'Data dosen tidak ditemukan.');

        $penilaian = PenilaianSkripsi::where('jadwal_skripsi_id', $id)
            ->where('dosen_id', $dosen->id)
            ->with(['jadwal.pendaftaran.mahasiswa.user', 'details.aspek'])
            ->first();

        if (!$penilaian) {
            $penilaian = PenilaianSkripsi::where('id', $id)
                ->where('dosen_id', $dosen->id)
                ->with(['jadwal.pendaftaran.mahasiswa.user', 'details.aspek'])
                ->first();
        }

        if (!$penilaian) {
            return redirect()->route('dosen.penilaian.index')
                ->with('error', 'Data penilaian tidak ditemukan.');
        }

        $jadwal = $penilaian->jadwal;
        $isLocked = (bool) ($jadwal->is_locked ?? false);

        $detailsByKategori = $penilaian->details->groupBy(function ($detail) {
            return $detail->aspek->kategori ?? 'Lainnya';
        });

        $kumulatif = $this->computeKumulatif($jadwal);
        $canLock = $kumulatif['all_completed'] && !$isLocked;

        return view('dosen.penilaian.show', compact(
            'penilaian',
            'jadwal',
            'detailsByKategori',
            'isLocked',
            'kumulatif',
            'canLock'
        ));
    }

    public function jadwal()
    {
        $dosen = Auth::user()->dosen;

        if (!$dosen) {
            abort(403, 'Data dosen tidak ditemukan. Silakan hubungi admin.');
        }

        $dosenId = $dosen->id;

        $jadwal = JadwalSkripsi::with(['pendaftaran.mahasiswa.user', 'penilaian', 'feedback'])
            ->where(function ($query) use ($dosenId) {
                $query->where('dosen_penguji_1_id', $dosenId)
                    ->orWhere('dosen_penguji_2_id', $dosenId)
                    ->orWhere('dosen_penguji_3_id', $dosenId);
            })
            ->orderBy('tanggal', 'desc')
            ->get();

        return view('dosen.penilaian.jadwal', compact('jadwal'));
    }

    private function getBobotPenguji($jadwal, $dosenId)
    {
        // Bobot berdasarkan urutan penguji (menggunakan ID)
        if ($jadwal->dosen_penguji_1_id == $dosenId) return 40;
        if ($jadwal->dosen_penguji_2_id == $dosenId) return 30;
        if ($jadwal->dosen_penguji_3_id == $dosenId) return 30;
        return 0;
    }

    private function updateRekapitulasi($jadwalId)
    {
        $penilaianList = PenilaianSkripsi::where('jadwal_skripsi_id', $jadwalId)
            ->where('is_completed', true)
            ->get();

        if ($penilaianList->count() < 2) {
            return; // Tunggu minimal 2 penguji
        }

        $totalNilai = 0;
        foreach ($penilaianList as $p) {
            $totalNilai += ($p->nilai_akhir * $p->bobot / 100);
        }

        $rekapitulasi = RekapitulasiNilaiSkripsi::updateOrCreate(
            ['jadwal_skripsi_id' => $jadwalId],
            ['nilai_akhir' => $totalNilai]
        );

        if ($rekapitulasi) {
            $rekapitulasi->huruf_mutu = $this->hitungHurufMutu($totalNilai);
            $rekapitulasi->save();
        }
    }

    private function hitungHurufMutu($nilai)
    {
        if ($nilai <= 44.00) return 'E';
        if ($nilai <= 55.49) return 'D';
        if ($nilai <= 59.49) return 'C';
        if ($nilai <= 63.49) return 'C+';
        if ($nilai <= 67.49) return 'B-';
        if ($nilai <= 71.49) return 'B';
        if ($nilai <= 75.49) return 'B+';
        if ($nilai <= 79.50) return 'A-';
        return 'A';
    }

    public function feedback($id)
    {
        $jadwal = JadwalSkripsi::with('pendaftaran.mahasiswa.user')->findOrFail($id);

        $dosen = Auth::user()->dosen;

        if (!$dosen) {
            abort(403, 'Data dosen tidak ditemukan. Silakan hubungi admin.');
        }

        $dosenId = $dosen->id;
        $namaDosen = $dosen->name;

        // Cek apakah dosen ini adalah penguji (berdasarkan ID)
        $isPenguji = in_array($dosenId, [
            $jadwal->dosen_penguji_1_id,
            $jadwal->dosen_penguji_2_id,
            $jadwal->dosen_penguji_3_id
        ]);

        if (!$isPenguji) {
            abort(403, 'Anda tidak terdaftar sebagai penguji untuk sidang ini.');
        }

        // CARI FEEDBACK BERDASARKAN DOSEN_ID
        $feedback = FeedbackSkripsi::where('jadwal_skripsi_id', $id)
            ->where('dosen_id', $dosenId)
            ->first();

        if (!$feedback) {
            $feedback = FeedbackSkripsi::create([
                'jadwal_skripsi_id' => $id,
                'dosen_id' => $dosenId,
                'nama_dosen' => $namaDosen,
                'is_completed' => false
            ]);
        }

        // Update dosen_id jika masih kosong
        if (!$feedback->dosen_id) {
            $feedback->update(['dosen_id' => $dosenId]);
        }

        $isReadOnly = $feedback->is_completed;

        return view('dosen.penilaian.feedback', compact('jadwal', 'feedback', 'isReadOnly'));
    }

    public function storeFeedback(Request $request, $id)
    {
        $feedback = FeedbackSkripsi::findOrFail($id);

        // Pastikan feedback milik dosen yang login
        $dosen = Auth::user()->dosen;

        if (!$dosen) {
            abort(403, 'Data dosen tidak ditemukan.');
        }

        if ($feedback->dosen_id != $dosen->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengedit feedback ini.');
        }

        $request->validate([
            'catatan_perbaikan' => 'nullable|string',
            'catatan_bagian_depan' => 'nullable|string',
            'catatan_bab1' => 'nullable|string',
            'catatan_bab2' => 'nullable|string',
            'catatan_bab3' => 'nullable|string',
            'catatan_bab4' => 'nullable|string',
            'catatan_bab5' => 'nullable|string',
            'catatan_daftar_pustaka' => 'nullable|string',
            'catatan_presentasi' => 'nullable|string',
        ]);

        $feedback->update([
            'catatan_perbaikan' => $request->catatan_perbaikan,
            'catatan_bagian_depan' => $request->catatan_bagian_depan,
            'catatan_bab1' => $request->catatan_bab1,
            'catatan_bab2' => $request->catatan_bab2,
            'catatan_bab3' => $request->catatan_bab3,
            'catatan_bab4' => $request->catatan_bab4,
            'catatan_bab5' => $request->catatan_bab5,
            'catatan_daftar_pustaka' => $request->catatan_daftar_pustaka,
            'catatan_presentasi' => $request->catatan_presentasi,
            'perbaikan_mayor' => $request->has('perbaikan_mayor'),
            'perbaikan_minor' => $request->has('perbaikan_minor'),
            'rekomendasi' => $request->has('perbaikan_mayor') ? 'perbaikan_mayor' : ($request->has('perbaikan_minor') ? 'perbaikan_minor' : 'layak'),
            'is_completed' => true
        ]);

        return redirect()->route('dosen.penilaian.index')
            ->with('success', 'Lembar feedback berhasil disimpan. Silakan lanjutkan ke penilaian.');
    }

    public function getKumulatif($jadwalId)
    {
        $dosen = Auth::user()->dosen;
        if (!$dosen) return response()->json(['error' => 'Unauthorized'], 403);

        $jadwal = JadwalSkripsi::findOrFail($jadwalId);

        $isPenguji = in_array($dosen->id, [
            $jadwal->dosen_penguji_1_id,
            $jadwal->dosen_penguji_2_id,
            $jadwal->dosen_penguji_3_id,
        ]);
        if (!$isPenguji) return response()->json(['error' => 'Forbidden'], 403);

        $kumulatif = $this->computeKumulatif($jadwal);

        // Tandai baris milik dosen yang login
        foreach ($kumulatif['rows'] as &$row) {
            $row['is_current'] = ($row['dosen_id'] == $dosen->id);
        }

        $kumulatif['is_locked'] = (bool) ($jadwal->is_locked ?? false);

        return response()->json($kumulatif);
    }

    //helper computeKumulatif
    private function computeKumulatif($jadwal)
    {
        $penilaians = PenilaianSkripsi::where('jadwal_skripsi_id', $jadwal->id)
            ->get()
            ->keyBy('dosen_id');

        $pengujiList = [
            ['id' => $jadwal->dosen_penguji_1_id, 'nama' => $jadwal->dosen_penguji_1 ?? '-', 'bobot' => 40, 'label' => 'Penguji 1 (Pembimbing)'],
            ['id' => $jadwal->dosen_penguji_2_id, 'nama' => $jadwal->dosen_penguji_2 ?? '-', 'bobot' => 30, 'label' => 'Penguji 2'],
            ['id' => $jadwal->dosen_penguji_3_id, 'nama' => $jadwal->dosen_penguji_3 ?? '-', 'bobot' => 30, 'label' => 'Penguji 3'],
        ];

        $rows = [];
        $totalKumulatif = 0;
        $allCompleted = true;
        $totalPenguji = 0;

        foreach ($pengujiList as $p) {
            if (!$p['id']) continue;
            $totalPenguji++;

            $pn = $penilaians[$p['id']] ?? null;
            $completed = $pn && $pn->is_completed;

            if ($completed) {
                $nilaiAkhir = (float) ($pn->nilai_akhir ?? 0);
                $jumlah = $nilaiAkhir * $p['bobot'] / 100;
                $totalKumulatif += $jumlah;

                $rows[] = [
                    'label' => $p['label'],
                    'nama' => $pn->nama_dosen_penguji,
                    'bobot' => $p['bobot'],
                    'nilai_akhir' => $nilaiAkhir,
                    'jumlah' => round($jumlah, 2),
                    'status' => 'dinilai',
                    'dosen_id' => $p['id'],
                    'penilaian_id' => $pn->id,
                ];
            } else {
                $allCompleted = false;
                $wasAssessed = $pn && ($pn->details_count > 0 || $pn->nilai_akhir > 0);
                if (!$pn) {
                    $status = 'belum';
                } elseif ($wasAssessed) {
                    $status = 'diedit';
                } else {
                    $status = 'menunggu';
                }

                $rows[] = [
                    'label' => $p['label'],
                    'nama' => $p['nama'],
                    'bobot' => $p['bobot'],
                    'nilai_akhir' => null,
                    'jumlah' => 0,
                    'status' => $status,
                    'dosen_id' => $p['id'],
                    'penilaian_id' => $pn->id ?? null,
                ];
            }
        }

        return [
            'rows' => $rows,
            'total' => round($totalKumulatif, 2),
            'huruf_mutu' => ($allCompleted && $totalPenguji > 0) ? $this->hitungHurufMutu($totalKumulatif) : '-',
            'all_completed' => $allCompleted,
            'total_penguji' => $totalPenguji,
        ];
    }

    public function kunciPenilaian(Request $request, $jadwalId)
    {
        $dosen = Auth::user()->dosen;

        if (!$dosen) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Data dosen tidak ditemukan.'], 403);
            }
            abort(403, 'Data dosen tidak ditemukan.');
        }

        $jadwal = JadwalSkripsi::findOrFail($jadwalId);

        $isPenguji = in_array($dosen->id, [
            $jadwal->dosen_penguji_1_id,
            $jadwal->dosen_penguji_2_id,
            $jadwal->dosen_penguji_3_id,
        ]);

        if (!$isPenguji) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda tidak terdaftar sebagai penguji untuk sidang ini.'], 403);
            }
            abort(403, 'Anda tidak terdaftar sebagai penguji untuk sidang ini.');
        }

        if ($jadwal->is_locked) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Penilaian sudah dikunci sebelumnya.'], 422);
            }
            return redirect()->route('dosen.penilaian.show', $jadwalId)
                ->with('warning', 'Penilaian sudah dikunci sebelumnya.');
        }

        $kumulatif = $this->computeKumulatif($jadwal);

        if (!$kumulatif['all_completed']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Masih ada penguji yang belum menyelesaikan penilaian. Semua penguji harus selesai sebelum dikunci.'
                ], 422);
            }
            return redirect()->route('dosen.penilaian.create', $jadwalId)
                ->with('error', 'Masih ada penguji yang belum menyelesaikan penilaian. Semua penguji harus selesai sebelum dikunci.');
        }

        $jadwal->update([
            'is_locked' => true,
            'locked_at' => now(),
        ]);

        $message = "Penilaian berhasil DIKUNCI. Nilai kumulatif: {$kumulatif['total']} ({$kumulatif['huruf_mutu']}). Nilai tidak dapat diubah lagi.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => $message,
                'locked_at' => $jadwal->locked_at->format('d/m/Y H:i'),
                'kumulatif' => $kumulatif,
            ]);
        }

        return redirect()->route('dosen.penilaian.show', $jadwalId)
            ->with('success', $message);
    }
}
