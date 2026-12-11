@extends('layouts.app')
@section('title', 'Jadwal Sidang & Ujian')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#skripsi">Sidang Skripsi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#metodologi">Ujian Metodologi</a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB SKRIPSI -->
                    <div class="tab-pane active" id="skripsi">
                        <div class="card">
                            <div class="card-header-custom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Daftar Mahasiswa yang Layak Sidang</h5>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.jadwal.export-skripsi') }}" class="btn btn-primary btn-sm">
                                        <i class="bi bi-file-earmark-excel"></i> Export Jadwal Terisi
                                    </a>
                                    <a href="{{ route('admin.jadwal.export-template-skripsi') }}"
                                        class="btn btn-success btn-sm">
                                        <i class="bi bi-download"></i> Download Template Excel
                                    </a>
                                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                        data-bs-target="#importJadwalModal">
                                        <i class="bi bi-upload"></i> Import Jadwal
                                    </button>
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
                                    <table class="table table-hover">
                                        <thead>
                                            <th>Hari</th>
                                            <th>Tanggal</th>
                                            <th>Waktu</th>
                                            <th>NPM</th>
                                            <th>Nama</th>
                                            <th>Judul Skripsi</th>
                                            <th>Dosen Pembimbing</th>
                                            <th>Dosen Narasumber</th>
                                            <th>Dosen Penguji</th>
                                            <th>Status Jadwal</th>
                                            <th>Aksi</th>
                                        </thead>
                                        <tbody>
                                            @forelse($skripsi as $item)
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
                                                    $penguji[] = $item->dosen_pembimbing;

                                                    if ($jadwal && $jadwal->dosen_penguji_2) {
                                                        $penguji[] = $jadwal->dosen_penguji_2;
                                                    }

                                                    if ($jadwal && $jadwal->dosen_penguji_3) {
                                                        $penguji[] = $jadwal->dosen_penguji_3;
                                                    }
                                                @endphp
                                                <tr>
                                                    <td class="align-middle">{{ $hari }}</td>
                                                    <td class="align-middle">{{ $tanggal }}</td>
                                                    <td class="align-middle">{{ $waktu }}</td>
                                                    <td class="align-middle">{{ $item->mahasiswa->npm }}</td>
                                                    <td class="align-middle">{{ $item->mahasiswa->user->name }}</td>
                                                    <td class="align-middle">{{ Str::limit($item->judul_skripsi, 50) }}</td>
                                                    <td class="align-middle">{{ $item->dosen_pembimbing }}</td>
                                                    <td class="align-middle">{{ $item->narasumber }}</td>
                                                    <td class="align-middle">{{ implode(' | ', $penguji) ?: '-' }}</td>
                                                    <td class="align-middle">
                                                        @if ($jadwal)
                                                            <span class="badge bg-success">Terjadwal</span>
                                                        @else
                                                            <span class="badge bg-warning">Belum</span>
                                                        @endif
                                                    </td>
                                                    <td class="align-middle">
                                                        @if ($jadwal)
                                                            <a href="{{ route('admin.jadwal.skripsi.edit', $jadwal->id) }}"
                                                                class="btn btn-sm btn-info">Edit</a>
                                                            <form
                                                                action="{{ route('admin.jadwal.skripsi.destroy', $jadwal->id) }}"
                                                                method="POST" class="d-inline">
                                                                @csrf @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-danger"
                                                                    onclick="return confirm('Hapus jadwal?')">Hapus</button>
                                                            </form>
                                                        @else
                                                            <a href="{{ route('admin.jadwal.skripsi.create', $item->id) }}"
                                                                class="btn btn-sm btn-primary">Buat Jadwal</a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="10" class="text-center">Belum ada mahasiswa yang layak
                                                        sidang</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB METODOLOGI -->
                    <div class="tab-pane" id="metodologi">
                        <div class="card">
                            <div class="card-header-custom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Daftar Mahasiswa yang Layak Ujian Metodologi</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <th>Hari</th>
                                            <th>Tanggal</th>
                                            <th>Waktu</th>
                                            <th>NPM</th>
                                            <th>Nama</th>
                                            <th>Judul Penelitian</th>
                                            <th>Dosen Pembimbing</th>
                                            <th>Dosen Penguji</th>
                                            <th>Status Jadwal</th>
                                            <th>Aksi</th>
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
                                                    <td class="align-middle">{{ $hari }}</td>
                                                    <td class="align-middle">{{ $tanggal }}</td>
                                                    <td class="align-middle">{{ $waktu }}</td>
                                                    <td class="align-middle">{{ $item->mahasiswa->npm }}</td>
                                                    <td class="align-middle">{{ $item->mahasiswa->user->name }}</td>
                                                    <td class="align-middle">{{ Str::limit($item->judul_penelitian, 50) }}
                                                    </td>
                                                    <td class="align-middle">{{ $item->dosen_pembimbing }}</td>
                                                    <td class="align-middle">{{ implode(', ', $penguji) ?: '-' }}</td>
                                                    <td class="align-middle">
                                                        @if ($jadwal)
                                                            <span class="badge bg-success">Terjadwal</span>
                                                        @else
                                                            <span class="badge bg-warning">Belum</span>
                                                        @endif
                                                    </td>
                                                    <td class="align-middle">
                                                        @if ($jadwal)
                                                            <a href="{{ route('admin.jadwal.metodologi.edit', $jadwal->id) }}"
                                                                class="btn btn-sm btn-info">Edit</a>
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
                                                    <td colspan="10" class="text-center">Belum ada mahasiswa yang layak
                                                        ujian metodologi</td>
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
@endsection
