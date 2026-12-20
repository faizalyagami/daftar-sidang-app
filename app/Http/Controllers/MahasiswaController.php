<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\AcademicPeriod;
use App\Models\PendaftaranSkripsi;
use App\Models\PendaftaranMetodologi;
use App\Models\DokumenSkripsi;
use App\Models\DokumenMetodologi;
use App\Models\Dosen;
use App\Models\FeedbackSkripsi;
use App\Models\Notification;
use App\Models\PenilaianSkripsi;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MahasiswaController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            $userRole = Auth::user()->role ? Auth::user()->role->role : null;

            if ($userRole !== 'mahasiswa') {
                abort(403, 'Unauthorized access. Anda tidak memiliki akses sebagai mahasiswa.');
            }

            return $next($request);
        });
    }

    public function dashboard()
    {
        $mahasiswa = Auth::user()->mahasiswa;

        // Pendaftaran
        $pendaftaranSkripsi = $mahasiswa->pendaftaranSkripsi()->where('status', '!=', 'belum_daftar')->latest()->get();
        $pendaftaranMetodologi = $mahasiswa->pendaftaranMetodologi()->where('status', '!=', 'belum_daftar')->latest()->get();

        // Durasi
        $skripsiDuration = $mahasiswa->getSkripsiDuration();
        $metodologiDuration = $mahasiswa->getMetodologiDuration();

        // Riwayat periode
        $skripsiPeriods = $mahasiswa->getSkripsiPeriods();
        $metodologiPeriods = $mahasiswa->getMetodologiPeriods();

        // Jadwal
        $jadwalSkripsi = null;
        $skripsiApproved = $pendaftaranSkripsi->where('status', 'approved')->first();
        if ($skripsiApproved && $skripsiApproved->jadwal) {
            $jadwalSkripsi = $skripsiApproved->jadwal;
        }

        $jadwalMetodologi = null;
        $metodologiApproved = $pendaftaranMetodologi->where('status', 'approved')->first();
        if ($metodologiApproved && $metodologiApproved->jadwal) {
            $jadwalMetodologi = $metodologiApproved->jadwal;
        }

        // Nilai Akhir
        $nilaiAkhirSkripsi = $mahasiswa->getNilaiAkhirSkripsi();
        $nilaiAkhirMetodologi = $mahasiswa->getNilaiAkhirMetodologi();

        // FEEDBACK DARI SETIAP DOSEN PENGUJI (sebagai collection)
        $feedbackPerDosenSkripsi = collect(); // default empty collection
        $feedbackPerDosenMetodologi = collect(); // default empty collection

        if ($jadwalSkripsi) {
            $feedbackPerDosenSkripsi = $jadwalSkripsi->feedback()->get();
        }

        if ($jadwalMetodologi) {
            $feedbackPerDosenMetodologi = $jadwalMetodologi->feedback()->get();
        }

        // REVISI / UPLOAD ULANG
        $revisiSkripsi = [];
        $revisiMetodologi = [];
        $pendaftaranRevisiSkripsi = null;
        $isGdriveSkripsi = false;

        $pendaftaranRevisiSkripsi = $pendaftaranSkripsi->firstWhere('status', 'revision');
        if ($pendaftaranRevisiSkripsi) {
            $revisiSkripsi = $pendaftaranRevisiSkripsi->getCatatanRevisi();
            $isGdriveSkripsi = $pendaftaranRevisiSkripsi->dokumen()
                ->whereNotNull('link_url')->where('link_url', '!=', '')->exists();
        }

        $pendaftaranRevisiMetodologi = $pendaftaranMetodologi->firstWhere('status', 'revision');
        if ($pendaftaranRevisiMetodologi) {
            $revisiMetodologi = $pendaftaranRevisiMetodologi->getCatatanRevisi();
        }

        return view('mahasiswa.dashboard', compact(
            'pendaftaranSkripsi',
            'pendaftaranMetodologi',
            'skripsiDuration',
            'metodologiDuration',
            'skripsiPeriods',
            'metodologiPeriods',
            'jadwalSkripsi',
            'jadwalMetodologi',
            'nilaiAkhirSkripsi',
            'nilaiAkhirMetodologi',
            'feedbackPerDosenSkripsi',
            'feedbackPerDosenMetodologi',
            'revisiSkripsi',
            'revisiMetodologi',
            'pendaftaranRevisiSkripsi',
            'isGdriveSkripsi',
            'pendaftaranRevisiMetodologi',
        ));
    }

    public function daftarSkripsi()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $dosens = Dosen::active()->orderBy('name')->get();
        $activePeriod = AcademicPeriod::getActive();
        if (!$activePeriod) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Tidak ada periode aktif. Silakan hubungi admin.');
        }

        $existing = PendaftaranSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('status', ['pending', 'review', 'approved', 'revision', 'rejected'])
            ->latest()
            ->first();

        if ($existing) {
            if ($existing->status === 'revision') {
                $isGdrive = $existing->dokumen()
                    ->whereNotNull('link_url')->where('link_url', '!=', '')->exists();
                $editRoute = $isGdrive
                    ? route('mahasiswa.skripsi-gdrive.edit', $existing->id)
                    : route('mahasiswa.edit-skripsi', $existing->id);
                return redirect($editRoute)
                    ->with('warning', 'Anda memiliki pendaftaran yang perlu direvisi.');
            }

            $statusText = [
                'pending'  => 'menunggu review',
                'review'   => 'sedang direview',
                'approved' => 'sudah disetujui',
                'rejected' => 'ditolak',
            ][$existing->status] ?? $existing->status;

            return redirect()->route('mahasiswa.dashboard')
                ->with('warning', "Anda sudah mendaftar sidang skripsi pada periode ini ({$statusText}). Tidak dapat mendaftar ulang.");
        }

        if (!$activePeriod->isSkripsiRegistrationOpen()) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Pendaftaran sidang skripsi sedang ditutup untuk periode ini.');
        }

        return view('mahasiswa.daftar-skripsi', compact('activePeriod', 'mahasiswa', 'dosens'));
    }

    public function storeSkripsi(Request $request)
    {
        try {
            $request->validate([
                'judul_skripsi' => 'required|string',
                'dosen_pembimbing' => 'required|string',
                'narasumber' => 'nullable|string',
                'tanggal_seminar' => 'nullable|date',
                'bukti_pembayaran_registrasi' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'bukti_pembayaran_sidang' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'bukti_pembayaran_skripsi' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'frs' => 'required|file|mimes:pdf|max:2048',
                'transkrip_nilai' => 'required|file|mimes:pdf|max:2048',
                'surat_bebas_perpus' => 'required|file|mimes:pdf|max:2048',
                'surat_bebas_alat_tes' => 'required|file|mimes:pdf|max:2048',
                'sertifikat_pesantren' => 'required|file|mimes:pdf|max:2048',
                'sertifikat_sks_non_akademik' => 'required|file|mimes:pdf|max:2048',
                'surat_lolos_turnitin' => 'required|file|mimes:pdf|max:2048',
                'sertifikat_toefl' => 'required|file|mimes:pdf|max:2048',
                'pas_foto' => 'required|file|mimes:jpg,jpeg,png|max:2048',
                'buku_bimbingan' => 'required|file|mimes:pdf|max:2048',
                'surat_perbaikan' => 'required|file|mimes:pdf|max:2048',
                'surat_ijin_sidang' => 'required|file|mimes:pdf|max:2048',
                'berkas_skripsi' => 'required|file|mimes:pdf|max:10240',
            ]);

            $activePeriod = AcademicPeriod::getActive();
            if (!$activePeriod) {
                return redirect()->back()->with('error', 'Pendaftaran Sidang Skripsi sedang ditutup.');
            }

            $mahasiswa = Auth::user()->mahasiswa;
            if (!$mahasiswa) {
                return redirect()->back()->with('error', 'Data mahasiswa tidak ditemukan.');
            }

            $existingGuard = PendaftaranSkripsi::where('mahasiswa_id', $mahasiswa->id)
                ->where('academic_period_id', $activePeriod->id)
                ->whereIn('status', ['pending', 'review', 'approved'])
                ->first();

            if ($existingGuard) {
                return redirect()->route('mahasiswa.dashboard')
                    ->with('warning', 'Pendaftaran Anda sedang diproses. Tidak dapat submit ulang.');
            }

            // Cari ID dosen pembimbing berdasarkan nama
            $dosenPembimbing = Dosen::where('name', $request->dosen_pembimbing)->first();

            $pendaftaran = PendaftaranSkripsi::where('mahasiswa_id', $mahasiswa->id)
                ->where('academic_period_id', $activePeriod->id)
                ->first();

            if ($pendaftaran) {
                // UPDATE pendaftaran yang sudah ada
                $pendaftaran->update([
                    'judul_skripsi' => $request->judul_skripsi,
                    'dosen_pembimbing' => $request->dosen_pembimbing,
                    'dosen_pembimbing_id' => $dosenPembimbing ? $dosenPembimbing->id : null,
                    'narasumber' => $request->narasumber,
                    'tanggal_seminar' => $request->tanggal_seminar,
                    'status' => 'pending',
                ]);
            } else {
                // Buat pendaftaran baru
                $pendaftaran = PendaftaranSkripsi::create([
                    'mahasiswa_id' => $mahasiswa->id,
                    'academic_period_id' => $activePeriod->id,
                    'judul_skripsi' => $request->judul_skripsi,
                    'dosen_pembimbing' => $request->dosen_pembimbing,
                    'dosen_pembimbing_id' => $dosenPembimbing ? $dosenPembimbing->id : null,
                    'narasumber' => $request->narasumber,
                    'tanggal_seminar' => $request->tanggal_seminar,
                    'status' => 'pending',
                ]);
            }

            // Upload dokumen
            $dokumenTypes = [
                'bukti_pembayaran_registrasi',
                'bukti_pembayaran_sidang',
                'bukti_pembayaran_skripsi',
                'frs',
                'transkrip_nilai',
                'surat_bebas_perpus',
                'surat_bebas_alat_tes',
                'sertifikat_pesantren',
                'sertifikat_sks_non_akademik',
                'surat_lolos_turnitin',
                'sertifikat_toefl',
                'pas_foto',
                'buku_bimbingan',
                'surat_perbaikan',
                'surat_ijin_sidang',
                'berkas_skripsi'
            ];

            foreach ($dokumenTypes as $dokumenType) {
                if ($request->hasFile($dokumenType)) {
                    // Hapus dokumen lama
                    $oldDokumen = DokumenSkripsi::where('pendaftaran_id', $pendaftaran->id)
                        ->where('jenis_dokumen', $dokumenType)
                        ->first();
                    if ($oldDokumen) {
                        Storage::disk('public')->delete($oldDokumen->file_path);
                        $oldDokumen->delete();
                    }

                    $file = $request->file($dokumenType);
                    $path = $file->store("dokumen/skripsi/{$pendaftaran->id}/{$dokumenType}", 'public');

                    DokumenSkripsi::create([
                        'pendaftaran_id' => $pendaftaran->id,
                        'jenis_dokumen' => $dokumenType,
                        'file_path' => $path
                    ]);
                }
            }

            NotificationService::newSkripsi($pendaftaran);

            return redirect()->route('mahasiswa.dashboard')->with('success', 'Pendaftaran skripsi berhasil dikirim');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function daftarMetodologi()
    {
        $activePeriod = AcademicPeriod::getActive();

        if (!$activePeriod) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Tidak ada periode aktif. Silakan hubungi admin.');
        }

        if (!$activePeriod->isMetodologiRegistrationOpen()) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Pendaftaran ujian metodologi sedang ditutup untuk periode ini.');
        }

        $mahasiswa = Auth::user()->mahasiswa;

        $existing = PendaftaranMetodologi::where('mahasiswa_id', $mahasiswa->id)
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('status', ['pending', 'review', 'approved', 'revision', 'rejected'])
            ->latest()
            ->first();

        if ($existing) {
            $statusText = [
                'pending'  => 'menunggu review',
                'review'   => 'sedang direview',
                'approved' => 'sudah disetujui',
                'revision' => 'perlu revisi',
                'rejected' => 'ditolak',
            ][$existing->status] ?? $existing->status;

            return redirect()->route('mahasiswa.dashboard')
                ->with('warning', "Anda sudah mendaftar ujian metodologi pada periode ini ({$statusText}). Tidak dapat mendaftar ulang.");
        }

        if (!$activePeriod->isMetodologiRegistrationOpen()) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Pendaftaran ujian metodologi sedang ditutup untuk periode ini.');
        }


        $dosens = Dosen::where('is_active', true)->orderBy('name')->get();

        return view('mahasiswa.daftar-metodologi', compact('activePeriod', 'mahasiswa', 'dosens'));
    }

    public function storeMetodologi(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'no_hp' => 'required|string',
            'judul_penelitian' => 'required|string',
            'dosen_pembimbing' => 'required|string',
            'dosen_pembimbing_2' => 'nullable|string',
            'kuliah_peminatan' => 'required|string',
            'proposal_word' => 'required|file|mimes:doc,docx|max:5120',
            'kartu_bimbingan' => 'required|file|mimes:pdf|max:2048',
            'surat_ijin_ujian' => 'required|file|mimes:pdf|max:2048',
            'lembar_pengesahan' => 'required|file|mimes:pdf|max:2048',
        ]);

        $activePeriod = AcademicPeriod::getActive();
        if (!$activePeriod) {
            return redirect()->back()->with('error', 'Pendaftaran Ujian Metodologi Penelitian sedang ditutup.');
        }

        $mahasiswa = Auth::user()->mahasiswa;

        $existingGuard = PendaftaranMetodologi::where('mahasiswa_id', $mahasiswa->id)
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('status', ['pending', 'review', 'approved'])
            ->first();

        if ($existingGuard) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('warning', 'Pendaftaran metodologi Anda sedang diproses. Tidak dapat submit ulang.');
        }

        // Update no_hp if provided
        if ($request->no_hp) {
            $mahasiswa->update(['no_hp' => $request->no_hp]);
        }

        $pendaftaran = PendaftaranMetodologi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'email' => $request->email,
            'judul_penelitian' => $request->judul_penelitian,
            'dosen_pembimbing' => $request->dosen_pembimbing,
            'dosen_pembimbing_2' => $request->dosen_pembimbing_2,
            'kuliah_peminatan' => $request->kuliah_peminatan,
            'status' => 'pending',
            'academic_period_id' => $activePeriod->id,
        ]);

        Notification::create([
            'user_id' => $mahasiswa->user_id,
            'type' => 'pendaftaran',
            'title' => 'Pendaftaran Metodologi Berhasil',
            'message' => 'Pendaftaran ujian metodologi Anda telah dikirim dan sedang menunggu review.',
            'link' => route('mahasiswa.show-metodologi', $pendaftaran->id),
            'data' => json_encode(['status' => 'pending', 'type' => 'metodologi']),
            'is_read' => false
        ]);

        NotificationService::newMetodologi($pendaftaran);

        $admins = User::whereHas('role', function ($q) {
            $q->where('role', 'admin');
        })->get();

        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => 'pendaftaran',
                'title' => 'Pendaftaran Metodologi Baru',
                'message' => "Mahasiswa {$mahasiswa->user->name} ({$mahasiswa->npm}) telah mendaftar ujian metodologi.",
                'link' => route('admin.pendaftaran.metodologi.show', $pendaftaran->id),
                'data' => json_encode(['npm' => $mahasiswa->npm, 'nama' => $mahasiswa->user->name]),
                'is_read' => false
            ]);
        }

        // Upload dokumen
        $dokumenTypes = [
            'proposal_word' => 'Proposal Penelitian (Word)',
            'kartu_bimbingan' => 'Kartu Bimbingan',
            'surat_ijin_ujian' => 'Surat Ijin Mengikuti Ujian',
            'lembar_pengesahan' => 'Lembar Pengesahan'
        ];

        foreach ($dokumenTypes as $field => $displayName) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = $file->getClientOriginalExtension();
                $fileName = time() . '_' . $field . '.' . $extension;
                $path = $file->storeAs(
                    "dokumen/metodologi/{$pendaftaran->id}/{$field}",
                    $fileName,
                    'public'
                );

                DokumenMetodologi::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'jenis_dokumen' => $field,
                    'file_path' => $path
                ]);
            }
        }

        return redirect()->route('mahasiswa.dashboard')->with('success', 'Pendaftaran ujian metodologi berhasil dikirim');
    }

    public function showSkripsi($id)
    {
        $pendaftaran = PendaftaranSkripsi::with(['mahasiswa', 'dokumen'])->findOrFail($id);

        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        return view('mahasiswa.show-skripsi', compact('pendaftaran'));
    }

    // app/Http/Controllers/MahasiswaController.php

    public function editSkripsi($id)
    {
        $pendaftaran = PendaftaranSkripsi::with(['mahasiswa', 'dokumen'])->findOrFail($id);

        // Pastikan milik mahasiswa yang login
        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        // Ambil daftar dokumen yang perlu direvisi
        $revisiList = [];
        if ($pendaftaran->status == 'revision') {
            $revisiList = $pendaftaran->getCatatanRevisi();
        }

        $activePeriod = AcademicPeriod::getActive();
        $mahasiswa = Auth::user()->mahasiswa;
        $dosens = Dosen::active()->orderBy('name')->get();

        return view('mahasiswa.edit-skripsi', compact('pendaftaran', 'activePeriod', 'mahasiswa', 'dosens', 'revisiList'));
    }

    public function updateSkripsi(Request $request, $id)
    {
        $pendaftaran = PendaftaranSkripsi::findOrFail($id);

        // Pastikan milik mahasiswa yang login
        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        // Validasi hanya untuk dokumen yang perlu diupload ulang
        $revisiList = $pendaftaran->getCatatanRevisi();
        $rules = [];

        foreach ($revisiList as $revisi) {
            $field = $this->getFieldNameFromDokumen($revisi['dokumen']);
            if ($field) {
                $rules[$field] = 'required|file|mimes:pdf,jpg,jpeg,png|max:2048';
            }
        }

        // Jika ada dokumen yang diupload, validasi
        if (!empty($rules)) {
            $request->validate($rules);
        }

        // Upload dokumen yang direvisi
        foreach ($revisiList as $revisi) {
            $field = $this->getFieldNameFromDokumen($revisi['dokumen']);
            if ($field && $request->hasFile($field)) {
                // Hapus dokumen lama
                $oldDokumen = DokumenSkripsi::where('pendaftaran_id', $pendaftaran->id)
                    ->where('jenis_dokumen', $field)
                    ->first();
                if ($oldDokumen) {
                    Storage::disk('public')->delete($oldDokumen->file_path);
                    $oldDokumen->delete();
                }

                // Upload baru
                $file = $request->file($field);
                $path = $file->store("dokumen/skripsi/{$pendaftaran->id}/{$field}", 'public');

                DokumenSkripsi::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'jenis_dokumen' => $field,
                    'file_path' => $path
                ]);
            }
        }

        \App\Models\ReviewDetail::where('pendaftaran_id', $pendaftaran->id)
            ->where('pendaftaran_type', PendaftaranSkripsi::class)
            ->delete();

        $pendaftaran->update([
            'status' => 'review',
            'reviewer_notes' => null
        ]);

        NotificationService::revisionSubmitted($pendaftaran, 'skripsi');

        return redirect()->route('mahasiswa.dashboard')->with('success', 'Dokumen berhasil diupload ulang. Menunggu review kembali.');
    }

    private function getFieldNameFromDokumen($namaDokumen)
    {
        $mapping = [
            'Bukti Pembayaran Registrasi Terakhir' => 'bukti_pembayaran_registrasi',
            'Bukti Pembayaran Sidang' => 'bukti_pembayaran_sidang',
            'Bukti Pembayaran Skripsi' => 'bukti_pembayaran_skripsi',
            'Formulir Rencana Studi (FRS)' => 'frs',
            'Transkrip Nilai' => 'transkrip_nilai',
            'Surat Bebas Perpustakaan' => 'surat_bebas_perpus',
            'Surat Bebas Alat Tes' => 'surat_bebas_alat_tes',
            'Sertifikat Pesantren' => 'sertifikat_pesantren',
            'Sertifikat SKS Non Akademik' => 'sertifikat_sks_non_akademik',
            'Surat Lolos Turnitin' => 'surat_lolos_turnitin',
            'Sertifikat TOEFL' => 'sertifikat_toefl',
            'Pas Foto' => 'pas_foto',
            'Buku Bimbingan' => 'buku_bimbingan',
            'Surat Perbaikan' => 'surat_perbaikan',
            'Surat Ijin Sidang' => 'surat_ijin_sidang',
            'Berkas Skripsi' => 'berkas_skripsi'
        ];

        return $mapping[$namaDokumen] ?? null;
    }

    public function showMetodologi($id)
    {
        $pendaftaran = PendaftaranMetodologi::with(['mahasiswa.user', 'dokumen'])->findOrFail($id);

        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        return view('mahasiswa.show-metodologi', compact('pendaftaran'));
    }
    public function detailFeedback($id)
    {
        $feedback = FeedbackSkripsi::with('dosen')->findOrFail($id);

        // Pastikan feedback milik mahasiswa yang login
        $jadwal = $feedback->jadwal;
        $pendaftaran = $jadwal->pendaftaran;

        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        $rekomendasiMap = [
            'layak' => ['text' => 'Layak Sidang', 'class' => 'success'],
            'perbaikan_minor' => ['text' => 'Perbaikan Minor', 'class' => 'warning'],
            'perbaikan_mayor' => ['text' => 'Perbaikan Mayor', 'class' => 'danger'],
            'tidak_layak' => ['text' => 'Tidak Layak Sidang', 'class' => 'dark'],
        ];

        return response()->json([
            'nama_dosen' => $feedback->nama_dosen,
            'created_at' => $feedback->created_at->format('d F Y H:i'),
            'rekomendasi_text' => $rekomendasiMap[$feedback->rekomendasi]['text'] ?? $feedback->rekomendasi,
            'rekomendasi_class' => $rekomendasiMap[$feedback->rekomendasi]['class'] ?? 'secondary',
            'catatan_bagian_depan' => $feedback->catatan_bagian_depan,
            'catatan_bab1' => $feedback->catatan_bab1,
            'catatan_bab2' => $feedback->catatan_bab2,
            'catatan_bab3' => $feedback->catatan_bab3,
            'catatan_bab4' => $feedback->catatan_bab4,
            'catatan_bab5' => $feedback->catatan_bab5,
            'catatan_daftar_pustaka' => $feedback->catatan_daftar_pustaka,
            'catatan_presentasi' => $feedback->catatan_presentasi,
            'catatan_perbaikan' => $feedback->catatan_perbaikan,
            'file_catatan' => $feedback->file_catatan,
            'file_catatan_url' => $feedback->file_catatan ? Storage::url($feedback->file_catatan) : null,
        ]);
    }

    public function detailPenilaian($id)
    {
        $penilaian = PenilaianSkripsi::findOrFail($id);

        // Pastikan penilaian milik mahasiswa yang login
        $jadwal = $penilaian->jadwal;
        $pendaftaran = $jadwal->pendaftaran;

        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        return response()->json([
            'nama_dosen_penguji' => $penilaian->nama_dosen_penguji,
            'bobot' => $penilaian->bobot,
            'nilai_fenomena' => $penilaian->nilai_fenomena,
            'nilai_variabel' => $penilaian->nilai_variabel,
            'nilai_teori_metode' => $penilaian->nilai_teori_metode,
            'nilai_alat_ukur' => $penilaian->nilai_alat_ukur,
            'nilai_analisis' => $penilaian->nilai_analisis,
            'nilai_simpulan_saran' => $penilaian->nilai_simpulan_saran,
            'nilai_presentasi' => $penilaian->nilai_presentasi,
            'jumlah' => $penilaian->jumlah,
            'nilai_akhir' => $penilaian->nilai_akhir,
            'catatan' => $penilaian->catatan,
        ]);
    }

    public function history()
    {
        $mahasiswa = Auth::user()->mahasiswa;

        $skripsi = \App\Models\PendaftaranSkripsi::with(['academicPeriod', 'gelombang', 'reviewer', 'jadwal'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', '!=', 'belum_daftar')
            ->latest()
            ->get();

        $metodologi = \App\Models\PendaftaranMetodologi::with(['academicPeriod', 'reviewer', 'jadwal'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', '!=', 'belum_daftar')
            ->latest()
            ->get();

        return view('mahasiswa.history', compact('skripsi', 'metodologi', 'mahasiswa'));
    }
}
