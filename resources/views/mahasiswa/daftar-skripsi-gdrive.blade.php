@extends('layouts.app')

@section('title', 'Daftar Sidang Skripsi (Google Drive)')

@section('content')
    <style>
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .05);
        }

        .form-section h5 {
            color: #667eea;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
        }

        .period-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .link-input-group .input-group-text {
            background: #eef2ff;
            color: #4c51bf;
            border-color: #dee2e6;
        }

        .link-hint {
            font-size: 11px;
            color: #6c757d;
        }

        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #fff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin .6s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>

    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-10">

                <!-- Header -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <h4 class="mb-1">
                                    <i class="bi bi-google me-2 text-danger"></i>
                                    Formulir Pendaftaran Sidang Skripsi (Link Google Drive)
                                </h4>
                                <p class="text-muted mb-0">Tempel link Google Drive untuk setiap dokumen</p>
                            </div>
                            <div class="period-badge mt-2 mt-sm-0">
                                <i class="bi bi-calendar-week"></i>
                                Periode Aktif:
                                @if ($activePeriod)
                                    {{ $activePeriod->semester }} {{ $activePeriod->tahun_akademik }}
                                @else
                                    Belum diatur
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Errors --}}
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="bi bi-exclamation-triangle-fill"></i> Terjadi Kesalahan:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if (!$activePeriod || !$activePeriod->isSkripsiRegistrationOpen())
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-5 text-center">
                            <i class="bi bi-exclamation-triangle-fill fs-1 text-danger mb-3 d-block"></i>
                            <h4 class="text-danger mb-3">Pendaftaran Sidang Skripsi Sedang Ditutup</h4>
                            <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-primary mt-3">
                                <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
                            </a>
                        </div>
                    </div>
                @else
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <form action="{{ route('mahasiswa.skripsi-gdrive.store') }}" method="POST" id="skripsiForm">
                                @csrf

                                <!-- Data Pendaftaran -->
                                <div class="form-section">
                                    <h5><i class="bi bi-info-circle me-2"></i> Data Pendaftaran</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email Address <span
                                                    class="text-danger">*</span></label>
                                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                                name="email" value="{{ old('email', Auth::user()->email) }}" required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" value="{{ Auth::user()->name }}"
                                                readonly disabled>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">NPM</label>
                                            <input type="text" class="form-control" value="{{ $mahasiswa->npm ?? '-' }}"
                                                readonly disabled>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">No Handphone <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('no_hp') is-invalid @enderror"
                                                name="no_hp" value="{{ old('no_hp', $mahasiswa->no_hp ?? '') }}"
                                                required>
                                            @error('no_hp')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-12 mb-3">
                                            <label class="form-label fw-semibold">Judul Skripsi <span
                                                    class="text-danger">*</span></label>
                                            <textarea class="form-control @error('judul_skripsi') is-invalid @enderror" name="judul_skripsi" rows="3"
                                                required>{{ old('judul_skripsi') }}</textarea>
                                            @error('judul_skripsi')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-semibold">Dosen Pembimbing 1 <span
                                                    class="text-danger">*</span></label>
                                            <select
                                                class="form-select select2-dosen @error('dosen_pembimbing') is-invalid @enderror"
                                                name="dosen_pembimbing" style="width: 100%;" required>
                                                <option value="">-- Cari Dosen Pembimbing --</option>
                                                @foreach ($dosens as $dosen)
                                                    <option value="{{ $dosen->name }}"
                                                        {{ old('dosen_pembimbing') == $dosen->name ? 'selected' : '' }}>
                                                        {{ $dosen->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('dosen_pembimbing')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-semibold">Narasumber Seminar Skripsi</label>
                                            <select
                                                class="form-select select2-dosen @error('narasumber') is-invalid @enderror"
                                                name="narasumber" style="width: 100%;">
                                                <option value="">-- Cari Narasumber --</option>
                                                @foreach ($dosens as $dosen)
                                                    <option value="{{ $dosen->name }}"
                                                        {{ old('narasumber') == $dosen->name ? 'selected' : '' }}>
                                                        {{ $dosen->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('narasumber')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-semibold">Tanggal Seminar</label>
                                            <input type="date"
                                                class="form-control @error('tanggal_seminar') is-invalid @enderror"
                                                name="tanggal_seminar" value="{{ old('tanggal_seminar') }}">
                                            @error('tanggal_seminar')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <!-- Link Google Drive -->
                                <div class="form-section">
                                    <h5><i class="bi bi-google me-2 text-danger"></i> Link Dokumen Persyaratan (Google
                                        Drive)</h5>
                                    <div class="alert alert-info mb-4">
                                        <i class="bi bi-info-circle-fill me-2"></i>
                                        <strong>Petunjuk:</strong>
                                        <ul class="mb-0 mt-2">
                                            <li>Upload file ke Google Drive Anda terlebih dahulu.</li>
                                            <li>Klik kanan file → <strong>Share</strong> → atur akses ke <em>"Anyone with
                                                    the link"</em> (Siapa saja yang memiliki link).</li>
                                            <li>Copy link, lalu tempel di kolom di bawah ini.</li>
                                            <li>Contoh format:
                                                <code>https://drive.google.com/file/d/xxxxx/view?usp=sharing</code>
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="row">
                                        @php
                                            $dokumenFields = [
                                                'bukti_pembayaran_registrasi' => 'Bukti Pembayaran Registrasi Terakhir',
                                                'bukti_pembayaran_sidang' => 'Bukti Pembayaran Biaya Sidang',
                                                'bukti_pembayaran_skripsi' => 'Bukti Pembayaran Skripsi',
                                                'frs' => 'Formulir Rencana Studi (FRS)',
                                                'transkrip_nilai' => 'Transkrip Nilai Terakhir',
                                                'surat_bebas_perpus' => 'Surat Bebas Perpustakaan',
                                                'surat_bebas_alat_tes' => 'Surat Bebas Peminjaman Alat Tes',
                                                'sertifikat_pesantren' => 'Sertifikat Pesantren Calon Sarjana',
                                                'sertifikat_sks_non_akademik' => 'Sertifikat SKS Non Akademik',
                                                'surat_lolos_turnitin' => 'Surat Lolos Turn It In',
                                                'sertifikat_toefl' => 'Sertifikat TOEFL',
                                                'pas_foto' => 'Pas Foto',
                                                'buku_bimbingan' => 'Buku Bimbingan',
                                                'surat_perbaikan' => 'Surat Perbaikan Hasil Seminar Skripsi',
                                                'surat_ijin_sidang' => 'Surat Pernyataan Ijin Mengikuti Sidang Skripsi',
                                                'berkas_skripsi' => 'Berkas Skripsi Softcopy',
                                            ];
                                        @endphp

                                        @foreach ($dokumenFields as $field => $label)
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-semibold">{{ $label }} <span
                                                        class="text-danger">*</span></label>
                                                <div class="input-group link-input-group">
                                                    <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                                                    <input type="url"
                                                        class="form-control @error($field) is-invalid @enderror"
                                                        name="{{ $field }}" value="{{ old($field) }}" required>
                                                </div>
                                                <div class="link-hint mt-1">
                                                    <i class="bi bi-google"></i> Tempel link Google Drive yang bisa diakses
                                                    publik
                                                </div>
                                                @error($field)
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Pernyataan -->
                                <div class="form-section">
                                    <div class="alert alert-warning">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="persetujuan" required>
                                            <label class="form-check-label" for="persetujuan">
                                                <strong>Pernyataan:</strong> Dengan ini saya menyatakan bahwa dokumen
                                                pendaftaran SIDANG SKRIPSI yang saya ajukan adalah ASLI dan SUDAH MENDAPAT
                                                PERSETUJUAN
                                                DOSEN PEMBIMBING SKRIPSI. Apabila di kemudian hari ditemukan dokumen yang
                                                saya
                                                ajukan palsu atau tanpa seizin dosen pembimbing, SAYA BERSEDIA MENERIMA
                                                KONSEKUENSI
                                                yang ditentukan Fakultas Psikologi Universitas Islam Bandung.
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tombol -->
                                <div class="d-flex justify-content-between gap-3 mt-4">
                                    <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-secondary px-4">
                                        <i class="bi bi-arrow-left"></i> Kembali
                                    </a>
                                    <button type="submit" class="btn btn-primary px-5" id="submitBtn">
                                        <i class="bi bi-send"></i> Submit Pendaftaran
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.select2-dosen').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Ketik nama dosen...',
                allowClear: true,
            });

            const form = document.getElementById('skripsiForm');
            const btn = document.getElementById('submitBtn');
            if (form && btn) {
                form.addEventListener('submit', function(e) {
                    const checkbox = document.getElementById('persetujuan');
                    if (checkbox && !checkbox.checked) {
                        e.preventDefault();
                        alert('Anda harus menyetujui pernyataan terlebih dahulu.');
                        checkbox.focus();
                        return false;
                    }
                    btn.disabled = true;
                    btn.innerHTML = '<span class="loading-spinner me-2"></span> Mengirim...';
                    return true;
                });
            }
        });
    </script>
@endpush
