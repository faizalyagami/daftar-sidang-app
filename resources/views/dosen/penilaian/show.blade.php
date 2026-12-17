@extends('layouts.app')

@section('title', 'Detail Penilaian Sidang Skripsi')

@section('content')
    <style>
        @keyframes spin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        .spin-animation {
            display: inline-block;
            animation: spin 1s linear infinite;
        }
    </style>

    <div class="container-fluid">

        {{-- Container notif AJAX --}}
        <div id="ajaxAlertContainer"></div>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card fade-in border-0 shadow-sm">
            <div class="card-header-custom d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-file-earmark-text me-2"></i>Detail Penilaian
                </h5>
                <span id="statusBadgeHeader">
                    @if ($isLocked)
                        <span class="badge bg-danger">
                            <i class="bi bi-lock-fill"></i>
                            Terkunci {{ $jadwal->locked_at ? $jadwal->locked_at->format('d/m/Y H:i') : '' }}
                        </span>
                    @else
                        <span class="badge bg-info text-dark">
                            <i class="bi bi-unlock"></i> Belum Dikunci
                        </span>
                    @endif
                </span>
            </div>

            <div class="card-body">
                {{-- Info --}}
                <div class="alert alert-info">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Nama Penguji:</strong> {{ $penilaian->nama_dosen_penguji }}<br>
                            <strong>Mahasiswa:</strong> {{ $jadwal->pendaftaran->mahasiswa->user->name }}
                            ({{ $jadwal->pendaftaran->mahasiswa->npm }})
                        </div>
                        <div class="col-md-6">
                            <strong>Judul:</strong> {{ $jadwal->pendaftaran->judul_skripsi }}<br>
                            <strong>Tanggal:</strong>
                            {{ \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y') }}
                        </div>
                    </div>
                </div>

                {{-- Ringkasan nilai individual --}}
                <div class="alert alert-success">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Nilai Akhir Anda:</strong>
                            <div class="fs-4 fw-bold">{{ number_format($penilaian->nilai_akhir, 2) }}</div>
                        </div>
                        <div class="col-md-6">
                            <strong>Total Jumlah:</strong>
                            <div class="fs-4 fw-bold">{{ number_format($penilaian->jumlah, 0) }}</div>
                        </div>
                        <div class="col-md-6">
                            <strong>Huruf Mutu Kumulatif:</strong>
                            @if ($kumulatif['all_completed'])
                                <span class="badge bg-success fs-5">{{ $kumulatif['huruf_mutu'] }}</span>
                            @else
                                <span class="text-muted fs-6">Menunggu Semua Penguji</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Detail individual --}}
                <h6 class="mt-4 mb-2">Lembar Individual</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Aspek</th>
                                <th class="text-center">Bobot</th>
                                <th class="text-center">Nilai</th>
                                <th class="text-center">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($detailsByKategori as $kategori => $details)
                                <tr class="table-secondary">
                                    <td colspan="4"><strong>{{ $kategori }}</strong></td>
                                </tr>
                                @foreach ($details as $d)
                                    <tr>
                                        <td>{{ $d->aspek->nama_aspek }}</td>
                                        <td class="text-center">{{ $d->aspek->bobot }}</td>
                                        <td class="text-center">{{ $d->nilai }}</td>
                                        <td class="text-center">{{ $d->jumlah }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($penilaian->catatan)
                    <div class="mt-3">
                        <strong>Catatan Anda:</strong>
                        <p class="mt-1">{{ $penilaian->catatan }}</p>
                    </div>
                @endif

                {{-- Kumulatif semua penguji --}}
                <div class="card mt-4 border">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">
                            <i class="bi bi-bar-chart-line me-2"></i>
                            Penilaian Kumulatif (Semua Penguji)
                        </h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnRefreshKumulatif">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Dosen Penguji</th>
                                        <th class="text-center">Bobot (%)</th>
                                        <th class="text-center">Nilai Akhir</th>
                                        <th class="text-center">Jumlah</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="kumulatifBody">
                                    @foreach ($kumulatif['rows'] as $row)
                                        @php $isCurrent = $row['dosen_id'] == Auth::user()->dosen->id; @endphp
                                        <tr>
                                            <td>
                                                {{ $row['label'] }}
                                                @if ($isCurrent)
                                                    <span class="badge bg-primary">Anda</span>
                                                @endif
                                                <br><small class="text-muted">{{ $row['nama'] }}</small>
                                            </td>
                                            <td class="text-center">{{ $row['bobot'] }}</td>
                                            <td class="text-center">
                                                {{ $row['nilai_akhir'] !== null ? number_format($row['nilai_akhir'], 2) : '-' }}
                                            </td>
                                            <td class="text-center">{{ number_format($row['jumlah'], 2) }}</td>
                                            <td class="text-center">
                                                @if ($row['status'] === 'dinilai')
                                                    <span class="badge bg-success">✓ Dinilai</span>
                                                @elseif ($row['status'] === 'diedit')
                                                    <span class="badge bg-primary">✏️ Sedang Diedit</span>
                                                @elseif ($row['status'] === 'menunggu')
                                                    <span class="badge bg-warning text-dark">⏳ Menunggu</span>
                                                @else
                                                    <span class="badge bg-secondary">Belum Ada</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="table-secondary">
                                        <td colspan="3" class="text-end fw-bold">TOTAL KUMULATIF</td>
                                        <td class="text-center fw-bold" id="kumulatifTotal">
                                            {{ number_format($kumulatif['total'], 2) }}
                                        </td>
                                        <td class="text-center fw-bold" id="kumulatifHuruf">
                                            @if ($kumulatif['all_completed'])
                                                <span class="badge bg-success fs-6">{{ $kumulatif['huruf_mutu'] }}</span>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                </tfoot>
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
                    </div>
                </div>

                {{-- Action buttons --}}
                <div class="mt-4 d-flex justify-content-between flex-wrap gap-2">
                    <a href="{{ route('dosen.penilaian.index') }}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>

                    <div class="d-flex gap-2" id="actionButtons">
                        @if (!$isLocked)
                            <a href="{{ route('dosen.penilaian.create', $jadwal->id) }}" class="btn btn-warning">
                                <i class="bi bi-pencil-square"></i> Edit Penilaian Saya
                            </a>
                        @endif

                        @if ($canLock)
                            <button type="button" class="btn btn-danger" id="btnKunciShow" data-bs-toggle="modal"
                                data-bs-target="#modalKunciPenilaianShow">
                                <i class="bi bi-lock-fill"></i> Kunci Penilaian
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- MODAL KUNCI PENILAIAN (SHOW) --}}
    {{-- ========================================================= --}}
    <div class="modal fade" id="modalKunciPenilaianShow" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-lock-fill me-2"></i>Konfirmasi Kunci Penilaian
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Apakah Anda yakin ingin <strong>mengunci</strong> penilaian sidang ini?</p>

                    <div class="alert alert-warning mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Nilai Kumulatif:</span>
                            <strong id="modalKumulatifTotalShow">{{ number_format($kumulatif['total'], 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span>Huruf Mutu:</span>
                            <strong id="modalKumulatifHurufShow">{{ $kumulatif['huruf_mutu'] }}</strong>
                        </div>
                    </div>

                    <p class="text-danger small mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Setelah dikunci, semua dosen penguji <strong>tidak dapat mengubah</strong> nilai lagi.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="btnConfirmKunciShow">
                        <i class="bi bi-lock-fill"></i> Ya, Kunci Penilaian
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // ============================================================
        // Helper: alert
        // ============================================================
        function showPageAlert(type, message) {
            const icon = type === 'success' ?
                'bi-check-circle' :
                (type === 'danger' ? 'bi-x-circle' : 'bi-exclamation-triangle');

            const html = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <i class="bi ${icon} me-2"></i>${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>`;

            $('#ajaxAlertContainer').prepend(html);
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            setTimeout(function() {
                $('#ajaxAlertContainer .alert').first().alert('close');
            }, 5000);
        }

        // ============================================================
        // Load kumulatif via AJAX (refresh)
        // ============================================================
        function loadKumulatif(callback) {
            $.ajax({
                url: '{{ route('dosen.penilaian.kumulatif', $jadwal->id) }}',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    let html = '';

                    res.rows.forEach(function(row) {
                        let badge;
                        if (row.status === 'dinilai') {
                            badge = '<span class="badge bg-success">✓ Dinilai</span>';
                        } else if (row.status === 'diedit') {
                            badge =
                                '<span class="badge bg-primary" title="Dosen sedang merevisi nilai">✏️ Sedang Diedit</span>';
                        } else if (row.status === 'menunggu') {
                            badge = '<span class="badge bg-warning text-dark">⏳ Menunggu</span>';
                        } else {
                            badge = '<span class="badge bg-secondary">Belum Ada</span>';
                        }

                        const current = row.is_current ? ' <span class="badge bg-primary">Anda</span>' :
                            '';
                        const nilai = row.nilai_akhir !== null ? row.nilai_akhir.toFixed(2) : '-';

                        html += `<tr>
                            <td>${row.label}${current}<br><small class="text-muted">${row.nama}</small></td>
                            <td class="text-center">${row.bobot}</td>
                            <td class="text-center">${nilai}</td>
                            <td class="text-center">${row.jumlah.toFixed(2)}</td>
                            <td class="text-center">${badge}</td>
                        </tr>`;
                    });

                    $('#kumulatifBody').html(html);
                    $('#kumulatifTotal').text(res.total.toFixed(2));

                    if (res.all_completed) {
                        $('#kumulatifHuruf').html('<span class="badge bg-success fs-6">' + res.huruf_mutu +
                            '</span>');
                    } else {
                        $('#kumulatifHuruf').html('<span class="text-muted small">-</span>');
                    }

                    // Update isi modal konfirmasi
                    $('#modalKumulatifTotalShow').text(res.total.toFixed(2));
                    $('#modalKumulatifHurufShow').text(res.all_completed ? res.huruf_mutu : '-');

                    if (typeof callback === 'function') callback();
                },
                error: function() {
                    $('#kumulatifBody').html(
                        '<tr><td colspan="5" class="text-center text-danger py-3">Gagal memuat data kumulatif</td></tr>'
                    );
                    if (typeof callback === 'function') callback();
                }
            });
        }

        // ============================================================
        // Init
        // ============================================================
        $(document).ready(function() {
            // Refresh kumulatif
            $('#btnRefreshKumulatif').on('click', function() {
                const btn = $(this);
                const icon = btn.find('i');
                btn.prop('disabled', true);
                icon.addClass('spin-animation');

                loadKumulatif(function() {
                    btn.prop('disabled', false);
                    icon.removeClass('spin-animation');
                });
            });

            // Konfirmasi kunci (AJAX)
            $('#btnConfirmKunciShow').on('click', function() {
                const btn = $(this);
                const originalHtml = btn.html();
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-2"></span>Mengunci...'
                );

                $.ajax({
                    url: '{{ route('dosen.penilaian.kunci', $jadwal->id) }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    dataType: 'json',
                    success: function(res) {
                        // Tutup modal
                        const modalEl = document.getElementById('modalKunciPenilaianShow');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();

                        btn.prop('disabled', false).html(originalHtml);

                        // Reload halaman agar seluruh state sinkron
                        // (show page bersifat read-only jadi reload aman)
                        window.location.reload();
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal mengunci penilaian.';

                        const modalEl = document.getElementById('modalKunciPenilaianShow');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();

                        showPageAlert('danger', msg);
                        btn.prop('disabled', false).html(originalHtml);
                    }
                });
            });
        });
    </script>
@endpush
