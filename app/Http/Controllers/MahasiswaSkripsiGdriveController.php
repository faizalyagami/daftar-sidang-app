<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\DokumenSkripsi;
use App\Models\Dosen;
use App\Models\PendaftaranSkripsi;
use App\Models\ReviewDetail;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class MahasiswaSkripsiGdriveController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!Auth::check()) return redirect()->route('login');
            $userRole = Auth::user()->role->role ?? null;
            if ($userRole !== 'mahasiswa') {
                abort(403, 'Unauthorized access.');
            }
            return $next($request);
        });
    }

    /** Daftar field dokumen + label */
    private function dokumenFields(): array
    {
        return [
            'bukti_pembayaran_registrasi' => 'Bukti Pembayaran Registrasi Terakhir',
            'bukti_pembayaran_sidang'     => 'Bukti Pembayaran Biaya Sidang',
            'bukti_pembayaran_skripsi'    => 'Bukti Pembayaran Skripsi',
            'frs'                         => 'Formulir Rencana Studi (FRS)',
            'transkrip_nilai'             => 'Transkrip Nilai Terakhir',
            'surat_bebas_perpus'          => 'Surat Bebas Perpustakaan',
            'surat_bebas_alat_tes'        => 'Surat Bebas Peminjaman Alat Tes',
            'sertifikat_pesantren'        => 'Sertifikat Pesantren Calon Sarjana',
            'sertifikat_sks_non_akademik' => 'Sertifikat SKS Non Akademik',
            'surat_lolos_turnitin'        => 'Surat Lolos Turn It In',
            'sertifikat_toefl'            => 'Sertifikat TOEFL',
            'pas_foto'                    => 'Pas Foto',
            'buku_bimbingan'              => 'Buku Bimbingan',
            'surat_perbaikan'             => 'Surat Perbaikan Hasil Seminar Skripsi',
            'surat_ijin_sidang'           => 'Surat Pernyataan Ijin Mengikuti Sidang Skripsi',
            'berkas_skripsi'              => 'Berkas Skripsi Softcopy',
        ];
    }

    /** Validasi semua link: required, URL, mengandung domain google */
    private function validateLinks(Request $request, array $fields, bool $onlyRevisi = false): array
    {
        $rules = [
            'judul_skripsi'    => 'required|string',
            'dosen_pembimbing' => 'required|string',
            'narasumber'       => 'nullable|string',
            'tanggal_seminar'  => 'nullable|date',
        ];

        foreach ($fields as $field => $label) {
            if ($onlyRevisi && !$request->has($field)) {
                continue;
            }
            $rules[$field] = [
                'required',
                'url',
                'max:500',
                function ($attribute, $value, $fail) {
                    $allowed = ['drive.google.com', 'docs.google.com', 'photos.app.goo.gl', 'photos.google.com'];
                    foreach ($allowed as $domain) {
                        if (stripos($value, $domain) !== false) return;
                    }
                    $fail('Link harus berupa Google Drive (drive.google.com atau docs.google.com).');
                },
            ];
        }

        return $request->validate($rules, [], $fields);
    }

    public function create()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $dosens    = Dosen::active()->orderBy('name')->get();
        $activePeriod = AcademicPeriod::getActive();
        $statuses = ['pending', 'review', 'approved', 'revision', 'rejected'];

        if (!$activePeriod) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('error', 'Tidak ada periode aktif.');
        }

        $existing = PendaftaranSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('status', $statuses)
            ->latest()
            ->first();

        if ($existing) {
            if ($existing->status == 'revision') {
                return redirect()->route('mahasiswa.skripsi-gdrive.edit', $existing->id)
                    ->with('warning', 'Anda memiliki pendaftaran yang perlu direvisi. Silahkan perbarui link Gdrive.');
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

        return view('mahasiswa.daftar-skripsi-gdrive', compact('activePeriod', 'mahasiswa', 'dosens'));
    }

    /** Simpan pendaftaran (create) */
    public function store(Request $request)
    {
        $fields = $this->dokumenFields();
        $validated = $this->validateLinks($request, $fields);

        $activePeriod = AcademicPeriod::getActive();
        if (!$activePeriod) {
            return redirect()->back()->with('error', 'Pendaftaran ditutup.');
        }

        $mahasiswa = Auth::user()->mahasiswa;
        if (!$mahasiswa) {
            return redirect()->back()->with('error', 'Data mahasiswa tidak ditemukan.');
        }

        $existing = PendaftaranSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('status', ['pending', 'review', 'approved'])
            ->first();

        if ($existing) {
            return redirect()->route('mahasiswa.dashboard')
                ->with('warning', 'Pendaftaran Anda sedang diproses. Tidak dapat submit ulang.');
        }

        $dosenPembimbing = Dosen::where('name', $request->dosen_pembimbing)->first();

        $pendaftaran = PendaftaranSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->where('academic_period_id', $activePeriod->id)
            ->first();

        if ($pendaftaran) {
            $pendaftaran->update([
                'judul_skripsi'       => $request->judul_skripsi,
                'dosen_pembimbing'    => $request->dosen_pembimbing,
                'dosen_pembimbing_id' => $dosenPembimbing->id ?? null,
                'narasumber'          => $request->narasumber,
                'tanggal_seminar'     => $request->tanggal_seminar,
                'status'              => 'pending',
            ]);
        } else {
            $pendaftaran = PendaftaranSkripsi::create([
                'mahasiswa_id'        => $mahasiswa->id,
                'academic_period_id'  => $activePeriod->id,
                'judul_skripsi'       => $request->judul_skripsi,
                'dosen_pembimbing'    => $request->dosen_pembimbing,
                'dosen_pembimbing_id' => $dosenPembimbing->id ?? null,
                'narasumber'          => $request->narasumber,
                'tanggal_seminar'     => $request->tanggal_seminar,
                'status'              => 'pending',
            ]);
        }

        // Simpan link gdrive ke dokumen_skripsi
        foreach ($fields as $field => $label) {
            DokumenSkripsi::updateOrCreate(
                [
                    'pendaftaran_id' => $pendaftaran->id,
                    'jenis_dokumen'  => $field,
                ],
                [
                    'link_url'  => $request->$field,
                    'file_path' => null,
                ]
            );
        }

        NotificationService::newSkripsi($pendaftaran);

        return redirect()->route('mahasiswa.dashboard')
            ->with('success', 'Pendaftaran skripsi (link Google Drive) berhasil dikirim.');
    }

    /** Form edit (revisi) */
    public function edit($id)
    {
        $pendaftaran = PendaftaranSkripsi::with(['mahasiswa', 'dokumen'])->findOrFail($id);

        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        $revisiList = [];
        if ($pendaftaran->status === 'revision') {
            $revisiList = $pendaftaran->getCatatanRevisi();
        }

        $activePeriod = AcademicPeriod::getActive();
        $mahasiswa    = Auth::user()->mahasiswa;
        $dosens       = Dosen::active()->orderBy('name')->get();

        // mapping nama dokumen → field
        $dokumenList = collect($pendaftaran->dokumen)->keyBy('jenis_dokumen');

        return view('mahasiswa.edit-skripsi-gdrive', compact(
            'pendaftaran',
            'activePeriod',
            'mahasiswa',
            'dosens',
            'revisiList',
            'dokumenList'
        ));
    }

    /** Simpan revisi */
    public function update(Request $request, $id)
    {
        $pendaftaran = PendaftaranSkripsi::findOrFail($id);

        if ($pendaftaran->mahasiswa_id != Auth::user()->mahasiswa->id) {
            abort(403);
        }

        $revisiList = $pendaftaran->status === 'revision' ? $pendaftaran->getCatatanRevisi() : [];
        $fields = $this->dokumenFields();

        // Validasi hanya untuk field yang diminta revisi
        $rules = [];
        foreach ($revisiList as $revisi) {
            $field = $this->getFieldNameFromDokumen($revisi['dokumen']);
            if ($field) {
                $rules[$field] = [
                    'required',
                    'url',
                    'max:500',
                    function ($attribute, $value, $fail) {
                        $allowed = ['drive.google.com', 'docs.google.com'];
                        foreach ($allowed as $domain) {
                            if (stripos($value, $domain) !== false) return;
                        }
                        $fail('Link harus berupa Google Drive.');
                    },
                ];
            }
        }

        if (!empty($rules)) {
            $request->validate($rules);
        }

        // Update link
        foreach ($revisiList as $revisi) {
            $field = $this->getFieldNameFromDokumen($revisi['dokumen']);
            if ($field && $request->filled($field)) {
                DokumenSkripsi::updateOrCreate(
                    [
                        'pendaftaran_id' => $pendaftaran->id,
                        'jenis_dokumen'  => $field,
                    ],
                    [
                        'link_url'  => $request->$field,
                        'file_path' => null,
                    ]
                );
            }
        }

        // Reset review detail & status
        ReviewDetail::where('pendaftaran_id', $pendaftaran->id)
            ->where('pendaftaran_type', PendaftaranSkripsi::class)
            ->delete();

        $pendaftaran->update([
            'status'         => 'review',
            'reviewer_notes' => null,
        ]);

        NotificationService::revisionSubmitted($pendaftaran, 'skripsi');

        return redirect()->route('mahasiswa.dashboard')
            ->with('success', 'Link Google Drive berhasil diperbarui. Menunggu review kembali.');
    }

    private function getFieldNameFromDokumen($namaDokumen): ?string
    {
        $mapping = [
            'Bukti Pembayaran Registrasi Terakhir' => 'bukti_pembayaran_registrasi',
            'Bukti Pembayaran Sidang'              => 'bukti_pembayaran_sidang',
            'Bukti Pembayaran Skripsi'             => 'bukti_pembayaran_skripsi',
            'Formulir Rencana Studi (FRS)'         => 'frs',
            'Transkrip Nilai'                      => 'transkrip_nilai',
            'Surat Bebas Perpustakaan'             => 'surat_bebas_perpus',
            'Surat Bebas Alat Tes'                 => 'surat_bebas_alat_tes',
            'Sertifikat Pesantren'                 => 'sertifikat_pesantren',
            'Sertifikat SKS Non Akademik'          => 'sertifikat_sks_non_akademik',
            'Surat Lolos Turnitin'                 => 'surat_lolos_turnitin',
            'Sertifikat TOEFL'                     => 'sertifikat_toefl',
            'Pas Foto'                             => 'pas_foto',
            'Buku Bimbingan'                       => 'buku_bimbingan',
            'Surat Perbaikan'                      => 'surat_perbaikan',
            'Surat Ijin Sidang'                    => 'surat_ijin_sidang',
            'Berkas Skripsi'                       => 'berkas_skripsi',
        ];
        return $mapping[$namaDokumen] ?? null;
    }
}
