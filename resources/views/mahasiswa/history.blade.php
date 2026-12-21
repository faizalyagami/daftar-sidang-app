@extends('layouts.app')

@section('title', 'Riwayat Pendaftaran')

@section('content')
    <style>
        .history-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 10px 10px 0 0;
        }

        .history-tabs .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .badge-status {
            font-size: 11px;
            padding: 5px 12px;
            border-radius: 20px;
        }

        .row-history:hover {
            background: #f8f9fa;
        }

        .timeline-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #667eea;
            display: inline-block;
            margin-right: 8px;
        }
    </style>

    <div class="container-fluid px-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header-custom">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>Riwayat Pendaftaran
                    <small class="text-white-50 d-block">Nama: {{ $mahasiswa->user->name }} · NPM:
                        {{ $mahasiswa->npm }}</small>
                </h5>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs history-tabs mb-4" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#tab-skripsi">
                            <i class="bi bi-file-earmark-text me-1"></i>
                            Sidang Skripsi ({{ $skripsi->count() }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-metodologi">
                            <i class="bi bi-book me-1"></i>
                            Uji Penelitian ({{ $metodologi->count() }})
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    {{-- TAB SKRIPSI --}}
                    <div class="tab-pane fade show active" id="tab-skripsi">
                        @forelse ($skripsi as $item)
                            @php
                                $statusMap = [
                                    'pending' => ['Menunggu Review', 'bg-warning text-dark'],
                                    'review' => ['Sedang Direview', 'bg-info text-dark'],
                                    'approved' => ['Disetujui', 'bg-success'],
                                    'rejected' => ['Ditolak', 'bg-danger'],
                                    'revision' => ['Perlu Revisi', 'bg-warning text-dark'],
                                ];
                                $statusText = $statusMap[$item->status][0] ?? ucfirst($item->status);
                                $statusClass = $statusMap[$item->status][1] ?? 'bg-secondary';
                            @endphp

                            <div class="border rounded p-3 mb-3 row-history">
                                <div class="d-flex justify-content-between align-items-start flex-wrap">
                                    <div class="flex-grow-1 me-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="timeline-dot"></span>
                                            <span class="badge {{ $statusClass }} badge-status">{{ $statusText }}</span>
                                            <small class="text-muted ms-2">
                                                <i class="bi bi-calendar3 me-1"></i>
                                                {{ $item->created_at->format('d F Y, H:i') }}
                                            </small>
                                        </div>

                                        <h6 class="mb-1">
                                            <strong>{{ $item->judul_skripsi }}</strong>
                                        </h6>

                                        <div class="row mt-2 small text-muted">
                                            <div class="col-md-4">
                                                <strong>Periode:</strong> {{ $item->academicPeriod->name ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Gelombang:</strong> {{ $item->gelombang->name ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Pembimbing:</strong> {{ $item->dosen_pembimbing ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Narasumber:</strong> {{ $item->narasumber ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Reviewer:</strong> {{ $item->reviewer->name ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Jadwal Sidang:</strong>
                                                @if ($item->jadwal)
                                                    {{ \Carbon\Carbon::parse($item->jadwal->tanggal)->format('d/m/Y') }}
                                                    ·
                                                    {{ $item->jadwal->waktu_mulai->format('H:i') }}-{{ $item->jadwal->waktu_selesai->format('H:i') }}
                                                    · {{ $item->jadwal->ruang ?? '-' }}
                                                @else
                                                    <span class="text-muted">Belum dijadwalkan</span>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($item->reviewer_notes)
                                            <div class="alert alert-light border small mt-2 mb-0">
                                                <strong><i class="bi bi-chat-dots me-1"></i> Catatan Reviewer:</strong>
                                                {{ $item->reviewer_notes }}
                                            </div>
                                        @endif
                                    </div>

                                    <div class="d-flex flex-column gap-2">
                                        <a href="{{ route('mahasiswa.show-skripsi', $item->id) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>

                                        @if ($item->status === 'revision')
                                            @php
                                                $isGdrive =
                                                    $item->dokumen
                                                        ->whereNotNull('link_url')
                                                        ->where('link_url', '!=', '')
                                                        ->count() > 0;
                                            @endphp
                                            @if ($isGdrive)
                                                <a href="{{ route('mahasiswa.skripsi-gdrive.edit', $item->id) }}"
                                                    class="btn btn-sm btn-warning">
                                                    <i class="bi bi-google"></i> Perbarui Link
                                                </a>
                                            @else
                                                <a href="{{ route('mahasiswa.edit-skripsi', $item->id) }}"
                                                    class="btn btn-sm btn-warning">
                                                    <i class="bi bi-upload"></i> Upload Ulang
                                                </a>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1"></i>
                                <p class="mt-2 mb-0">Belum ada riwayat pendaftaran skripsi.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- TAB METODOLOGI --}}
                    <div class="tab-pane fade" id="tab-metodologi">
                        @forelse ($metodologi as $item)
                            @php
                                $statusMap = [
                                    'pending' => ['Menunggu Review', 'bg-warning text-dark'],
                                    'review' => ['Sedang Direview', 'bg-info text-dark'],
                                    'approved' => ['Disetujui', 'bg-success'],
                                    'rejected' => ['Ditolak', 'bg-danger'],
                                    'revision' => ['Perlu Revisi', 'bg-warning text-dark'],
                                ];
                                $statusText = $statusMap[$item->status][0] ?? ucfirst($item->status);
                                $statusClass = $statusMap[$item->status][1] ?? 'bg-secondary';
                            @endphp

                            <div class="border rounded p-3 mb-3 row-history">
                                <div class="d-flex justify-content-between align-items-start flex-wrap">
                                    <div class="flex-grow-1 me-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="timeline-dot"></span>
                                            <span
                                                class="badge {{ $statusClass }} badge-status">{{ $statusText }}</span>
                                            <small class="text-muted ms-2">
                                                <i class="bi bi-calendar3 me-1"></i>
                                                {{ $item->created_at->format('d F Y, H:i') }}
                                            </small>
                                        </div>

                                        <h6 class="mb-1"><strong>{{ $item->judul_penelitian }}</strong></h6>

                                        <div class="row mt-2 small text-muted">
                                            <div class="col-md-4">
                                                <strong>Periode:</strong> {{ $item->academicPeriod->name ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Pembimbing:</strong> {{ $item->dosen_pembimbing ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Reviewer:</strong> {{ $item->reviewer->name ?? '-' }}
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Jadwal Ujian:</strong>
                                                @if ($item->jadwal)
                                                    {{ \Carbon\Carbon::parse($item->jadwal->tanggal)->format('d/m/Y') }}
                                                    ·
                                                    {{ $item->jadwal->waktu_mulai->format('H:i') }}-{{ $item->jadwal->waktu_selesai->format('H:i') }}
                                                    · {{ $item->jadwal->ruang ?? '-' }}
                                                @else
                                                    <span class="text-muted">Belum dijadwalkan</span>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($item->reviewer_notes)
                                            <div class="alert alert-light border small mt-2 mb-0">
                                                <strong><i class="bi bi-chat-dots me-1"></i> Catatan Reviewer:</strong>
                                                {{ $item->reviewer_notes }}
                                            </div>
                                        @endif
                                    </div>

                                    <div class="d-flex flex-column gap-2">
                                        <a href="{{ route('mahasiswa.show-metodologi', $item->id) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1"></i>
                                <p class="mt-2 mb-0">Belum ada riwayat Pendaftaran Uji Penelitian.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
