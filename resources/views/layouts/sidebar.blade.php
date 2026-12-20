<!-- Toggle Button untuk mobile -->
<button class="sidebar-toggle-mobile" id="sidebarToggleMobile">
    <i class="bi bi-list fs-4"></i>
</button>

<!-- Overlay untuk mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <div class="logo-icon">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div class="logo-text">
                <h4>SIPASKA</h4>
                <p>Sistem Pendaftaran Sidang Skripsi</p>
            </div>
        </div>
        <button class="sidebar-close" id="sidebarClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar">
            <i class="bi bi-person-circle"></i>
        </div>
        <div class="user-info">
            <h6>{{ Auth::user()->name ?? 'User' }}</h6>
            <span class="user-role">
                @php
                    $userRole = Auth::user()->role ? Auth::user()->role->role : null;
                @endphp
                @if ($userRole == 'admin')
                    <i class="bi bi-shield-shaded"></i> Administrator
                @elseif($userRole == 'reviewer')
                    <i class="bi bi-star"></i> Reviewer
                @elseif($userRole == 'mahasiswa')
                    <i class="bi bi-mortarboard"></i> Mahasiswa
                @elseif($userRole == 'dosen')
                    <i class="bi bi-person-badge"></i> Dosen
                @endif
            </span>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="menu-title">MAIN MENU</div>
        <ul class="nav flex-column">
            @auth
                @php
                    $userRole = Auth::user()->role ? Auth::user()->role->role : null;
                @endphp

                {{-- =============================== ADMIN =============================== --}}
                @if ($userRole == 'admin')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                            href="{{ route('admin.dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}"
                            href="{{ route('admin.users') }}">
                            <i class="bi bi-people"></i>
                            <span>Kelola User</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.mahasiswa*') ? 'active' : '' }}"
                            href="{{ route('admin.mahasiswa.index') }}">
                            <i class="bi bi-mortarboard"></i>
                            <span>Data Mahasiswa</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.academic-periods*') ? 'active' : '' }}"
                            href="{{ route('admin.academic-periods.index') }}">
                            <i class="bi bi-calendar-week"></i>
                            <span>Periode Akademik</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.gelombang*') ? 'active' : '' }}"
                            href="{{ route('admin.gelombang.index') }}">
                            <i class="bi bi-layers"></i>
                            <span>Master Gelombang</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.aspek-penilaian*') ? 'active' : '' }}"
                            href="{{ route('admin.aspek-penilaian.index') }}">
                            <i class="bi bi-list-check"></i>
                            <span>Aspek Penilaian</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.pendaftaran*') ? 'active' : '' }}"
                            href="{{ route('admin.pendaftaran') }}">
                            <i class="bi bi-file-text"></i>
                            <span>Semua Pendaftaran</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.reviewers.stats') ? 'active' : '' }}"
                            href="{{ route('admin.reviewers.stats') }}">
                            <i class="bi bi-bar-chart"></i>
                            <span>Statistik Reviewer</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.jadwal*') ? 'active' : '' }}"
                            href="{{ route('admin.jadwal.index') }}">
                            <i class="bi bi-calendar-event"></i>
                            <span>Jadwal Sidang & Ujian</span>
                        </a>
                    </li>

                    {{-- =============================== REVIEWER =============================== --}}
                @elseif($userRole == 'reviewer')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reviewer.dashboard') ? 'active' : '' }}"
                            href="{{ route('reviewer.dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard Review</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reviewer.history') ? 'active' : '' }}"
                            href="{{ route('reviewer.history') }}">
                            <i class="bi bi-clock-history"></i>
                            <span>Riwayat Review</span>
                        </a>
                    </li>

                    {{-- =============================== MAHASISWA =============================== --}}
                @elseif($userRole == 'mahasiswa')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('mahasiswa.dashboard') ? 'active' : '' }}"
                            href="{{ route('mahasiswa.dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    @php
                        $mahasiswaUser = Auth::user()->mahasiswa;
                        $activePeriodSidebar = \App\Models\AcademicPeriod::getActive();
                        $skripsiReg = null;
                        $metodologiReg = null;

                        if ($mahasiswaUser && $activePeriodSidebar) {
                            $skripsiReg = \App\Models\PendaftaranSkripsi::with('dokumen')
                                ->where('mahasiswa_id', $mahasiswaUser->id)
                                ->where('academic_period_id', $activePeriodSidebar->id)
                                ->whereIn('status', ['pending', 'review', 'approved', 'revision', 'rejected'])
                                ->latest()
                                ->first();

                            $metodologiReg = \App\Models\PendaftaranMetodologi::with('dokumen')
                                ->where('mahasiswa_id', $mahasiswaUser->id)
                                ->where('academic_period_id', $activePeriodSidebar->id)
                                ->whereIn('status', ['pending', 'review', 'approved', 'revision', 'rejected'])
                                ->latest()
                                ->first();
                        }

                        $statusLabelMap = [
                            'pending' => 'Menunggu Review',
                            'review' => 'Sedang Direview',
                            'approved' => 'Sudah Disetujui',
                            'revision' => 'Perlu Revisi',
                            'rejected' => 'Ditolak',
                        ];

                        $statusBadgeMap = [
                            'pending' => 'bg-warning text-dark',
                            'review' => 'bg-info text-dark',
                            'approved' => 'bg-success',
                            'revision' => 'bg-warning text-dark',
                            'rejected' => 'bg-danger',
                        ];
                    @endphp

                    {{-- ============== MENU SIDANG SKRIPSI ============== --}}
                    @if ($skripsiReg && $skripsiReg->status !== 'revision')
                        @php
                            $label = $statusLabelMap[$skripsiReg->status] ?? $skripsiReg->status;
                            $badge = $statusBadgeMap[$skripsiReg->status] ?? 'bg-secondary';
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link menu-locked" href="#"
                                onclick="showLockedNotice('Sidang Skripsi', '{{ $label }}'); return false;">
                                <i class="bi bi-lock-fill"></i>
                                <span>Sidang Skripsi</span>
                                <span class="badge {{ $badge }} ms-2"
                                    style="font-size: 9px;">{{ $label }}</span>
                            </a>
                        </li>
                    @elseif ($skripsiReg && $skripsiReg->status === 'revision')
                        @php
                            $isGdrive =
                                $skripsiReg->dokumen->whereNotNull('link_url')->where('link_url', '!=', '')->count() >
                                0;
                            $editRoute = $isGdrive
                                ? route('mahasiswa.skripsi-gdrive.edit', $skripsiReg->id)
                                : route('mahasiswa.edit-skripsi', $skripsiReg->id);
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('mahasiswa.skripsi-gdrive.edit', 'mahasiswa.edit-skripsi') ? 'active' : '' }}"
                                href="{{ $editRoute }}">
                                <i class="bi bi-pencil-square"></i>
                                <span>Kirim Ulang Skripsi</span>
                                <span class="badge bg-warning text-dark ms-2" style="font-size: 9px;">Revisi</span>
                            </a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('mahasiswa.skripsi-gdrive*') ? 'active' : '' }}"
                                href="{{ route('mahasiswa.skripsi-gdrive.create') }}">
                                <i class="bi bi-file-earmark-text"></i>
                                <span>Sidang Skripsi</span>
                            </a>
                        </li>
                    @endif

                    {{-- ============== MENU UJIAN METODOLOGI ============== --}}
                    @if ($metodologiReg && $metodologiReg->status !== 'revision')
                        @php
                            $label = $statusLabelMap[$metodologiReg->status] ?? $metodologiReg->status;
                            $badge = $statusBadgeMap[$metodologiReg->status] ?? 'bg-secondary';
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link menu-locked" href="#"
                                onclick="showLockedNotice('Ujian Metodologi', '{{ $label }}'); return false;">
                                <i class="bi bi-lock-fill"></i>
                                <span>Ujian Metodologi</span>
                                <span class="badge {{ $badge }} ms-2"
                                    style="font-size: 9px;">{{ $label }}</span>
                            </a>
                        </li>
                    @elseif ($metodologiReg && $metodologiReg->status === 'revision')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('mahasiswa.daftar-metodologi*') ? 'active' : '' }}"
                                href="{{ route('mahasiswa.daftar-metodologi') }}">
                                <i class="bi bi-pencil-square"></i>
                                <span>Kirim Ulang Metodologi</span>
                                <span class="badge bg-warning text-dark ms-2" style="font-size: 9px;">Revisi</span>
                            </a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('mahasiswa.daftar-metodologi*') ? 'active' : '' }}"
                                href="{{ route('mahasiswa.daftar-metodologi') }}">
                                <i class="bi bi-book"></i>
                                <span>Ujian Metodologi</span>
                            </a>
                        </li>
                    @endif

                    {{-- Riwayat khusus mahasiswa --}}
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('mahasiswa.history') ? 'active' : '' }}"
                            href="{{ route('mahasiswa.history') }}">
                            <i class="bi bi-clock-history"></i>
                            <span>Riwayat Pendaftaran</span>
                        </a>
                    </li>

                    {{-- =============================== DOSEN =============================== --}}
                @elseif($userRole == 'dosen')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dosen.dashboard') ? 'active' : '' }}"
                            href="{{ route('dosen.dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dosen.penilaian*') ? 'active' : '' }}"
                            href="{{ route('dosen.penilaian.index') }}">
                            <i class="bi bi-clipboard-check"></i>
                            <span>Penilaian Sidang</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dosen.penilaian.jadwal') ? 'active' : '' }}"
                            href="{{ route('dosen.penilaian.jadwal') }}">
                            <i class="bi bi-calendar"></i>
                            <span>Jadwal Sidang</span>
                        </a>
                    </li>
                @endif

                {{-- Menu Notifikasi (semua role) --}}
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"
                        href="{{ route('notifications.index') }}">
                        <i class="bi bi-bell"></i>
                        <span>Notifikasi</span>
                        <span id="sidebarNotifBadge" class="badge bg-danger ms-auto" style="display:none;">0</span>
                    </a>
                </li>
            @endauth
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="menu-title">ACCOUNT</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#profileModal">
                    <i class="bi bi-person-circle"></i>
                    <span>Profil Saya</span>
                </a>
            </li>
            <li class="nav-item">
                <form method="POST" action="{{ route('logout') }}" id="logout-form-sidebar">
                    @csrf
                    <button type="submit" class="nav-link logout-btn w-100 text-start border-0 bg-transparent">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>

