@extends('layouts.app')

@section('title', 'Review Pendaftaran Skripsi (Google Drive)')

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card fade-in">
                <div class="card-header-custom">
                    <h5 class="mb-0">
                        <i class="bi bi-google me-2 text-danger"></i>
                        Review Pendaftaran Sidang Skripsi (Link Google Drive)
                    </h5>
                    <small class="text-white-50">Periksa setiap link dokumen Google Drive dan berikan komentar</small>
                </div>
                <div class="card-body">

                    {{-- Info Mahasiswa --}}
                    <div class="alert alert-info mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Nama:</strong> {{ $pendaftaran->mahasiswa->user->name }}<br>
                                <strong>NPM:</strong> {{ $pendaftaran->mahasiswa->npm }}
                            </div>
                            <div class="col-md-6">
                                <strong>Judul Skripsi:</strong> {{ $pendaftaran->judul_skripsi }}<br>
                                <strong>Dosen Pembimbing:</strong> {{ $pendaftaran->dosen_pembimbing }}
                            </div>
                        </div>
                    </div>

                    {{-- Status review --}}
                    @php $isReviewCompleted = $pendaftaran->status != 'review'; @endphp

                    @if ($isReviewCompleted)
                        <div class="alert alert-success mb-4">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill fs-2 me-3 text-success"></i>
                                <div>
                                    <h6 class="mb-1">✅ Review Telah Diselesaikan</h6>
                                    <p class="mb-0 text-muted">Review untuk pendaftaran ini sudah selesai.
                                        @if ($pendaftaran->status == 'approved')
                                            Pendaftaran telah disetujui untuk lanjut sidang.
                                        @elseif($pendaftaran->status == 'revision')
                                            Mahasiswa perlu melakukan revisi link Google Drive.
                                        @elseif($pendaftaran->status == 'rejected')
                                            Pendaftaran ditolak.
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Petunjuk GDrive --}}
                    <div class="alert alert-warning small">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        <strong>Catatan:</strong> Semua dokumen berupa <strong>link Google Drive</strong>.
                        Jika link tidak bisa dibuka, kemungkinan mahasiswa lupa men-set sharing
                        <em>"Anyone with the link"</em> → tandai <strong>Invalid</strong> atau <strong>Perlu Upload
                            Ulang</strong>
                        dengan komentar.
                    </div>

                    <form id="reviewForm" action="{{ route('reviewer.skripsi-gdrive.submit', $pendaftaran->id) }}"
                        method="POST">
                        @csrf

                        <h6 class="mb-3">Review Link Dokumen</h6>

                        {{-- Ringkasan --}}
                        @php
                            $jmlGdrive = $pendaftaran->dokumen->filter(fn($d) => !empty($d->link_url))->count();
                            $jmlUpload = $pendaftaran->dokumen
                                ->filter(fn($d) => !empty($d->file_path) && empty($d->link_url))
                                ->count();
                            $jmlKosong = $pendaftaran->dokumen
                                ->filter(fn($d) => empty($d->link_url) && empty($d->file_path))
                                ->count();
                        @endphp
                        <div class="alert alert-secondary d-flex gap-3 small py-2 px-3 mb-3">
                            <span><i class="bi bi-google text-danger"></i> <strong>{{ $jmlGdrive }}</strong> link Google
                                Drive</span>
                            @if ($jmlUpload > 0)
                                <span><i class="bi bi-cloud-upload text-primary"></i> <strong>{{ $jmlUpload }}</strong>
                                    upload file</span>
                            @endif
                            @if ($jmlKosong > 0)
                                <span class="text-warning"><i class="bi bi-exclamation-triangle"></i>
                                    <strong>{{ $jmlKosong }}</strong> belum tersedia</span>
                            @endif
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th width="30%">Jenis Dokumen</th>
                                        <th width="25%">Link Google Drive</th>
                                        <th width="20%">Status</th>
                                        <th width="25%">Komentar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pendaftaran->dokumen as $dokumen)
                                        @php
                                            $review = $reviewMap[$dokumen->jenis_dokumen] ?? null;
                                            $dokumenName = match ($dokumen->jenis_dokumen) {
                                                'bukti_pembayaran_registrasi' => 'Bukti Pembayaran Registrasi Terakhir',
                                                'bukti_pembayaran_sidang' => 'Bukti Pembayaran Biaya Sidang',
                                                'bukti_pembayaran_skripsi' => 'Bukti Pembayaran Skripsi',
                                                'frs' => 'Formulir Rencana Studi (FRS)',
                                                'transkrip_nilai' => 'Transkrip Nilai Terakhir',
                                                'surat_bebas_perpus'
                                                    => 'Surat Bebas Perpustakaan Pusat Universitas dan Perpustakaan BEM-F Psikologi Unisba',
                                                'surat_bebas_alat_tes'
                                                    => 'Surat Bebas Peminjaman Alat Tes dan Material lain dari Lab. Psikologi Unisba',
                                                'sertifikat_pesantren' => 'Sertifikat Pesantren Calon Sarjana',
                                                'sertifikat_sks_non_akademik' => 'Sertifikat SKS Non Akademik',
                                                'surat_lolos_turnitin' => 'Surat Lolos Turn It In <25%',
                                                'sertifikat_toefl' => 'Sertifikat Lulus TOEFL (Min.475)',
                                                'pas_foto' => 'Pas Foto (Latar biru)',
                                                'buku_bimbingan' => 'Buku Bimbingan',
                                                'surat_perbaikan' => 'Surat perbaikan hasil seminar skripsi',
                                                'surat_ijin_sidang' => 'Surat Pernyataan Ijin Mengikuti Sidang Skripsi',
                                                'berkas_skripsi' => 'Berkas Skripsi Softcopy',
                                                default => ucfirst(str_replace('_', ' ', $dokumen->jenis_dokumen)),
                                            };
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $dokumenName }}</strong>
                                                @if ($isReviewCompleted)
                                                    <br>
                                                    @if ($review && $review->status == 'valid')
                                                        <span class="badge bg-success mt-1">Sudah divalidasi</span>
                                                    @elseif($review && $review->status == 'invalid')
                                                        <span class="badge bg-danger mt-1">Sudah ditandai Invalid</span>
                                                    @elseif($review && $review->status == 'reupload')
                                                        <span class="badge bg-warning mt-1">Perlu Upload Ulang</span>
                                                    @endif
                                                @endif
                                            </td>

                                            {{-- ✅ Link Google Drive --}}
                                            <td>
                                                @if ($dokumen->link_url)
                                                    <a href="{{ $dokumen->link_url }}" target="_blank" rel="noopener"
                                                        class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-box-arrow-up-right"></i> Buka Link GDrive
                                                    </a>
                                                    <div class="mt-1">
                                                        <span class="badge bg-danger">Google Drive</span>
                                                    </div>
                                                    <div class="small text-muted mt-1 text-truncate"
                                                        style="max-width: 220px;" title="{{ $dokumen->link_url }}">
                                                        {{ $dokumen->link_url }}
                                                    </div>
                                                @elseif ($dokumen->file_path)
                                                    <a href="{{ Storage::url($dokumen->file_path) }}" target="_blank"
                                                        class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> Lihat Dokumen (Upload)
                                                    </a>
                                                    <div class="mt-1">
                                                        <span class="badge bg-secondary">File Upload</span>
                                                    </div>
                                                @else
                                                    <span class="badge bg-warning text-dark">Dokumen belum tersedia</span>
                                                @endif
                                            </td>

                                            <td>
                                                <div class="d-flex flex-column gap-2">
                                                    <select name="reviews[{{ $dokumen->jenis_dokumen }}][status]"
                                                        class="form-select form-select-sm status-select"
                                                        data-dokumen="{{ $dokumen->jenis_dokumen }}"
                                                        onchange="toggleKomentar(this)"
                                                        {{ $isReviewCompleted ? 'disabled' : '' }} required>

                                                        <option value="" disabled {{ !$review ? 'selected' : '' }}>
                                                            -- Pilih Status --
                                                        </option>

                                                        <option value="valid"
                                                            {{ $review && $review->status == 'valid' ? 'selected' : '' }}>
                                                            ✓ Valid
                                                        </option>

                                                        <option value="invalid"
                                                            {{ $review && $review->status == 'invalid' ? 'selected' : '' }}>
                                                            ✗ Invalid
                                                        </option>

                                                        <option value="reupload"
                                                            {{ $review && $review->status == 'reupload' ? 'selected' : '' }}>
                                                            ↻ Perlu Revisi
                                                        </option>
                                                    </select>

                                                    {{-- Badge Status --}}
                                                    <div>
                                                        <span
                                                            class="badge status-badge
                {{ $review && $review->status == 'valid' ? 'bg-success' : '' }}
                {{ $review && $review->status == 'invalid' ? 'bg-danger' : '' }}
                {{ $review && $review->status == 'reupload' ? 'bg-warning text-dark' : '' }}
                {{ !$review || !$review->status ? 'bg-secondary' : '' }}">

                                                            @if ($review && $review->status == 'valid')
                                                                <i class="bi bi-check-circle-fill me-1"></i> Valid
                                                            @elseif ($review && $review->status == 'invalid')
                                                                <i class="bi bi-x-circle-fill me-1"></i> Invalid
                                                            @elseif ($review && $review->status == 'reupload')
                                                                <i class="bi bi-arrow-repeat me-1"></i> Perlu Revisi
                                                            @else
                                                                <i class="bi bi-hourglass me-1"></i> Belum Dipilih
                                                            @endif
                                                        </span>
                                                    </div>

                                                    @if ($isReviewCompleted && $review && $review->status)
                                                        <small class="text-muted">
                                                            <i class="bi bi-lock-fill"></i>
                                                            Status tidak dapat diubah.
                                                        </small>
                                                    @endif
                                                </div>
                                            </td>

                                            <td>
                                                <textarea name="reviews[{{ $dokumen->jenis_dokumen }}][komentar]"
                                                    class="form-control form-control-sm komentar-textarea" rows="2"
                                                    placeholder="Berikan komentar jika link tidak bisa diakses atau isi tidak sesuai..."
                                                    data-dokumen="{{ $dokumen->jenis_dokumen }}" {{ $isReviewCompleted ? 'readonly' : '' }}>{{ $review->komentar ?? '' }}</textarea>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Catatan Keseluruhan --}}
                        <div class="mt-4">
                            <label class="form-label fw-bold">Catatan Keseluruhan</label>
                            <textarea name="overall_notes" class="form-control" rows="3" placeholder="Berikan catatan umum untuk mahasiswa..."
                                {{ $isReviewCompleted ? 'readonly' : '' }}>{{ $pendaftaran->reviewer_notes }}</textarea>
                            @if ($isReviewCompleted && $pendaftaran->reviewer_notes)
                                <div class="small text-muted mt-1">Catatan sudah disimpan dan tidak dapat diubah.</div>
                            @endif
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="{{ route('reviewer.dashboard') }}" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            @if (!$isReviewCompleted)
                                <button type="button" class="btn btn-primary" onclick="confirmReview()">
                                    <i class="bi bi-save"></i> Simpan Review
                                </button>
                            @else
                                <a href="{{ route('reviewer.dashboard') }}" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Kembali ke Dashboard
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function toggleKomentar(select) {
            const dokumen = select.getAttribute('data-dokumen');

            const komentarTextarea = document.querySelector(
                `.komentar-textarea[data-dokumen="${dokumen}"]`
            );

            const row = select.closest('td');
            const badge = row.querySelector('.status-badge');

            // Reset badge
            badge.className = 'badge status-badge';

            if (select.value === 'valid') {
                badge.classList.add('bg-success');
                badge.innerHTML =
                    '<i class="bi bi-check-circle-fill me-1"></i> Valid';

                komentarTextarea.required = false;
                komentarTextarea.placeholder =
                    'Berikan komentar jika diperlukan...';

                komentarTextarea.style.borderColor = '';
                komentarTextarea.style.backgroundColor = '';

            } else if (select.value === 'invalid') {
                badge.classList.add('bg-danger');
                badge.innerHTML =
                    '<i class="bi bi-x-circle-fill me-1"></i> Invalid';

                komentarTextarea.required = true;
                komentarTextarea.placeholder =
                    'Wajib diisi: Jelaskan mengapa link/dokumen ini tidak valid...';

                komentarTextarea.style.borderColor = '#dc3545';
                komentarTextarea.style.backgroundColor = '#fff3cd';

            } else if (select.value === 'reupload') {
                badge.classList.add('bg-warning', 'text-dark');
                badge.innerHTML =
                    '<i class="bi bi-arrow-repeat me-1"></i> Perlu Revisi';

                komentarTextarea.required = true;
                komentarTextarea.placeholder =
                    'Wajib diisi: Jelaskan perbaikan yang diperlukan...';

                komentarTextarea.style.borderColor = '#ffc107';
                komentarTextarea.style.backgroundColor = '#fff3cd';

            } else {
                badge.classList.add('bg-secondary');
                badge.innerHTML =
                    '<i class="bi bi-hourglass me-1"></i> Belum Dipilih';

                komentarTextarea.required = false;
                komentarTextarea.style.borderColor = '';
                komentarTextarea.style.backgroundColor = '';
            }
        }

        function confirmReview() {
            let hasEmptyStatus = false;
            let hasEmptyComment = false;
            let errorMessages = [];

            document.querySelectorAll('.status-select').forEach(s => s.style.borderColor = '');
            document.querySelectorAll('.komentar-textarea').forEach(t => {
                t.style.borderColor = '';
                t.style.backgroundColor = '';
            });

            document.querySelectorAll('.status-select').forEach(select => {
                const dokumen = select.dataset.dokumen;
                const komentar = document.querySelector(`.komentar-textarea[data-dokumen="${dokumen}"]`);
                const row = select.closest('tr');
                const namaDokumen = row.querySelector('td:first-child strong')?.innerText || dokumen;

                if (!select.value || select.value === '') {
                    hasEmptyStatus = true;
                    select.style.borderColor = '#dc3545';
                    errorMessages.push(`- ${namaDokumen}: status belum dipilih`);
                }

                if (select.value === 'invalid' || select.value === 'reupload') {
                    if (!komentar.value || !komentar.value.trim()) {
                        hasEmptyComment = true;
                        komentar.style.borderColor = '#dc3545';
                        komentar.style.backgroundColor = '#fff3cd';
                        errorMessages.push(
                            `- ${namaDokumen}: komentar wajib diisi (status: ${select.value === 'invalid' ? 'Invalid' : 'Perlu Upload Ulang'})`
                        );
                    }
                }
            });

            if (hasEmptyStatus || hasEmptyComment) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Review Belum Lengkap',
                    html: `<div class="text-left">${errorMessages.join('<br>')}</div>`,
                    confirmButtonColor: '#6366f1'
                });
                return false;
            }

            Swal.fire({
                title: 'Simpan Hasil Review?',
                html: `
                    <div class="text-start">
                        <p class="mb-2"><i class="bi bi-person-fill text-primary"></i> Review akan disimpan.</p>
                        <p class="mb-0"><i class="bi bi-bell-fill text-warning"></i> Mahasiswa akan menerima notifikasi.</p>
                    </div>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-check-circle"></i> Ya, Simpan',
                cancelButtonText: '<i class="bi bi-x-circle"></i> Batal',
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#6b7280',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menyimpan...',
                        text: 'Mohon tunggu',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('reviewForm').submit();
                }
            });

            return false;
        }

        document.querySelectorAll('.status-select').forEach(select => {
            if (select.value) toggleKomentar(select);
        });
    </script>
@endpush
