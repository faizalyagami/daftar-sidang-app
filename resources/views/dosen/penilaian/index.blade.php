@extends('layouts.app')

@section('title', 'Penilaian Sidang Skripsi')

@section('content')
    <div class="container-fluid">
        <div class="card fade-in border-0 shadow-sm">
            <div class="card-header-custom">
                <h5 class="mb-0">
                    <i class="bi bi-clipboard-check me-2"></i>
                    Daftar Sidang Skripsi yang Akan Dinilai
                </h5>
            </div>
            <div class="card-body">

                {{-- FILTER PENILAIAN --}}
                <form action="{{ route('dosen.penilaian.index') }}" method="GET" class="mb-3">
                    <div class="card border">
                        <div class="card-header bg-light py-2 px-3">
                            <small class="fw-bold mb-0">
                                <i class="bi bi-funnel me-1"></i>Filter Data Sidang
                            </small>
                        </div>

                        <div class="card-body py-2 px-3">
                            <div class="row g-2 align-items-end">

                                {{-- Tanggal --}}
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label for="tanggal" class="form-label small mb-1">Tanggal Sidang</label>
                                    <input type="date" name="tanggal" id="tanggal" class="form-control form-control-sm"
                                        value="{{ request('tanggal') }}">
                                </div>

                                {{-- Periode Akademik --}}
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label for="academic_period_id" class="form-label small mb-1">Periode Akademik</label>
                                    <select name="academic_period_id" id="academic_period_id"
                                        class="form-select form-select-sm">
                                        <option value="">Semua Periode</option>
                                        @foreach ($periods as $period)
                                            <option value="{{ $period->id }}"
                                                {{ request('academic_period_id') == $period->id ? 'selected' : '' }}>
                                                {{ $period->semester }} {{ $period->tahun_akademik }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Gelombang --}}
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label for="gelombang_id" class="form-label small mb-1">Gelombang (Term)</label>
                                    <select name="gelombang_id" id="gelombang_id" class="form-select form-select-sm">
                                        <option value="">Semua Gelombang</option>
                                        @foreach ($gelombangs as $gelombang)
                                            <option value="{{ $gelombang->id }}"
                                                {{ request('gelombang_id') == $gelombang->id ? 'selected' : '' }}>
                                                {{ $gelombang->name }}
                                                ({{ $gelombang->academicPeriod->semester ?? '' }}
                                                {{ $gelombang->academicPeriod->tahun_akademik ?? '' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- NPM --}}
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label for="npm" class="form-label small mb-1">NPM Mahasiswa</label>
                                    <input type="text" name="npm" id="npm" class="form-control form-control-sm"
                                        placeholder="Masukkan NPM" value="{{ request('npm') }}">
                                </div>

                                {{-- Status Penilaian --}}
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label for="status" class="form-label small mb-1">Status Penilaian</label>
                                    <select name="status" id="status" class="form-select form-select-sm">
                                        <option value="">Semua Status</option>
                                        <option value="belum" {{ request('status') == 'belum' ? 'selected' : '' }}>
                                            Belum Dinilai
                                        </option>
                                        <option value="siap" {{ request('status') == 'siap' ? 'selected' : '' }}>
                                            Siap Dinilai
                                        </option>
                                        <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>
                                            Selesai
                                        </option>
                                    </select>
                                </div>

                                {{-- Tombol Aksi --}}
                                <div class="col-6 col-md-4 col-lg-2 d-flex gap-1">
                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                        <i class="bi bi-search"></i> Cari
                                    </button>

                                    <a href="{{ route('dosen.penilaian.index') }}"
                                        class="btn btn-outline-secondary btn-sm w-100">
                                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>
                </form>
                {{-- END FILTER --}}

                @if ($jadwal->isEmpty())
                    <div class="text-center py-5">
                        <i class="bi bi-inbox fs-1 text-muted"></i>
                        <p class="text-muted mt-2">
                            Tidak ditemukan jadwal sidang sesuai filter.
                        </p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width: 100px;">Tanggal</th>
                                    <th style="min-width: 120px;">Waktu</th>
                                    <th style="min-width: 120px;">NPM</th>
                                    <th style="min-width: 180px;">Nama Mahasiswa</th>
                                    <th style="min-width: 250px;">Judul Skripsi</th>
                                    <th style="min-width: 140px;">Status Penilaian</th>
                                    <th style="min-width: 140px;">Nilai Kumulatif</th>
                                    <th style="min-width: 140px;">Huruf Mutu</th>
                                    <th style="min-width: 220px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($jadwal as $item)
                                    @php
                                        $namaDosen = Auth::user()->dosen->name ?? Auth::user()->name;

                                        // Cek apakah feedback sudah diisi
                                        $feedback = $item->feedback->where('nama_dosen', $namaDosen)->first();
                                        $feedbackCompleted = $feedback && $feedback->is_completed;

                                        // Cek apakah penilaian sudah diisi (hanya bisa diisi setelah feedback)
                                        $penilaian = $item->penilaian->where('nama_dosen_penguji', $namaDosen)->first();
                                        $penilaianCompleted = $penilaian && $penilaian->is_completed;

                                        // Logika Status Penilaian:
                                        // 1. Jika penilaian sudah selesai -> "Selesai"
                                        // 2. Jika feedback sudah diisi tapi penilaian belum -> "Siap Dinilai"
                                        // 3. Jika feedback belum diisi -> "Belum Dinilai"
                                        $rekap = $rekapitulasi[$item->id] ?? null;

                                        if ($penilaianCompleted) {
                                            $status = 'Selesai';
                                            $statusClass = 'bg-success';
                                        } elseif ($feedbackCompleted) {
                                            $status = 'Siap Dinilai';
                                            $statusClass = 'bg-primary';
                                        } else {
                                            $status = 'Belum Dinilai';
                                            $statusClass = 'bg-warning';
                                        }
                                    @endphp
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') }}</td>
                                        <td>{{ $item->waktu_mulai->format('H:i') }} -
                                            {{ $item->waktu_selesai->format('H:i') }}</td>
                                        <td>{{ $item->pendaftaran->mahasiswa->npm }}</td>
                                        <td>{{ $item->pendaftaran->mahasiswa->user->name }}</td>
                                        <td>{{ Str::limit($item->pendaftaran->judul_skripsi, 50) }}</td>
                                        <td>
                                            <span class="badge {{ $statusClass }}">{{ $status }}</span>
                                            @if ($status == 'Siap Dinilai')
                                                <small class="text-muted d-block mt-1">(Feedback sudah diisi)</small>
                                            @elseif($status == 'Belum Dinilai')
                                                <small class="text-muted d-block mt-1">(Isi feedback terlebih
                                                    dahulu)</small>
                                            @endif
                                        </td>
                                        {{-- Nilai Akhir --}}
                                        <td class="text-center">
                                            @if ($rekap)
                                                <span class="fw-bold text-primary">
                                                    {{ number_format($rekap->nilai_akhir, 2) }}
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>

                                        {{-- Huruf Mutu --}}
                                        <td class="text-center">
                                            @if ($rekap && $rekap->huruf_mutu)
                                                @php
                                                    $warnaMutu = match ($rekap->huruf_mutu) {
                                                        'A', 'A-' => 'bg-success',
                                                        'B+', 'B', 'B-' => 'bg-primary',
                                                        'C+', 'C' => 'bg-warning text-dark',
                                                        'D', 'E' => 'bg-danger',
                                                        default => 'bg-secondary',
                                                    };
                                                @endphp

                                                <span class="badge {{ $warnaMutu }} fs-5">
                                                    {{ $rekap->huruf_mutu }}
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2 flex-wrap">
                                                @if (!$feedbackCompleted)
                                                    {{-- Feedback belum diisi --}}
                                                    <a href="{{ route('dosen.penilaian.feedback', $item->id) }}"
                                                        class="btn btn-sm btn-warning">
                                                        <i class="bi bi-file-earmark-text"></i> Isi Feedback
                                                    </a>
                                                    <button class="btn btn-sm btn-secondary" disabled
                                                        title="Isi feedback terlebih dahulu">
                                                        <i class="bi bi-clipboard-check"></i> Penilaian
                                                    </button>
                                                @elseif (!$penilaianCompleted)
                                                    {{-- Feedback sudah diisi, penilaian belum --}}
                                                    <a href="{{ route('dosen.penilaian.feedback', $item->id) }}"
                                                        class="btn btn-sm btn-info">
                                                        <i class="bi bi-eye"></i> Lihat Feedback
                                                    </a>
                                                    <a href="{{ route('dosen.penilaian.create', $item->id) }}"
                                                        class="btn btn-sm btn-success">
                                                        <i class="bi bi-clipboard-check"></i> Isi Penilaian
                                                    </a>
                                                @else
                                                    {{-- Feedback dan penilaian sudah selesai --}}
                                                    <a href="{{ route('dosen.penilaian.feedback', $item->id) }}"
                                                        class="btn btn-sm btn-info">
                                                        <i class="bi bi-eye"></i> Lihat Feedback
                                                    </a>
                                                    <a href="{{ route('dosen.penilaian.show', $item->id) }}"
                                                        class="btn btn-sm btn-primary">
                                                        <i class="bi bi-file-text"></i> Lihat Penilaian
                                                    </a>
                                                @endif
                                            </div>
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
@endsection

@push('styles')
    <style>
        .table th,
        .table td {
            vertical-align: middle;
        }

        .d-flex.gap-2 {
            gap: 0.5rem;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Untuk tampilan mobile */
        @media (max-width: 768px) {

            .table th,
            .table td {
                white-space: nowrap;
            }
        }
    </style>
@endpush