<!-- Modal Profil -->
<div class="modal fade" id="profileModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Profil Saya</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="bi bi-person-circle fs-1 text-primary"></i>
                </div>
                <table class="table table-borderless">
                    <tr>
                        <td width="30%"><strong>Nama</strong></td>
                        <td>: {{ Auth::user()->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td>: {{ Auth::user()->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Username</strong></td>
                        <td>: {{ Auth::user()->username ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Role</strong></td>
                        <td>: {{ ucfirst($userRole ?? '-') }}</td>
                    </tr>
                    @if (($userRole ?? null) == 'mahasiswa' && Auth::user()->mahasiswa)
                        <tr>
                            <td><strong>NPM</strong></td>
                            <td>: {{ Auth::user()->mahasiswa->npm ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Dosen Wali</strong></td>
                            <td>: {{ Auth::user()->mahasiswa->dosen_wali ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td><strong>IPK</strong></td>
                            <td>: {{ Auth::user()->mahasiswa->ipk ?? '-' }}</td>
                        </tr>
                    @elseif(($userRole ?? null) == 'dosen' && Auth::user()->dosen)
                        <tr>
                            <td><strong>NIK</strong></td>
                            <td>: {{ Auth::user()->dosen->nik ?? '-' }}</td>
                        </tr>
                    @endif
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
    .nav-link.menu-locked {
        opacity: 0.65;
        cursor: not-allowed;
        background-color: transparent !important;
    }

    .nav-link.menu-locked:hover {
        background-color: rgba(0, 0, 0, 0.03) !important;
        transform: none !important;
    }
</style>

<script>
    function showLockedNotice(menuName, statusLabel) {
        const messages = {
            'Menunggu Review': 'Anda sudah mendaftar dan sedang menunggu review. Tidak dapat mendaftar ulang pada periode yang sama.',
            'Sedang Direview': 'Pendaftaran Anda sedang direview oleh reviewer. Tidak dapat mendaftar ulang pada periode yang sama.',
            'Sudah Disetujui': 'Pendaftaran Anda sudah disetujui. Tidak dapat mendaftar ulang pada periode yang sama.',
            'Ditolak': 'Pendaftaran Anda ditolak. Silakan hubungi admin untuk mendaftar ulang.',
        };
        const msg = messages[statusLabel] || 'Anda sudah memiliki pendaftaran aktif pada periode ini.';

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: menuName + ' Terkunci',
                html: `<div class="text-start">
                    <p class="mb-2"><strong>Status:</strong> <span class="badge bg-secondary">${statusLabel}</span></p>
                    <p class="mb-0">${msg}</p>
                    <p class="mt-2 small text-muted">Lihat detail pendaftaran Anda di halaman Dashboard.</p>
                </div>`,
                confirmButtonColor: '#6366f1',
                confirmButtonText: 'Mengerti'
            });
        } else {
            alert(`${menuName}\nStatus: ${statusLabel}\n\n${msg}`);
        }
    }
</script>

@auth
    <script>
        (function() {
            const badge = document.getElementById('sidebarNotifBadge');
            if (!badge) return;

            function fetchUnread() {
                fetch('{{ route('notifications.unread-count') }}', {
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(r => r.json())
                    .then(d => {
                        if (d.count > 0) {
                            badge.textContent = d.count;
                            badge.style.display = 'inline-block';
                        } else {
                            badge.style.display = 'none';
                        }
                    })
                    .catch(() => {});
            }

            fetchUnread();
            setInterval(fetchUnread, 60000);
        })
        ();
    </script>
@endauth
