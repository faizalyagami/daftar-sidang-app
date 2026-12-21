@extends('layouts.app')
@section('title', 'Jadwal Sidang & Ujian')

@section('content')
    <div class="container-fluid">
        {{-- FILTER --}}
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-body">
                <form action="{{ route('admin.jadwal.index') }}" method="GET" class="row g-3 align-items-end">

                    {{-- Filter Status Jadwal --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Status Jadwal</label>
                        <select name="status_jadwal" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="belum" {{ request('status_jadwal') == 'belum' ? 'selected' : '' }}>Belum
                                Dijadwalkan</option>
                            <option value="terjadwal" {{ request('status_jadwal') == 'terjadwal' ? 'selected' : '' }}>Sudah
                                Terjadwal</option>
                        </select>
                    </div>

                    {{-- Filter Periode Akademik --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Periode Akademik</label>
                        <select name="academic_period_id" class="form-select">
                            <option value="">Semua Periode</option>
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}"
                                    {{ request('academic_period_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Gelombang --}}
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Gelombang (Term)</label>
                        <select name="gelombang_id" class="form-select">
                            <option value="">Semua Gelombang</option>
                            @foreach ($gelombangs as $g)
                                <option value="{{ $g->id }}"
                                    {{ request('gelombang_id') == $g->id ? 'selected' : '' }}>
                                    {{ $g->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-filter"></i> Terapkan Filter
                        </button>
                        @if (request()->hasAny(['status_jadwal', 'academic_period_id', 'gelombang_id']))
                            <a href="{{ route('admin.jadwal.index') }}" class="btn btn-secondary w-100">
                                <i class="bi bi-arrow-clockwise"></i> Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#skripsi">Sidang Skripsi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#metodologi">Uji Penelitian</a>
                    </li>
                </ul>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted">
                        <i class="bi bi-arrows me-1"></i>
                        Geser tabel ke kanan atau kiri untuk melihat seluruh kolom.
                    </small>
                </div>

                <div class="tab-content">
                    <!-- ============================================== -->
                    <!-- TAB SKRIPSI -->
                    <!-- ============================================== -->
                    <div class="tab-pane active" id="skripsi">
                        <div class="card">

                            <div class="card-header-custom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Daftar Mahasiswa yang Layak Sidang</h5>
                                <div class="d-flex gap-2">
                                    <div class="dropdown">
                                        <button class="btn btn-primary btn-sm dropdown-toggle" type="button"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-download"></i> Export
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.jadwal.export-nilai-skripsi') }}"
                                                    class="dropdown-item" title="Export daftar nilai sidang skripsi">
                                                    <i class="bi bi-award me-2"></i>
                                                    Export Nilai Sidang
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.jadwal.export-skripsi') }}" class="dropdown-item">
                                                    <i class="bi bi-file-earmark-excel me-2"></i>
                                                    Export Jadwal Terisi
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.jadwal.export-template-skripsi') }}"
                                                    class="dropdown-item">
                                                    <i class="bi bi-file-earmark-arrow-down me-2"></i>
                                                    Download Template Excel
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-warning btn-sm dropdown-toggle" type="button"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-upload"></i> Import
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button type="button" class="dropdown-item" data-bs-toggle="modal"
                                                    data-bs-target="#importJadwalModal">
                                                    <i class="bi bi-calendar-plus me-2"></i>
                                                    Import Jadwal
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                {{-- Notifikasi hasil import --}}
                                @if (session('import_errors'))
                                    <div class="alert alert-warning">
                                        <strong><i class="bi bi-exclamation-triangle me-1"></i> Catatan Import:</strong>
                                        <ul class="mb-0 mt-2">
                                            @foreach (session('import_errors') as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <div class="table-responsive">
                                    <table class="table table-hover align-middle tabel-jadwal">
                                        <thead>
                                            <tr>
                                                <th>Hari</th>
                                                <th>Tanggal</th>
                                                <th>Waktu</th>
                                                <th>Periode Akademik</th>
                                                <th>Gelombang</th>
                                                <th>NPM</th>
                                                <th>Nama</th>
                                                <th>Judul Skripsi</th>
                                                <th>Dosen Pembimbing</th>
                                                <th>Dosen Narasumber</th>
                                                <th>Dosen Penguji</th>
                                                <th>Status Jadwal</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($skripsi as $item)
                                                @php
                                                    $jadwal = $item->jadwal;
                                                    $hari = $jadwal
                                                        ? \Carbon\Carbon::parse($jadwal->tanggal)
                                                            ->locale('id')
                                                            ->translatedFormat('l')
                                                        : '-';
                                                    $tanggal = $jadwal ? $jadwal->tanggal->format('d/m/Y') : '-';
                                                    $waktu = $jadwal
                                                        ? $jadwal->waktu_mulai->format('H:i') .
                                                            ' - ' .
                                                            $jadwal->waktu_selesai->format('H:i')
                                                        : '-';

                                                    $penguji = [];
                                                    $penguji[] = [
                                                        'nama' => $item->dosen_pembimbing,
                                                        'label' => 'Penguji ke-1',
                                                        'class' => 'bg-primary',
                                                    ];

                                                    if ($jadwal && $jadwal->dosen_penguji_2) {
                                                        $penguji[] = [
                                                            'nama' => $jadwal->dosen_penguji_2,
                                                            'label' => 'Penguji ke-2',
                                                            'class' => 'bg-success',
                                                        ];
                                                    }
                                                    if ($jadwal && $jadwal->dosen_penguji_3) {
                                                        $penguji[] = [
                                                            'nama' => $jadwal->dosen_penguji_3,
                                                            'label' => 'Penguji ke-3',
                                                            'class' => 'bg-info text-dark',
                                                        ];
                                                    }
                                                @endphp
                                                <tr>
                                                    <td>{{ $hari }}</td>
                                                    <td>{{ $tanggal }}</td>
                                                    <td>{{ $waktu }}</td>
                                                    <td>{{ $item->academicPeriod->name ?? '-' }}</td>
                                                    <td>
                                                        @if ($item->gelombang)
                                                            <span class="badge bg-info text-dark">
                                                                {{ $item->gelombang->name }}
                                                            </span>
                                                        @else
                                                            -
                                                        @endif
                                                    </td>

                                                    <td>{{ $item->mahasiswa->npm }}</td>
                                                    <td class="kolom-nama">{{ $item->mahasiswa->user->name }}</td>
                                                    <td>
                                                        <span title="{{ $item->judul_skripsi }}">
                                                            {{ Str::limit($item->judul_skripsi, 50) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $item->dosen_pembimbing }}</td>
                                                    <td>{{ $item->narasumber }}</td>
                                                    <td class="kolom-penguji">
                                                        @forelse ($penguji as $p)
                                                            <div class="penguji-item">
                                                                <span class="badge {{ $p['class'] }}">
                                                                    {{ $p['label'] }}
                                                                </span>
                                                                <span class="nama-penguji">
                                                                    {{ $p['nama'] }}
                                                                </span>
                                                            </div>
                                                        @empty
                                                            -
                                                        @endforelse
                                                    </td>
                                                    <td class="align-middle">
                                                        @if ($jadwal)
                                                            @if ($jadwal->is_locked)
                                                                <span class="badge bg-danger"><i
                                                                        class="bi bi-lock-fill"></i> Terkunci <br>
                                                                    (Sudah dinilai)
                                                                </span>
                                                            @else
                                                                <span class="badge bg-success">Terjadwal</span>
                                                            @endif
                                                        @else
                                                            <span class="badge bg-warning text-dark">Belum</span>
                                                        @endif
                                                    </td>
                                                    <td class="align-middle">
                                                        <div class="aksi-jadwal">
                                                            @if ($jadwal)
                                                                @if ($jadwal->is_locked)
                                                                    <button type="button" class="btn btn-sm btn-warning"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#unlockModal{{ $jadwal->id }}"
                                                                        title="Buka kunci penilaian">
                                                                        <i class="bi bi-unlock"></i> Buka Kunci
                                                                    </button>
                                                                @else
                                                                    <a href="{{ route('admin.jadwal.skripsi.edit', $jadwal->id) }}"
                                                                        class="btn btn-sm btn-info">
                                                                        Edit
                                                                    </a>
                                                                @endif

                                                                <form
                                                                    action="{{ route('admin.jadwal.skripsi.destroy', $jadwal->id) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    @method('DELETE')

                                                                    <button type="submit" class="btn btn-sm btn-danger"
                                                                        onclick="return confirm('Hapus jadwal?')">
                                                                        Hapus
                                                                    </button>
                                                                </form>
                                                            @else
                                                                <a href="{{ route('admin.jadwal.skripsi.create', $item->id) }}"
                                                                    class="btn btn-sm btn-primary">
                                                                    Buat Jadwal
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="13" class="text-center">Belum ada mahasiswa yang layak
                                                        sidang</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- TAB METODOLOGI -->
                    <!-- ============================================== -->
                    <div class="tab-pane" id="metodologi">
                        <div class="card">
                            <div class="card-header-custom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Daftar Mahasiswa yang Layak Uji Penelitian</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive tabel-responsive-wrapper">
                                    <table class="table table-hover align-middle tabel-jadwal tabel-metodologi">
                                        <thead>
                                            <tr>
                                                <th>Hari</th>
                                                <th>Tanggal</th>
                                                <th>Waktu</th>
                                                <th>Periode Akademik</th>
                                                <th>Gelombang</th>
                                                <th>NPM</th>
                                                <th>Nama</th>
                                                <th>Judul Penelitian</th>
                                                <th>Dosen Pembimbing</th>
                                                <th>Dosen Penguji</th>
                                                <th>Status Jadwal</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($metodologi as $item)
                                                @php
                                                    $jadwal = $item->jadwal;
                                                    $hari = $jadwal
                                                        ? \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('l')
                                                        : '-';
                                                    $tanggal = $jadwal ? $jadwal->tanggal->format('d/m/Y') : '-';
                                                    $waktu = $jadwal
                                                        ? $jadwal->waktu_mulai->format('H:i') .
                                                            ' - ' .
                                                            $jadwal->waktu_selesai->format('H:i')
                                                        : '-';
                                                    $penguji = [];
                                                    if ($jadwal) {
                                                        if ($jadwal->dosen_penguji_1) {
                                                            $penguji[] = $jadwal->dosen_penguji_1;
                                                        }
                                                        if ($jadwal->dosen_penguji_2) {
                                                            $penguji[] = $jadwal->dosen_penguji_2;
                                                        }
                                                    }
                                                @endphp
                                                <tr>
                                                    <td>{{ $hari }}</td>
                                                    <td>{{ $tanggal }}</td>
                                                    <td>{{ $waktu }}</td>
                                                    <td>{{ $item->academicPeriod->name ?? '-' }}</td>
                                                    <td>
                                                        @if ($item->gelombang)
                                                            <span
                                                                class="badge bg-info text-dark">{{ $item->gelombang->name }}</span>
                                                        @else
                                                            -
                                                        @endif
                                                    </td>

                                                    <td>{{ $item->mahasiswa->npm }}</td>
                                                    <td>{{ $item->mahasiswa->user->name }}</td>
                                                    <td>{{ Str::limit($item->judul_penelitian, 50) }}</td>
                                                    <td>{{ $item->dosen_pembimbing }}</td>
                                                    <td>{{ implode(', ', $penguji) ?: '-' }}</td>
                                                    <td>
                                                        @if ($jadwal)
                                                            <span class="badge bg-success">Terjadwal</span>
                                                        @else
                                                            <span class="badge bg-warning text-dark">Belum</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($jadwal)
                                                            <a href="{{ route('admin.jadwal.metodologi.edit', $jadwal->id) }}"
                                                                class="btn btn-sm btn-info text-white">Edit</a>
                                                            <form
                                                                action="{{ route('admin.jadwal.metodologi.destroy', $jadwal->id) }}"
                                                                method="POST" class="d-inline">
                                                                @csrf @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-danger"
                                                                    onclick="return confirm('Hapus jadwal?')">Hapus</button>
                                                            </form>
                                                        @else
                                                            <a href="{{ route('admin.jadwal.metodologi.create', $item->id) }}"
                                                                class="btn btn-sm btn-primary">Buat Jadwal</a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="12" class="text-center">Belum ada mahasiswa yang layak
                                                        Uji Penelitian</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Import Jadwal --}}
    <div class="modal fade" id="importJadwalModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form action="{{ route('admin.jadwal.import-skripsi') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-upload me-1"></i> Import Jadwal Sidang Skripsi
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info small mb-3">
                            <strong>Petunjuk:</strong>
                            <ul class="mb-0 mt-1">
                                <li>Download template terlebih dahulu, lalu isi kolom jadwal.</li>
                                <li><b>Tanggal Sidang</b> → format <code>dd/mm/yyyy</code> (contoh:
                                    <code>25/12/2026</code>).
                                </li>
                                <li><b>Waktu Mulai/Selesai</b> → format <code>HH:MM</code> (contoh: <code>08:30</code>).
                                </li>
                                <li><b>Dosen Penguji 2 & 3</b> → tulis <b>nama lengkap dosen</b> sesuai database.</li>
                                <li>Baris dengan NPM kosong akan diabaikan otomatis.</li>
                                <li>Baris yang jadwalnya sudah ada / nama dosen tidak dikenali akan dilewati (dicatat
                                    sebagai catatan).</li>
                            </ul>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">File Excel</label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            @error('file')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload"></i> Upload &amp; Import
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <style>
        /* =========================================
                                           RESPONSIVE TABLE JADWAL
                                        ========================================= */

        .tabel-responsive-wrapper {
            width: 100%;
            overflow-x: auto;
            overflow-y: visible;
            -webkit-overflow-scrolling: touch;
            border-radius: 8px;
        }

        /* Tabel utama */
        .tabel-jadwal {
            width: 100%;
            min-width: 1500px;
            table-layout: auto;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 12px;
            vertical-align: middle;
            margin-bottom: 0;
        }

        .tabel-jadwal .kolom-nama {
            min-width: 180px;
            white-space: normal;
            word-break: normal;
            overflow-wrap: normal;
        }

        /* Header */
        .tabel-jadwal thead th {
            font-size: 12px;
            font-weight: 700;
            padding: 12px 10px;
            white-space: nowrap;
            vertical-align: middle;
            text-align: center;
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }

        /* Isi tabel */
        .tabel-jadwal tbody td {
            font-size: 12px;
            padding: 10px;
            white-space: normal;
            overflow-wrap: anywhere;
            vertical-align: middle;
            line-height: 1.5;
        }

        /* Kolom yang perlu tetap satu baris */
        .tabel-jadwal td:nth-child(1),
        .tabel-jadwal td:nth-child(2),
        .tabel-jadwal td:nth-child(3),
        .tabel-jadwal td:nth-child(6) {
            white-space: nowrap;
        }

        /* Kolom judul */
        .tabel-jadwal td:nth-child(8) {
            min-width: 200px;
            max-width: 280px;
        }

        /* Kolom dosen penguji */
        .tabel-jadwal .kolom-penguji {
            min-width: 230px;
        }

        /* Daftar penguji */
        .tabel-jadwal .penguji-item {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 4px;
            margin-bottom: 5px;
        }

        .tabel-jadwal .penguji-item .badge {
            font-size: 10px;
            padding: 4px 6px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .tabel-jadwal .nama-penguji {
            font-size: 11px;
            overflow-wrap: anywhere;
        }

        /* Badge */
        .tabel-jadwal .badge {
            font-size: 10px;
            padding: 5px 7px;
        }

        /* Kolom aksi */
        .tabel-jadwal td:last-child {
            min-width: 120px;
            white-space: nowrap;
            vertical-align: middle;
        }

        .tabel-jadwal .aksi-jadwal {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 6px;
            min-width: 110px;
        }

        .tabel-jadwal .aksi-jadwal .btn {
            width: 100%;
            font-size: 11px;
            padding: 6px 8px;
            margin: 0;
        }

        .tabel-jadwal .aksi-jadwal form {
            width: 100%;
            margin: 0;
        }

        /* Baris hover */
        .tabel-jadwal tbody tr:hover {
            background-color: #f8faff;
        }

        /* =========================================
                                           RESPONSIVE TABLET
                                        ========================================= */

        @media (max-width: 991.98px) {
            .tabel-jadwal {
                min-width: 1400px;
                font-size: 11px;
            }

            .tabel-jadwal thead th,
            .tabel-jadwal tbody td {
                font-size: 11px;
                padding: 8px;
            }
        }

        /* =========================================
                                           RESPONSIVE MOBILE
                                        ========================================= */

        @media (max-width: 767.98px) {
            .tabel-responsive-wrapper {
                margin-left: -5px;
                margin-right: -5px;
                width: calc(100% + 10px);
            }

            .tabel-jadwal {
                min-width: 1350px;
                font-size: 11px;
            }


            .tabel-jadwal thead th,
            .tabel-jadwal tbody td {
                font-size: 11px;
                padding: 7px;
            }

            .tabel-jadwal .penguji-item {
                gap: 3px;
            }

            .tabel-jadwal .nama-penguji {
                font-size: 10px;
            }

            .tabel-jadwal .aksi-jadwal {
                min-width: 100px;
            }

            .tabel-jadwal .aksi-jadwal .btn {
                font-size: 10px;
                padding: 5px;
            }
        }

        /* =========================================
                                           TAB NAVIGATION RESPONSIVE
                                        ========================================= */

        .nav-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
        }

        .nav-tabs .nav-link {
            white-space: nowrap;
        }
    </style>

    @foreach ($skripsi as $item)
        @if ($item->jadwal && $item->jadwal->is_locked)
            <div class="modal fade" id="unlockModal{{ $item->jadwal->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header bg-warning">
                            <h5 class="modal-title">
                                <i class="bi bi-unlock me-2"></i>Konfirmasi Buka Kunci Penilaian
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">
                                Anda akan <strong>membuka kunci</strong> penilaian untuk:
                            </p>
                            <div class="alert alert-light border mb-3">
                                <strong>{{ $item->mahasiswa->user->name ?? '-' }}</strong>
                                ({{ $item->mahasiswa->npm ?? '-' }})
                                <br>
                                <small class="text-muted">{{ $item->judul_skripsi }}</small>
                            </div>

                            <p class="text-warning small mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                Setelah dibuka, <strong>semua dosen penguji dapat merevisi</strong> nilai.
                                Penilaian tidak akan terkunci otomatis lagi — harus dikunci ulang secara manual setelah
                                selesai revisi.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <form action="{{ route('admin.jadwal.skripsi.unlock', $item->jadwal->id) }}" method="POST"
                                class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-warning">
                                    <i class="bi bi-unlock"></i> Ya, Buka Kunci
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

@endsection
