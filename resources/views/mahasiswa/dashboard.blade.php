@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
    <style>
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 20px;
            color: white;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: default;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }

        .stat-icon {
            font-size: 48px;
            opacity: 0.2;
            position: absolute;
            right: 20px;
            bottom: 20px;
        }

        .period-badge {
            background: #e9ecef;
            color: #4a5568;
            border-radius: 30px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
            margin: 3px;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }

        .status-review {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #17a2b8;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
            border: 1px solid #28a745;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #dc3545;
        }

        .status-revision {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #a0aec0;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .table-custom thead th {
            background: #f8f9fc;
            border-bottom: 2px solid #e3e6f0;
            color: #5a5c69;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px;
        }

        .table-custom tbody td {
            padding: 12px;
            vertical-align: middle;
        }

        .feedback-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-top: 10px;
        }

        .feedback-section h6 {
            color: #4a5568;
            margin-bottom: 10px;
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border: none;
        }

        .accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .accordion-button:not(.collapsed)::after {
            filter: brightness(0) invert(1);
        }

        .accordion-button:hover {
            background: #f0f4ff;
        }

        .accordion-item {
            border: 1px solid #e0e0e0;
            border-radius: 12px !important;
            overflow: hidden;
        }
    </style>

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Perhatian:</strong> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-x-circle-fill me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="container-fluid px-4">
        <!-- Welcome Section -->
        <div class="card-custom card border-0 shadow-sm mb-4">
            <div class="card-header-custom">
                <h5 class="mb-0">
                    <i class="bi bi-mortarboard-fill me-2"></i>
                    Selamat Datang, {{ Auth::user()->name }}!
                </h5>
            </div>
            <div class="card-body">
                <p class="mb-0 text-muted">Berikut adalah ringkasan dan status pendaftaran Anda saat ini.</p>
            </div>
        </div>

        <!-- Statistik Durasi -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="stat-number">{{ $skripsiDuration ?? '-' }}</div>
                    <div class="stat-label">Lama Menempuh Skripsi</div>
                    <i class="bi bi-file-earmark-text stat-icon"></i>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="stat-number">{{ $metodologiDuration ?? '-' }}</div>
                    <div class="stat-label">Lama Menempuh Metodologi</div>
                    <i class="bi bi-book stat-icon"></i>
                </div>
            </div>
        </div>

        <!-- Jadwal Sidang -->
        <div class="row mb-4">
            @if ($jadwalSkripsi)
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header-custom">
                            <h5 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Jadwal Sidang Skripsi</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <strong>Hari & Tanggal</strong><br>
                                    {{ \Carbon\Carbon::parse($jadwalSkripsi->tanggal)->translatedFormat('l, d F Y') }}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Waktu</strong><br>
                                    {{ \Carbon\Carbon::parse($jadwalSkripsi->waktu_mulai)->format('H:i') }} -
                                    {{ \Carbon\Carbon::parse($jadwalSkripsi->waktu_selesai)->format('H:i') }} WIB
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Ruang</strong><br>
                                    {{ $jadwalSkripsi->ruang ?? 'Belum ditentukan' }}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Dosen Penguji</strong><br>
                                    @php
                                        $penguji = [];

                                        // Penguji ke-1 mengikuti data Dosen Pembimbing
                                        $penguji1 =
                                            data_get($jadwalSkripsi, 'pendaftaran.dosen_pembimbing') ??
                                            $jadwalSkripsi->dosen_penguji_1;

                                        if ($penguji1) {
                                            $penguji[] = [
                                                'nama' => $penguji1,
                                                'label' => 'Penguji ke-1',
                                                'class' => 'bg-primary',
                                            ];
                                        }

                                        // Penguji ke-2
                                        if ($jadwalSkripsi->dosen_penguji_2) {
                                            $penguji[] = [
                                                'nama' => $jadwalSkripsi->dosen_penguji_2,
                                                'label' => 'Penguji ke-2',
                                                'class' => 'bg-success',
                                            ];
                                        }

                                        // Penguji ke-3
                                        if ($jadwalSkripsi->dosen_penguji_3) {
                                            $penguji[] = [
                                                'nama' => $jadwalSkripsi->dosen_penguji_3,
                                                'label' => 'Penguji ke-3',
                                                'class' => 'bg-info text-dark',
                                            ];
                                        }
                                    @endphp

                                    @if (count($penguji) > 0)
                                        @foreach ($penguji as $p)
                                            <div class="penguji-item mb-2">
                                                <span class="badge {{ $p['class'] }}">
                                                    {{ $p['label'] }}
                                                </span>
                                                <span class="nama-penguji">
                                                    {{ $p['nama'] }}
                                                </span>
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif
                                    {{-- {{ implode(', ', $penguji) ?: 'Belum ditentukan' }} --}}
                                </div>
                                @if ($jadwalSkripsi->keterangan)
                                    <div class="col-12 mt-2">
                                        <strong>Keterangan</strong><br>
                                        {{ $jadwalSkripsi->keterangan }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($jadwalMetodologi)
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header-custom">
                            <h5 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Jadwal Uji Penelitian</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <strong>Hari & Tanggal</strong><br>
                                    {{ \Carbon\Carbon::parse($jadwalMetodologi->tanggal)->translatedFormat('l, d F Y') }}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Waktu</strong><br>
                                    {{ \Carbon\Carbon::parse($jadwalMetodologi->waktu_mulai)->format('H:i') }} -
                                    {{ \Carbon\Carbon::parse($jadwalMetodologi->waktu_selesai)->format('H:i') }} WIB
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Ruang</strong><br>
                                    {{ $jadwalMetodologi->ruang ?? 'Belum ditentukan' }}
                                </div>
                                <div class="col-md-6 mb-2">
                                    <strong>Dosen Penguji</strong><br>
                                    @php
                                        $penguji = [];
                                        if ($jadwalMetodologi->dosen_penguji_1) {
                                            $penguji[] = $jadwalMetodologi->dosen_penguji_1;
                                        }
                                        if ($jadwalMetodologi->dosen_penguji_2) {
                                            $penguji[] = $jadwalMetodologi->dosen_penguji_2;
                                        }
                                    @endphp
                                    {{ implode(', ', $penguji) ?: 'Belum ditentukan' }}
                                </div>
                                @if ($jadwalMetodologi->keterangan)
                                    <div class="col-12 mt-2">
                                        <strong>Keterangan</strong><br>
                                        {{ $jadwalMetodologi->keterangan }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Hasil Feedback dari Setiap Dosen Penguji -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header-custom">
                        <h5 class="mb-0"><i class="bi bi-chat-dots me-2"></i>Hasil Nilai Akhir Sidang & Feedback Sidang
                            Skripsi</h5>
                    </div>
                    <div class="card-body">
                        @if ($nilaiAkhirSkripsi)
                            <div class="alert alert-success mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Nilai Akhir:</strong>
                                        <h3 class="mb-0">{{ number_format($nilaiAkhirSkripsi->nilai_akhir, 2) }}</h3>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Huruf Mutu:</strong>
                                        <h3 class="mb-0">{{ $nilaiAkhirSkripsi->huruf_mutu }}</h3>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($feedbackPerDosenSkripsi && $feedbackPerDosenSkripsi->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Dosen Penguji</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $totalKontribusi = 0; @endphp
                                        @foreach ($feedbackPerDosenSkripsi as $index => $feedback)
                                            <tr>
                                                <td class="text-center">{{ $loop->iteration }}</td>
                                                <td>{{ $feedback->nama_dosen }}</td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-outline-info"
                                                            onclick="showDetailFeedback({{ $feedback->id }})">
                                                            <i class="bi bi-chat-dots"></i> Detail Feedback
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div class="mt-3 alert alert-info">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Keterangan Huruf Mutu:</strong>
                                            <ul class="mb-0 mt-1 small">
                                                <li>A ( > 79.50 )</li>
                                                <li>A- ( 75.50 – 79.50 )</li>
                                                <li>B+ ( 71.50 – 75.49 )</li>
                                                <li>B ( 67.50 – 71.49 )</li>
                                                <li>B- ( 63.50 – 67.49 )</li>
                                                <li>C+ ( 59.50 – 63.49 )</li>
                                                <li>C ( 55.50 – 59.49 )</li>
                                                <li>D ( 44.01 – 55.49 )</li>
                                                <li>E ( ≤ 44.00 )</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p class="mb-0">Belum ada feedback dari dosen penguji</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header-custom">
                        <h5 class="mb-0"><i class="bi bi-chat-dots me-2"></i>Hasil Feedback Uji Penelitian</h5>
                    </div>
                    <div class="card-body">
                        @if ($nilaiAkhirMetodologi)
                            <div class="alert alert-success mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Nilai Akhir:</strong>
                                        <h3 class="mb-0">{{ number_format($nilaiAkhirMetodologi->nilai_akhir, 2) }}</h3>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Huruf Mutu:</strong>
                                        <h3 class="mb-0">{{ $nilaiAkhirMetodologi->huruf_mutu }}</h3>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($feedbackPerDosenMetodologi && $feedbackPerDosenMetodologi->count() > 0)
                            <div class="accordion" id="accordionFeedbackMetodologi">
                                @foreach ($feedbackPerDosenMetodologi as $index => $feedback)
                                    <div class="accordion-item mb-2 border rounded">
                                        <h2 class="accordion-header" id="headingMet{{ $index }}">
                                            <button class="accordion-button {{ $index != 0 ? 'collapsed' : '' }}"
                                                type="button" data-bs-toggle="collapse"
                                                data-bs-target="#collapseMet{{ $index }}"
                                                aria-expanded="{{ $index == 0 ? 'true' : 'false' }}"
                                                aria-controls="collapseMet{{ $index }}">
                                                <div class="d-flex justify-content-between w-100 me-3">
                                                    <span>
                                                        <i class="bi bi-person-circle me-2"></i>
                                                        <strong>{{ $feedback->nama_dosen }}</strong>
                                                    </span>
                                                    <span
                                                        class="badge bg-{{ $feedback->rekomendasi == 'layak'
                                                            ? 'success'
                                                            : ($feedback->rekomendasi == 'perbaikan_minor'
                                                                ? 'warning'
                                                                : ($feedback->rekomendasi == 'perbaikan_mayor'
                                                                    ? 'danger'
                                                                    : 'dark')) }}">
                                                        {{ $feedback->rekomendasi == 'layak'
                                                            ? 'Layak'
                                                            : ($feedback->rekomendasi == 'perbaikan_minor'
                                                                ? 'Perbaikan Minor'
                                                                : ($feedback->rekomendasi == 'perbaikan_mayor'
                                                                    ? 'Perbaikan Mayor'
                                                                    : 'Tidak Layak')) }}
                                                    </span>
                                                </div>
                                            </button>
                                        </h2>
                                        <div id="collapseMet{{ $index }}"
                                            class="accordion-collapse collapse {{ $index == 0 ? 'show' : '' }}"
                                            data-bs-parent="#accordionFeedbackMetodologi">
                                            <div class="accordion-body">
                                                @if ($feedback->catatan_perbaikan)
                                                    <div class="mb-3">
                                                        <strong><i class="bi bi-chat-text me-1"></i> Catatan Perbaikan
                                                            Umum:</strong>
                                                        <p class="mt-1 mb-0">{{ $feedback->catatan_perbaikan }}</p>
                                                    </div>
                                                @endif

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="small text-muted mb-2">
                                                            <i class="bi bi-calendar me-1"></i>
                                                            {{ \Carbon\Carbon::parse($feedback->created_at)->format('d/m/Y H:i') }}
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6 text-md-end">
                                                        @if ($feedback->file_catatan)
                                                            <a href="{{ Storage::url($feedback->file_catatan) }}"
                                                                target="_blank" class="btn btn-sm btn-outline-primary">
                                                                <i class="bi bi-download"></i> Download File
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p class="mb-0">Belum ada feedback dari dosen penguji</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- ========== REKAPITULASI NILAI AKHIR SIDANG SKRIPSI (DISISIPKAN) ========== -->
        {{-- <div class="row mb-4">
            <div class="col-md-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header-custom">
                        <h5 class="mb-0"><i class="bi bi-trophy-fill me-2"></i>Rekapitulasi Nilai Akhir Sidang Skripsi
                        </h5>
                    </div>
                    <div class="card-body">
                        @if ($nilaiAkhirSkripsi)
                            <div class="alert alert-success mb-4">
                                <div class="row text-center">
                                    <div class="col-md-6">
                                        <strong>Nilai Akhir</strong>
                                        <h2 class="mb-0">{{ number_format($nilaiAkhirSkripsi->nilai_akhir, 2) }}</h2>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Huruf Mutu</strong>
                                        <h2 class="mb-0">{{ $nilaiAkhirSkripsi->huruf_mutu }}</h2>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Dosen Penguji</th>
                                        <th>Bobot</th>
                                        <th>Nilai yang Diberikan</th>
                                        <th>Kontribusi</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $totalKontribusi = 0; @endphp
                                    @foreach ($feedbackPerDosenSkripsi as $index => $feedback)
                                        @php
                                            $bobot = $feedback->bobot ?? 30;
                                            $nilaiAkhirPenguji = $feedback->nilai_akhir ?? 0;
                                            $kontribusi = ($nilaiAkhirPenguji * $bobot) / 100;
                                            $totalKontribusi += $kontribusi;
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td>{{ $feedback->nama_dosen }}</td>
                                            <td class="text-center">{{ $bobot }}%</td>
                                            <td class="text-center">{{ number_format($nilaiAkhirPenguji, 2) }}</td>
                                            <td class="text-center">{{ number_format($kontribusi, 2) }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-info"
                                                        onclick="showDetailFeedback({{ $feedback->id }})">
                                                        <i class="bi bi-chat-dots"></i> Detail Feedback
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                                        onclick="showDetailPenilaian({{ $feedback->id }})">
                                                        <i class="bi bi-clipboard-check"></i> Detail Nilai
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-secondary">
                                    <tr>
                                        <td colspan="4" class="text-end"><strong>TOTAL NILAI AKHIR</strong></td>
                                        <td colspan="2" class="text-center">
                                            <strong>{{ number_format($totalKontribusi, 2) }}</strong>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        @if ($nilaiAkhirSkripsi)
                            <div class="mt-3 alert alert-info">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Keterangan Huruf Mutu:</strong>
                                        <ul class="mb-0 mt-1 small">
                                            <li>A ( > 79.50 )</li>
                                            <li>A- ( 75.50 – 79.50 )</li>
                                            <li>B+ ( 71.50 – 75.49 )</li>
                                            <li>B ( 67.50 – 71.49 )</li>
                                            <li>B- ( 63.50 – 67.49 )</li>
                                            <li>C+ ( 59.50 – 63.49 )</li>
                                            <li>C ( 55.50 – 59.49 )</li>
                                            <li>D ( 44.01 – 55.49 )</li>
                                            <li>E ( ≤ 44.00 )</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6 text-md-end">
                                        <button class="btn btn-primary" onclick="window.print()">
                                            <i class="bi bi-printer"></i> Cetak Hasil
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div> --}}

        <!-- Riwayat Pendaftaran -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card-custom card border-0 shadow-sm h-100">
                    <div class="card-header-custom">
                        <h5 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Riwayat Skripsi</h5>
                    </div>
                    <div class="card-body">
                        @if (isset($skripsiPeriods) && $skripsiPeriods->count())
                            <div class="d-flex flex-wrap">
                                @foreach ($skripsiPeriods as $period)
                                    <span class="period-badge">{{ $period }}</span>
                                @endforeach
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p class="mb-0">Belum ada pendaftaran skripsi</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-custom card border-0 shadow-sm h-100">
                    <div class="card-header-custom">
                        <h5 class="mb-0"><i class="bi bi-book me-2"></i>Riwayat Metodologi</h5>
                    </div>
                    <div class="card-body">
                        @if (isset($metodologiPeriods) && $metodologiPeriods->count())
                            <div class="d-flex flex-wrap">
                                @foreach ($metodologiPeriods as $period)
                                    <span class="period-badge">{{ $period }}</span>
                                @endforeach
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p class="mb-0">Belum ada Pendaftaran Uji Penelitian</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if (isset($revisiSkripsi) && count($revisiSkripsi) > 0)
            <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                <div class="d-flex align-items-start">
                    <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning"></i>
                    <div class="flex-grow-1">
                        <h5 class="alert-heading mb-2">
                            <i class="bi bi-bell-fill me-1"></i>
                            Perhatian! Dokumen Perlu Revisi
                        </h5>
                        <p class="mb-2">Reviewer meminta Anda untuk memperbarui dokumen berikut:</p>
                        <ul class="mb-2">
                            @foreach ($revisiSkripsi as $revisi)
                                <li><strong>{{ $revisi['dokumen'] }}</strong>: {{ $revisi['komentar'] }}</li>
                            @endforeach
                        </ul>
                        @if ($pendaftaranRevisiSkripsi)
                            @if ($isGdriveSkripsi)
                                <a href="{{ route('mahasiswa.skripsi-gdrive.edit', $pendaftaranRevisiSkripsi->id) }}"
                                    class="btn btn-warning btn-sm mt-2">
                                    <i class="bi bi-google"></i> Perbarui Link Google Drive
                                </a>
                            @else
                                <a href="{{ route('mahasiswa.edit-skripsi', $pendaftaranRevisiSkripsi->id) }}"
                                    class="btn btn-warning btn-sm mt-2">
                                    <i class="bi bi-upload"></i> Upload Ulang Dokumen
                                </a>
                            @endif
                        @endif
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        @if (isset($revisiMetodologi) && count($revisiMetodologi) > 0)
            <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                <div class="d-flex align-items-start">
                    <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning"></i>
                    <div class="flex-grow-1">
                        <h5 class="alert-heading mb-2">⚠️ Perhatian! Dokumen Uji Penelitian Perlu Revisi</h5>
                        <p class="mb-2">Reviewer meminta Anda untuk mengupload ulang dokumen berikut:</p>
                        <ul class="mb-2">
                            @foreach ($revisiMetodologi as $revisi)
                                <li><strong>{{ $revisi['dokumen'] }}</strong>: {{ $revisi['komentar'] }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('mahasiswa.daftar-metodologi') }}" class="btn btn-warning btn-sm mt-2">
                            <i class="bi bi-upload"></i> Upload Ulang Dokumen
                        </a>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        <!-- Tabel Pendaftaran Skripsi -->
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card-custom card border-0 shadow-sm h-100">
                    <div class="card-header-custom d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Pendaftaran Skripsi</h5>
                        <a href="{{ route('mahasiswa.daftar-skripsi') }}" class="btn btn-light btn-sm">
                            <i class="bi bi-plus-circle"></i> Daftar Baru
                        </a>
                    </div>
                    <div class="card-body p-0">
                        @if ($pendaftaranSkripsi->isEmpty())
                            <div class="empty-state p-4">
                                <i class="bi bi-inbox"></i>
                                <p class="mb-0">Belum ada pendaftaran skripsi</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Judul</th>
                                            <th>Status</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pendaftaranSkripsi as $item)
                                            <tr>
                                                <td class="align-middle">{{ $item->created_at->format('d/m/Y') }}</td>
                                                <td class="align-middle">{{ Str::limit($item->judul_skripsi, 50) }}</td>
                                                <td class="align-middle">
                                                    @php
                                                        $statusMap = [
                                                            'pending' => 'Menunggu Review',
                                                            'review' => 'Direview',
                                                            'approved' => 'Disetujui',
                                                            'rejected' => 'Ditolak',
                                                            'revision' => 'Revisi',
                                                            'belum_daftar' => 'Belum Daftar',
                                                        ];
                                                        $statusClass = [
                                                            'pending' => 'status-pending',
                                                            'review' => 'status-review',
                                                            'approved' => 'status-approved',
                                                            'rejected' => 'status-rejected',
                                                            'revision' => 'status-revision',
                                                            'belum_daftar' => 'status-pending',
                                                        ];
                                                        $statusText =
                                                            $statusMap[$item->status] ?? ucfirst($item->status);
                                                        $class = $statusClass[$item->status] ?? 'status-pending';
                                                    @endphp
                                                    <span class="status-badge {{ $class }}">
                                                        {{ $statusText }}
                                                    </span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <a href="{{ route('mahasiswa.show-skripsi', $item->id) }}"
                                                        class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tabel Pendaftaran Uji Penelitian -->
            <div class="col-md-6 mb-4">
                <div class="card-custom card border-0 shadow-sm h-100">
                    <div class="card-header-custom d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-book me-2"></i>Pendaftaran Uji Penelitian</h5>
                        <a href="{{ route('mahasiswa.daftar-metodologi') }}" class="btn btn-light btn-sm">
                            <i class="bi bi-plus-circle"></i> Daftar Baru
                        </a>
                    </div>
                    <div class="card-body p-0">
                        @if ($pendaftaranMetodologi->isEmpty())
                            <div class="empty-state p-4">
                                <i class="bi bi-inbox"></i>
                                <p class="mb-0">Belum ada Pendaftaran Uji Penelitian</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Judul</th>
                                            <th>Status</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pendaftaranMetodologi as $item)
                                            <tr>
                                                <td class="align-middle">{{ $item->created_at->format('d/m/Y') }}</td>
                                                <td class="align-middle">{{ Str::limit($item->judul_penelitian, 50) }}
                                                </td>
                                                <td class="align-middle">
                                                    @php
                                                        $statusMap = [
                                                            'pending' => 'Menunggu Review',
                                                            'review' => 'Direview',
                                                            'approved' => 'Disetujui',
                                                            'rejected' => 'Ditolak',
                                                            'revision' => 'Revisi',
                                                            'belum_daftar' => 'Belum Daftar',
                                                        ];
                                                        $statusClass = [
                                                            'pending' => 'status-pending',
                                                            'review' => 'status-review',
                                                            'approved' => 'status-approved',
                                                            'rejected' => 'status-rejected',
                                                            'revision' => 'status-revision',
                                                            'belum_daftar' => 'status-pending',
                                                        ];
                                                        $statusText =
                                                            $statusMap[$item->status] ?? ucfirst($item->status);
                                                        $class = $statusClass[$item->status] ?? 'status-pending';
                                                    @endphp
                                                    <span class="status-badge {{ $class }}">
                                                        {{ $statusText }}
                                                    </span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <a href="{{ route('mahasiswa.show-metodologi', $item->id) }}"
                                                        class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== MODAL ========== -->
    <!-- Modal Detail Feedback -->
    <div class="modal fade" id="modalDetailFeedback" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-chat-dots me-2"></i>Detail Feedback Dosen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalFeedbackBody">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Penilaian -->
    <div class="modal fade" id="modalDetailPenilaian" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-clipboard-check me-2"></i>Detail Penilaian Sidang Skripsi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalPenilaianBody">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

