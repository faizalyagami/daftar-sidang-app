@extends('layouts.app')

@section('title', 'Edit Pendaftaran Skripsi (Google Drive)')

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h4 class="mb-1">
                            <i class="bi bi-google me-2 text-danger"></i>
                            Edit Pendaftaran Sidang Skripsi (Link Google Drive)
                        </h4>
                        <p class="text-muted mb-0">Perbarui link Google Drive untuk dokumen yang diminta revisi</p>
                    </div>
                </div>

                @if (count($revisiList) > 0)
                    <div class="alert alert-warning mb-4">
                        <h5 class="alert-heading"><i class="bi bi-exclamation-triangle-fill"></i> Dokumen Perlu Diperbarui
                        </h5>
                        <ul class="mb-0">
                            @foreach ($revisiList as $revisi)
                                <li><strong>{{ $revisi['dokumen'] }}</strong>: {{ $revisi['komentar'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <form action="{{ route('mahasiswa.skripsi-gdrive.update', $pendaftaran->id) }}" method="POST"
                            id="editSkripsiForm">
                            @csrf
                            @method('PUT')

                            <div class="mb-4">
                                <h5>Informasi Pendaftaran</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Judul Skripsi</label>
                                        <p class="form-control-static border rounded p-2 bg-light">
                                            {{ $pendaftaran->judul_skripsi }}</p>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Dosen Pembimbing</label>
                                        <p class="form-control-static border rounded p-2 bg-light">
                                            {{ $pendaftaran->dosen_pembimbing }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <h5>Perbarui Link Google Drive</h5>
                                <div class="alert alert-info mb-3">
                                    <i class="bi bi-info-circle-fill me-2"></i>
                                    Hanya perbarui dokumen yang diminta reviewer. Pastikan link tetap dapat diakses publik.
                                </div>

                                @php
                                    $fieldMap = [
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
                                        'Berkas Skripsi' => 'berkas_skripsi',
                                    ];
                                @endphp

                                @foreach ($revisiList as $revisi)
                                    @php
                                        $fieldName = $fieldMap[$revisi['dokumen']] ?? null;
                                        $existing = $fieldName ? $dokumenList[$fieldName] ?? null : null;
                                    @endphp
                                    @if ($fieldName)
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">{{ $revisi['dokumen'] }} <span
                                                    class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                                                <input type="url"
                                                    class="form-control @error($fieldName) is-invalid @enderror"
                                                    name="{{ $fieldName }}"
                                                    value="{{ old($fieldName, $existing->link_url ?? '') }}"
                                                    placeholder="https://drive.google.com/file/d/.../view" required>
                                            </div>
                                            <small class="text-muted">
                                                Link lama: {{ $existing->link_url ?? '-' }}
                                            </small>
                                            @error($fieldName)
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                            <div class="d-flex justify-content-between gap-3 mt-4">
                                <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-secondary px-4">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary px-5" id="submitBtn">
                                    <i class="bi bi-save"></i> Perbarui Link
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('editSkripsiForm')?.addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Menyimpan...';
        });
    </script>
@endpush
