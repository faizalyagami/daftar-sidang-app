@extends('layouts.app')
@section('title', 'Aspek Penilaian Skripsi')

@section('content')
    <div class="container-fluid">
        <div class="card border-0 shadow-sm">
            <div class="card-header-custom d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-check me-2"></i>Master Aspek Penilaian</h5>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-plus-circle"></i> Tambah Aspek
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
                                <th>Kategori</th>
                                <th>Nama Aspek</th>
                                <th>Bobot</th>
                                <th>Urutan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($aspeks as $a)
                                <tr>
                                    <td>{{ $a->kategori }}</td>
                                    <td class="fw-bold">{{ $a->nama_aspek }}</td>
                                    <td>{{ $a->bobot }}</td>
                                    <td>{{ $a->urutan }}</td>
                                    <td>
                                        @if ($a->is_active)
                                            <span class="badge bg-success">Aktif</span>
                                        @else
                                            <span class="badge bg-danger">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal"
                                            data-bs-target="#editModal{{ $a->id }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form action="{{ route('admin.aspek-penilaian.destroy', $a->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-danger" onclick="return confirm('Hapus aspek?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>

                                        <!-- Modal Edit -->
                                        <div class="modal fade" id="editModal{{ $a->id }}" tabindex="-1">
                                            <div class="modal-dialog">
                                                <form action="{{ route('admin.aspek-penilaian.update', $a->id) }}"
                                                    method="POST" class="modal-content">
                                                    @csrf @method('PUT')
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Edit Aspek</h5>
                                                        <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label>Kategori</label>
                                                            <select name="kategori" class="form-select" required>
                                                                <option value="Skripsi"
                                                                    {{ $a->kategori == 'Skripsi' ? 'selected' : '' }}>
                                                                    Skripsi</option>
                                                                <option value="Presentasi"
                                                                    {{ $a->kategori == 'Presentasi' ? 'selected' : '' }}>
                                                                    Presentasi</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label>Nama Aspek</label>
                                                            <input type="text" name="nama_aspek" class="form-control"
                                                                value="{{ $a->nama_aspek }}" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label>Bobot</label>
                                                            <input type="number" name="bobot" class="form-control"
                                                                value="{{ $a->bobot }}" min="1" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label>Urutan</label>
                                                            <input type="number" name="urutan" class="form-control"
                                                                value="{{ $a->urutan }}">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label>Status</label>
                                                            <select name="is_active" class="form-select">
                                                                <option value="1"
                                                                    {{ $a->is_active ? 'selected' : '' }}>Aktif</option>
                                                                <option value="0"
                                                                    {{ !$a->is_active ? 'selected' : '' }}>Nonaktif
                                                                </option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="submit" class="btn btn-primary">Simpan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Belum ada aspek penilaian.</td>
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
            <form action="{{ route('admin.aspek-penilaian.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Aspek</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <option value="Skripsi">Skripsi</option>
                            <option value="Presentasi">Presentasi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Nama Aspek</label>
                        <input type="text" name="nama_aspek" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Bobot</label>
                        <input type="number" name="bobot" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label>Urutan</label>
                        <input type="number" name="urutan" class="form-control" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