<!-- ========== JAVASCRIPT UNTUK MODAL ========== -->
<script>
    // Show Detail Feedback
    function showDetailFeedback(feedbackId) {
        const modal = new bootstrap.Modal(document.getElementById('modalDetailFeedback'));
        const modalBody = document.getElementById('modalFeedbackBody');

        modal.show();
        modalBody.innerHTML =
            '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';

        fetch(`/mahasiswa/feedback/${feedbackId}/detail`)
            .then(response => response.json())
            .then(data => {
                let html = `
                    <div class="feedback-detail">
                        <div class="alert alert-info">
                            <strong>Dosen:</strong> ${data.nama_dosen}<br>
                            <strong>Tanggal Feedback:</strong> ${data.created_at}<br>
                            <strong>Rekomendasi:</strong> 
                            <span class="badge bg-${data.rekomendasi_class}">${data.rekomendasi_text}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Komponen</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td>1</td><td><strong>BAGIAN DEPAN</strong></td><td>${data.catatan_bagian_depan || '-'}</td></tr>
                                    <tr><td>2</td><td><strong>BAB I (Pendahuluan)</strong></td><td>${data.catatan_bab1 || '-'}</td></tr>
                                    <tr><td>3</td><td><strong>BAB II (Landasan Teoritis)</strong></td><td>${data.catatan_bab2 || '-'}</td></tr>
                                    <tr><td>4</td><td><strong>BAB III (Metode Penelitian)</strong></td><td>${data.catatan_bab3 || '-'}</td></tr>
                                    <tr><td>5</td><td><strong>BAB IV (Hasil dan Pembahasan)</strong></td><td>${data.catatan_bab4 || '-'}</td></tr>
                                    <tr><td>6</td><td><strong>BAB V (Kesimpulan dan Saran)</strong></td><td>${data.catatan_bab5 || '-'}</td></tr>
                                    <tr><td>7</td><td><strong>DAFTAR PUSTAKA</strong></td><td>${data.catatan_daftar_pustaka || '-'}</td></tr>
                                    <tr><td>8</td><td><strong>PRESENTASI</strong></td><td>${data.catatan_presentasi || '-'}</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            <strong>Catatan Perbaikan Umum:</strong>
                            <p class="mt-1">${data.catatan_perbaikan || '-'}</p>
                        </div>
                        ${data.file_catatan ? `<div class="mt-2"><a href="${data.file_catatan_url}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i> Download File Catatan</a></div>` : ''}
                    </div>
                `;
                modalBody.innerHTML = html;
            })
            .catch(error => {
                modalBody.innerHTML = '<div class="alert alert-danger">Gagal memuat data feedback.</div>';
            });
    }

    // Show Detail Penilaian
    function showDetailPenilaian(feedbackId) {
        const modal = new bootstrap.Modal(document.getElementById('modalDetailPenilaian'));
        const modalBody = document.getElementById('modalPenilaianBody');

        modal.show();
        modalBody.innerHTML =
            '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>';

        fetch(`/mahasiswa/penilaian/${feedbackId}/detail`)
            .then(response => response.json())
            .then(data => {
                let html = `
                    <div class="penilaian-detail">
                        <div class="alert alert-success">
                            <strong>Dosen:</strong> ${data.nama_dosen_penguji}<br>
                            <strong>Bobot:</strong> ${data.bobot}%<br>
                            <strong>Nilai Akhir:</strong> ${data.nilai_akhir}<br>
                            <strong>Jumlah:</strong> ${data.jumlah}
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Aspek Penilaian</th>
                                        <th>Bobot</th>
                                        <th>Nilai</th>
                                        <th>Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td>1</td><td>Fenomena</td><td class="text-center">2</td><td class="text-center">${data.nilai_fenomena || 0}</td><td class="text-center">${(data.nilai_fenomena || 0) * 2}</td></tr>
                                    <tr><td>2</td><td>Variabel</td><td class="text-center">2</td><td class="text-center">${data.nilai_variabel || 0}</td><td class="text-center">${(data.nilai_variabel || 0) * 2}</td></tr>
                                    <tr><td>3</td><td>Teori dan metode</td><td class="text-center">2</td><td class="text-center">${data.nilai_teori_metode || 0}</td><td class="text-center">${(data.nilai_teori_metode || 0) * 2}</td></tr>
                                    <tr><td>4</td><td>Alat ukur</td><td class="text-center">1</td><td class="text-center">${data.nilai_alat_ukur || 0}</td><td class="text-center">${data.nilai_alat_ukur || 0}</td></tr>
                                    <tr><td>5</td><td>Analisis</td><td class="text-center">1</td><td class="text-center">${data.nilai_analisis || 0}</td><td class="text-center">${data.nilai_analisis || 0}</td></tr>
                                    <tr><td>6</td><td>Simpulan saran</td><td class="text-center">1</td><td class="text-center">${data.nilai_simpulan_saran || 0}</td><td class="text-center">${data.nilai_simpulan_saran || 0}</td></tr>
                                    <tr><td>7</td><td>Presentasi</td><td class="text-center">1</td><td class="text-center">${data.nilai_presentasi || 0}</td><td class="text-center">${data.nilai_presentasi || 0}</td></tr>
                                </tbody>
                                <tfoot class="table-secondary">
                                    <tr><td colspan="4" class="text-end"><strong>TOTAL</strong></td><td class="text-center"><strong>${data.jumlah || 0}</strong></td></tr>
                                    <tr><td colspan="4" class="text-end"><strong>RATA-RATA</strong></td><td class="text-center"><strong>${data.nilai_akhir || 0}</strong></td></tr>
                                </tfoot>
                            </table>
                        </div>
                        ${data.catatan ? `<div class="mt-3"><strong>Catatan:</strong><p>${data.catatan}</p></div>` : ''}
                    </div>
                `;
                modalBody.innerHTML = html;
            })
            .catch(error => {
                modalBody.innerHTML = '<div class="alert alert-danger">Dosen penguji belum memberikan nilai</div>';
            });
    }
</script>
