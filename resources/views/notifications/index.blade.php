@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="container-fluid px-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header-custom d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-bell me-2"></i>Notifikasi
                    @if ($unreadCount > 0)
                        <span class="badge bg-danger ms-2">{{ $unreadCount }} belum dibaca</span>
                    @endif
                </h5>
                <div class="d-flex gap-2">
                    <a href="{{ route('notifications.index') }}"
                        class="btn btn-sm {{ !request('filter') ? 'btn-primary' : 'btn-outline-primary' }}">
                        Semua
                    </a>
                    <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                        class="btn btn-sm {{ request('filter') === 'unread' ? 'btn-primary' : 'btn-outline-primary' }}">
                        Belum Dibaca
                    </a>
                    @if ($unreadCount > 0)
                        <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-check2-all"></i> Tandai Semua
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card-body p-0">
                @if (session('success'))
                    <div class="alert alert-success m-3 mb-0">{{ session('success') }}</div>
                @endif

                @forelse ($notifications as $notif)
                    <div class="border-bottom p-3 {{ !$notif->is_read ? 'bg-light' : '' }}">
                        <div class="d-flex align-items-start">
                            <div class="me-3">
                                @php
                                    $iconMap = [
                                        'pendaftaran_skripsi' => 'bi-file-earmark-text text-primary',
                                        'pendaftaran_metodologi' => 'bi-book text-primary',
                                        'pendaftaran_skripsi_baru' => 'bi-file-earmark-plus text-info',
                                        'pendaftaran_metodologi_baru' => 'bi-book-half text-info',
                                        'tugas_review' => 'bi-clipboard-check text-warning',
                                        'sedang_direview' => 'bi-eye text-info',
                                        'approved' => 'bi-check-circle text-success',
                                        'revision' => 'bi-exclamation-triangle text-warning',
                                        'rejected' => 'bi-x-circle text-danger',
                                        'revisi_dikirim' => 'bi-upload text-primary',
                                    ];
                                    $icon = $iconMap[$notif->type] ?? 'bi-bell text-secondary';
                                @endphp
                                <i class="bi {{ $icon }} fs-3"></i>
                            </div>

                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <strong class="{{ !$notif->is_read ? 'text-dark' : 'text-muted' }}">
                                        {{ $notif->title }}
                                        @if (!$notif->is_read)
                                            <span class="badge bg-danger ms-1" style="font-size: 9px;">Baru</span>
                                        @endif
                                    </strong>
                                    <small class="text-muted">
                                        {{ $notif->created_at->diffForHumans() }}
                                    </small>
                                </div>
                                <p class="mb-2 text-secondary small">{{ $notif->message }}</p>

                                <div class="d-flex gap-2">
                                    @if ($notif->link)
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            onclick="openNotif({{ $notif->id }}, '{{ $notif->link }}')">
                                            <i class="bi bi-box-arrow-up-right"></i> Buka
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                            onclick="markReadOnly({{ $notif->id }})">
                                            <i class="bi bi-check"></i> Tandai Dibaca
                                        </button>
                                    @endif

                                    @if (!$notif->is_read)
                                        <button type="button" class="btn btn-sm btn-outline-success"
                                            onclick="markReadOnly({{ $notif->id }})">
                                            <i class="bi bi-check2"></i> Tandai Dibaca
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bell-slash fs-1"></i>
                        <p class="mt-2 mb-0">Tidak ada notifikasi.</p>
                    </div>
                @endforelse
            </div>

            @if ($notifications->hasPages())
                <div class="card-footer">
                    {{ $notifications->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const csrfToken = '{{ csrf_token() }}';

        function openNotif(id, link) {
            fetch(`/notifications/${id}/read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(() => {
                    window.location.href = link;
                })
                .catch(() => {
                    window.location.href = link;
                });
        }

        function markReadOnly(id) {
            fetch(`/notifications/${id}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            }).then(() => location.reload());
        }
    </script>
@endpush
