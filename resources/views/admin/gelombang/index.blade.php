@extends('layouts.app')
@section('title', 'Master Gelombang')

@section('content')
    <div class="container-fluid">
        <div class="card border-0 shadow-sm">
            <div class="card-header-custom d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-layers me-2"></i>Master Gelombang (Term)</h5>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-plus-circle"></i> Tambah Gelombang
                </button>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Periode Akademik</th>
                                <th>Nama Gelombang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($gelombangs as $index => $g)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $g->academicPeriod->name ?? '-' }}</td>
                                    <td class="fw-bold">{{ $g->name }}</td>
                                    <td>
                                        @if ($g->is_active)
                                            <span class="badge bg-success">Aktif (Buka)</span>
                                        @else
                                            <span class="badge bg-danger">Tutup</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal"
                                            data-bs-target="#editModal{{ $g->id }}">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </button>

                                        <form action="{{ route('admin.gelombang.toggle-active', $g->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            <button type="submit"
                                                class="btn btn-sm {{ $g->is_active ? 'btn-warning' : 'btn-success' }}"
                                                title="Buka/Tutup">
                                                <i class="bi bi-power"></i> {{ $g->is_active ? 'Tutup' : 'Buka' }}
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.gelombang.destroy', $g->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-danger"
                                                onclick="return confirm('Yakin ingin menghapus gelombang ini?')">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Modal Edit -->
                                <div class="modal fade" id="editModal{{ $g->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form action="{{ route('admin.gelombang.update', $g->id) }}" method="POST"
                                            class="modal-content">
                                            @csrf @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Gelombang</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label>Periode Akademik</label>
                                                    <select name="academic_period_id" class="form-select" required>
                                                        @foreach ($periods as $p)
                                                            <option value="{{ $p->id }}"
                                                                {{ $g->academic_period_id == $p->id ? 'selected' : '' }}>
                                                                {{ $p->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Nama Gelombang</label>
                                                    <input type="text" name="name" class="form-control"
                                                        value="{{ $g->name }}" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data gelombang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('admin.gelombang.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Gelombang Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Periode Akademik</label>
                        <select name="academic_period_id" class="form-select" required>
                            <option value="">-- Pilih Periode --</option>
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Nama Gelombang (Cth: Term 1, Term 2)</label>
                        <input type="text" name="name" class="form-control" placeholder="Masukkan nama gelombang"
                            required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
