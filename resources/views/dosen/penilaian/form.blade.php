@extends('layouts.app')

@section('title', 'Form Penilaian Sidang Skripsi')

@section('content')
    <style>
        .nilai-input {
            width: 90px;
            text-align: center;
        }

        .table-penilaian td,
        .table-penilaian th {
            vertical-align: middle;
        }

        .readonly-mode {
            background-color: #e9ecef;
            opacity: 0.8;
        }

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

        {{-- Alert Container untuk notifikasi AJAX --}}
        <div id="ajaxAlertContainer"></div>

        {{-- Session Flash Messages --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-x-circle me-2"></i>{{ session('error') }}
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
                    <i class="bi bi-clipboard-check me-2"></i>
                    Lembar Penilaian Sidang Skripsi
                </h5>
                <span id="statusBadgeHeader">
                    @if ($isReadOnly)
                        <span class="badge bg-danger"><i class="bi bi-lock-fill"></i> Penilaian Terkunci</span>
                    @elseif ($penilaian->is_completed)
                        <span class="badge bg-info text-dark"><i class="bi bi-pencil-square"></i> Dapat Direvisi</span>
                    @elseif ($details->count() > 0)
                        <span class="badge bg-primary"><i class="bi bi-pencil-square"></i> Sedang Diedit</span>
                    @else
                        <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Belum Diisi</span>
                    @endif
                </span>
            </div>

            <div class="card-body">
                {{-- Info Mahasiswa --}}
                <div class="alert alert-info mb-4">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Nama Mahasiswa:</strong> {{ $jadwal->pendaftaran->mahasiswa->user->name }}<br>
                            <strong>NPM:</strong> {{ $jadwal->pendaftaran->mahasiswa->npm }}
                        </div>
                        <div class="col-md-6">
                            <strong>Judul Skripsi:</strong> {{ $jadwal->pendaftaran->judul_skripsi }}<br>
                            <strong>Tanggal Sidang:</strong>
                            {{ \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y') }}
                        </div>
                    </div>
                </div>

                @if ($isReadOnly)
                    <div class="alert alert-danger" id="lockedAlert">
                        <i class="bi bi-lock-fill me-2"></i>
                        <strong>Penilaian telah dikunci</strong> pada
                        {{ $jadwal->locked_at ? $jadwal->locked_at->format('d/m/Y H:i') : '-' }}.
                        Nilai tidak dapat diubah lagi.
                    </div>
                @endif

                <form action="{{ route('dosen.penilaian.store', $penilaian->id) }}" method="POST" id="formPenilaian">
                    @csrf

                    <h6 class="mb-3">Lembar Individual Sidang Skripsi</h6>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-penilaian" id="tabelPenilaian">
                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Aspek yang Dinilai</th>
                                    <th class="text-center">Bobot</th>
                                    <th class="text-center">Nilai (0-100)</th>
                                    <th class="text-center">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $no = 1; @endphp
                                @foreach ($aspeks as $kategori => $listAspek)
                                    <tr class="table-secondary">
                                        <td colspan="5"><strong>{{ $kategori }}</strong></td>
                                    </tr>
                                    @foreach ($listAspek as $aspek)
                                        @php
                                            $existing = $details[$aspek->id] ?? null;
                                            $nilai = old('nilai.' . $aspek->id, $existing->nilai ?? '');
                                        @endphp
                                        <tr>
                                            <td>{{ $no++ }}</td>
                                            <td>{{ $aspek->nama_aspek }}</td>
                                            <td class="text-center">{{ $aspek->bobot }}</td>
                                            <td class="text-center">
                                                <input type="number" name="nilai[{{ $aspek->id }}]"
                                                    class="form-control nilai-input {{ $isReadOnly ? 'readonly-mode' : '' }}"
                                                    value="{{ $nilai }}" min="0" max="100"
                                                    data-bobot="{{ $aspek->bobot }}" data-aspek-id="{{ $aspek->id }}"
                                                    {{ $isReadOnly ? 'readonly disabled' : 'required' }}>
                                            </td>
                                            <td class="text-center jumlah-{{ $aspek->id }}">
                                                {{ $existing ? number_format($existing->jumlah, 0) : 0 }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach

                                <tr class="table-secondary">
                                    <td colspan="4" class="text-end"><strong>TOTAL</strong></td>
                                    <td class="text-center"><strong id="total_nilai">0</strong></td>
                                </tr>
                                <tr class="table-secondary">
                                    <td colspan="4" class="text-end"><strong>RATA-RATA</strong></td>
                                    <td class="text-center"><strong id="rata_rata">0</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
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
                    <div class="mb-3">
                        <label class="form-label">Catatan (Kritik/Saran)</label>
                        <textarea name="catatan" class="form-control {{ $isReadOnly ? 'readonly-mode' : '' }}" rows="3"
                            {{ $isReadOnly ? 'readonly disabled' : '' }}>{{ old('catatan', $penilaian->catatan) }}</textarea>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('dosen.penilaian.index') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                        @if (!$isReadOnly)
                            <button type="submit" class="btn btn-primary" id="btnSimpanPenilaian">
                                <i class="bi bi-save"></i>
                                {{ $details->count() > 0 ? 'Perbarui Penilaian' : 'Simpan Penilaian' }}
                            </button>
                        @endif
                    </div>
                </form>

                {{-- ========================================================= --}}
                {{-- LEMBAR PENILAIAN KUMULATIF --}}
                {{-- ========================================================= --}}
                <div class="card mt-4 border">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">
                            <i class="bi bi-bar-chart-line me-2"></i>
                            Lembar Penilaian Kumulatif Sidang Skripsi
                        </h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnRefreshKumulatif">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>

                    <div class="card-body">
                        <div class="alert alert-light border small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Akumulasi ketiga dosen penguji: <strong>Pembimbing 40%</strong>,
                            <strong>Penguji 2: 30%</strong>, <strong>Penguji 3: 30%</strong>.
                            Klik <strong>Refresh</strong> untuk melihat nilai terbaru.
                        </div>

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
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">
                                            <span class="spinner-border spinner-border-sm me-2"></span>
                                            Memuat data...
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="table-secondary">
                                        <td colspan="3" class="text-end fw-bold">TOTAL KUMULATIF</td>
                                        <td class="text-center fw-bold" id="kumulatifTotal">0</td>
                                        <td class="text-center fw-bold" id="kumulatifHuruf">-</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        {{-- Tombol Kunci Penilaian --}}
                        @if (!$isReadOnly)
                            <div class="mt-3 d-flex justify-content-end align-items-center gap-2" id="lockSection">
                                <span id="lockHint" class="text-muted small"></span>
                                <button type="button" class="btn btn-danger" id="btnKunci"
                                    {{ $canLock ? '' : 'disabled' }} data-bs-toggle="modal"
                                    data-bs-target="#modalKunciPenilaian">
                                    <i class="bi bi-lock-fill"></i> Kunci Penilaian
                                </button>
                            </div>
                        @else
                            <div class="mt-3 text-end">
                                <span class="badge bg-danger">
                                    <i class="bi bi-lock-fill"></i>
                                    Terkunci {{ $jadwal->locked_at ? $jadwal->locked_at->format('d/m/Y H:i') : '' }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- MODAL KONFIRMASI KUNCI PENILAIAN --}}
    {{-- ========================================================= --}}
    <div class="modal fade" id="modalKunciPenilaian" tabindex="-1" aria-hidden="true">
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
                            <strong id="modalKumulatifTotal">0</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span>Huruf Mutu:</span>
                            <strong id="modalKumulatifHuruf">-</strong>
                        </div>
                    </div>

                    <p class="text-danger small mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Setelah dikunci, semua dosen penguji <strong>tidak dapat mengubah</strong> nilai lagi.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="btnConfirmKunci">
                        <i class="bi bi-lock-fill"></i> Ya, Kunci Penilaian
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // State kumulatif terakhir
        let lastKumulatif = {
            total: 0,
            huruf_mutu: '-',
            all_completed: false,
            is_locked: {{ $isReadOnly ? 'true' : 'false' }}
        };

        // ============================================================
        // 1. Hitung total individual (form penilaian sendiri)
        // ============================================================
        function hitungTotal() {
            let total = 0;
            let totalBobot = 0;

            $('.nilai-input').each(function() {
                const nilai = parseFloat($(this).val()) || 0;
                const bobot = parseFloat($(this).data('bobot')) || 0;
                const aspekId = $(this).data('aspek-id');

                const jumlah = nilai * bobot;
                $(`.jumlah-${aspekId}`).text(jumlah);

                total += jumlah;
                totalBobot += bobot;
            });

            $('#total_nilai').text(total);

            const rata = totalBobot > 0 ? total / totalBobot : 0;
            $('#rata_rata').text(rata.toFixed(2));
        }

        // ============================================================
        // 2. Load kumulatif via AJAX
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

                    // Simpan state terakhir
                    lastKumulatif = {
                        total: res.total,
                        huruf_mutu: res.all_completed ? res.huruf_mutu : '-',
                        all_completed: res.all_completed,
                        is_locked: !!res.is_locked
                    };

                    if (res.all_completed) {
                        $('#kumulatifHuruf').html(
                            '<span class="badge bg-success fs-6">' + res.huruf_mutu + '</span>'
                        );
                    } else {
                        $('#kumulatifHuruf').html(
                            '<span class="text-muted small">Menunggu semua penguji</span>'
                        );
                    }

                    // Update status tombol kunci
                    if (!lastKumulatif.is_locked) {
                        if (res.all_completed) {
                            $('#lockHint').text('Semua penguji selesai. Anda dapat mengunci penilaian.');
                            $('#btnKunci').prop('disabled', false);
                        } else {
                            $('#lockHint').text('Menunggu penguji lain menyelesaikan penilaian.');
                            $('#btnKunci').prop('disabled', true);
                        }
                    } else {
                        applyLockedState();
                    }

                    if (typeof callback === 'function') callback();
                },
                error: function() {
                    $('#kumulatifBody').html(
                        '<tr><td colspan="5" class="text-center text-danger py-3">' +
                        'Gagal memuat data kumulatif</td></tr>'
                    );
                    if (typeof callback === 'function') callback();
                }
            });
        }

        // ============================================================
        // 3. Alert helper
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

            // Scroll ke atas agar terlihat
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            // Auto-dismiss setelah 5 detik
            setTimeout(function() {
                $('#ajaxAlertContainer .alert').first().alert('close');
            }, 5000);
        }

        // ============================================================
        // 4. Terapkan state locked tanpa reload
        // ============================================================
        function applyLockedState(lockedAtText) {
            lastKumulatif.is_locked = true;

            // Badge header
            $('#statusBadgeHeader').html(
                '<span class="badge bg-danger"><i class="bi bi-lock-fill"></i> Penilaian Terkunci</span>'
            );

            // Semua input disabled + readonly
            $('.nilai-input, textarea[name="catatan"]')
                .prop('readonly', true)
                .prop('disabled', true)
                .addClass('readonly-mode');

            // Hapus tombol simpan
            $('#btnSimpanPenilaian').remove();

            // Ganti section tombol kunci jadi badge terkunci
            const text = lockedAtText ? `Terkunci ${lockedAtText}` : 'Terkunci';
            $('#lockSection').replaceWith(`
                <div class="mt-3 text-end">
                    <span class="badge bg-danger">
                        <i class="bi bi-lock-fill"></i> ${text}
                    </span>
                </div>
            `);

            // Tambahkan alert locked jika belum ada
            if ($('#lockedAlert').length === 0) {
                const now = new Date();
                const formatted = lockedAtText || now.toLocaleString('id-ID');
                $('.alert-info').first().after(`
                    <div class="alert alert-danger" id="lockedAlert">
                        <i class="bi bi-lock-fill me-2"></i>
                        <strong>Penilaian telah dikunci</strong> pada ${formatted}.
                        Nilai tidak dapat diubah lagi.
                    </div>
                `);
            }
        }

        // ============================================================
        // 5. Init
        // ============================================================
        $(document).ready(function() {
            // Hitung individual
            $('.nilai-input').on('input', hitungTotal);
            hitungTotal();

            // Load kumulatif pertama kali
            loadKumulatif();

            // Tombol Refresh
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

            // Saat tombol Kunci Penilaian diklik -> isi modal
            $('#btnKunci').on('click', function() {
                if (!lastKumulatif.all_completed) {
                    return;
                }
                $('#modalKumulatifTotal').text(lastKumulatif.total.toFixed(2));
                $('#modalKumulatifHuruf').text(lastKumulatif.huruf_mutu);
            });

            // Konfirmasi kunci via AJAX
            $('#btnConfirmKunci').on('click', function() {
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
                        const modalEl = document.getElementById('modalKunciPenilaian');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();

                        btn.prop('disabled', false).html(originalHtml);

                        // Tampilkan notif sukses
                        showPageAlert('success', res.message);

                        // Kunci UI tanpa reload
                        applyLockedState(res.locked_at);

                        // Refresh kumulatif
                        loadKumulatif();
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal mengunci penilaian.';

                        // Tutup modal
                        const modalEl = document.getElementById('modalKunciPenilaian');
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
