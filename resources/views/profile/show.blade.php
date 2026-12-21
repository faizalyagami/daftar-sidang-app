@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }

        .profile-header .avatar-lg {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 44px;
            color: white;
            border: 3px solid rgba(255, 255, 255, 0.4);
            margin-right: 20px;
        }

        .profile-header h3 {
            margin: 0;
            font-weight: 700;
        }

        .role-pill {
            background: rgba(255, 255, 255, 0.25);
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 6px;
        }

        .profile-header .bg-decor {
            position: absolute;
            right: -20px;
            bottom: -30px;
            font-size: 200px;
            opacity: 0.08;
        }

        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .profile-card .card-title {
            font-size: 16px;
            font-weight: 600;
            color: #667eea;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px dashed #e9ecef;
            font-size: 14px;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-row .label {
            width: 40%;
            color: #6c757d;
            font-weight: 600;
        }

        .info-row .value {
            flex: 1;
            color: #2d3748;
            font-weight: 500;
        }

        .form-label-custom {
            font-weight: 600;
            color: #4a5568;
            font-size: 13px;
            margin-bottom: 5px;
        }
    </style>

    <div class="container-fluid px-4">
        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('success_password'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-shield-lock-fill me-2"></i>{{ session('success_password') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- HEADER --}}
        <div class="profile-header">
            <div class="d-flex align-items-center">
                <div class="avatar-lg">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div>
                    <h3>{{ $user->name }}</h3>
                    <div class="role-pill">
                        @if ($userRole === 'admin')
                            <i class="bi bi-shield-shaded"></i> Administrator
                        @elseif ($userRole === 'reviewer')
                            <i class="bi bi-star-fill"></i> Reviewer
                        @elseif ($userRole === 'mahasiswa')
                            <i class="bi bi-mortarboard-fill"></i> Mahasiswa
                        @elseif ($userRole === 'dosen')
                            <i class="bi bi-person-badge-fill"></i> Dosen
                        @else
                            <i class="bi bi-person"></i> {{ ucfirst($userRole) }}
                        @endif
                    </div>
                    <div class="mt-2 small opacity-75">
                        <i class="bi bi-envelope me-1"></i>{{ $user->email }}
                        @if ($user->username)
                            <span class="ms-3"><i class="bi bi-person me-1"></i>{{ $user->username }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <i class="bi bi-person-circle bg-decor"></i>
        </div>

        <div class="row">
            {{-- =============== FORM EDIT PROFIL =============== --}}
            <div class="col-lg-7">
                <div class="profile-card">
                    <div class="card-title">
                        <i class="bi bi-pencil-square"></i>
                        Informasi Akun
                    </div>

                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label-custom">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Username</label>
                            <input type="text" class="form-control" value="{{ $user->username ?? '-' }}" readonly
                                disabled>
                            <small class="text-muted">Username tidak dapat diubah</small>
                        </div>

                        {{-- Extra fields untuk mahasiswa --}}
                        @if ($userRole === 'mahasiswa' && $mahasiswa)
                            <hr class="my-4">
                            <div class="card-title" style="margin-bottom: 15px;">
                                <i class="bi bi-person-vcard"></i>
                                Informasi Pribadi (Dapat Diubah)
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label-custom">No. Handphone</label>
                                    <input type="text" name="no_hp"
                                        class="form-control @error('no_hp') is-invalid @enderror"
                                        value="{{ old('no_hp', $mahasiswa->no_hp) }}" placeholder="08xx-xxxx-xxxx">
                                    @error('no_hp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label-custom">Tempat Lahir</label>
                                    <input type="text" name="tempat_lahir"
                                        class="form-control @error('tempat_lahir') is-invalid @enderror"
                                        value="{{ old('tempat_lahir', $mahasiswa->tempat_lahir) }}">
                                    @error('tempat_lahir')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label-custom">Tanggal Lahir</label>
                                    <input type="date" name="tanggal_lahir"
                                        class="form-control @error('tanggal_lahir') is-invalid @enderror"
                                        value="{{ old('tanggal_lahir', $mahasiswa->tanggal_lahir?->format('Y-m-d')) }}">
                                    @error('tanggal_lahir')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- =============== INFO READ-ONLY =============== --}}
            <div class="col-lg-5">
                <div class="profile-card">
                    <div class="card-title">
                        <i class="bi bi-info-circle"></i>
                        Informasi {{ ucfirst($userRole) }}
                    </div>

                    @if ($userRole === 'mahasiswa' && $mahasiswa)
                        <div class="info-row">
                            <div class="label">NPM</div>
                            <div class="value">{{ $mahasiswa->npm ?? '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="label">Dosen Wali</div>
                            <div class="value">{{ $mahasiswa->dosen_wali ?? '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="label">IPK</div>
                            <div class="value">
                                {{ $mahasiswa->ipk ? number_format($mahasiswa->ipk, 3) : '-' }}
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="label">No. HP</div>
                            <div class="value">{{ $mahasiswa->no_hp ?? '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="label">Tempat / Tgl Lahir</div>
                            <div class="value">
                                {{ $mahasiswa->tempat_lahir ?? '-' }}
                                @if ($mahasiswa->tanggal_lahir)
                                    , {{ $mahasiswa->tanggal_lahir->format('d/m/Y') }}
                                @endif
                            </div>
                        </div>
                    @elseif ($userRole === 'dosen' && $dosen)
                        <div class="info-row">
                            <div class="label">NIK</div>
                            <div class="value">{{ $dosen->nik ?? '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="label">Nama</div>
                            <div class="value">{{ $dosen->name }}</div>
                        </div>
                        <div class="info-row">
                            <div class="label">Status</div>
                            <div class="value">
                                @if ($dosen->is_active)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </div>
                        </div>
                    @elseif ($userRole === 'admin' || $userRole === 'reviewer')
                        <div class="info-row">
                            <div class="label">Role</div>
                            <div class="value">
                                <span class="badge bg-primary">{{ ucfirst($userRole) }}</span>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="label">Bergabung</div>
                            <div class="value">{{ $user->created_at?->format('d F Y') ?? '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="label">Status Akun</div>
                            <div class="value">
                                @if ($user->is_default_password)
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-exclamation-triangle"></i> Password Default
                                    </span>
                                @else
                                    <span class="badge bg-success">Aman</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="alert alert-info mt-3 mb-0 small">
                        <i class="bi bi-info-circle me-1"></i>
                        Data yang bertanda <strong>read-only</strong> diambil dari sistem SIAKAD/HR.
                        Hubungi admin jika ada data yang salah.
                    </div>
                </div>

                {{-- =============== UBAH PASSWORD =============== --}}
                <div class="profile-card">
                    <div class="card-title">
                        <i class="bi bi-shield-lock"></i>
                        Ubah Password
                    </div>

                    <form action="{{ route('profile.change-password') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label-custom">Password Lama <span class="text-danger">*</span></label>
                            <input type="password" name="current_password"
                                class="form-control @error('current_password') is-invalid @enderror"
                                placeholder="Masukkan password saat ini" required>
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Password Baru <span class="text-danger">*</span></label>
                            <input type="password" name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Minimal 6 karakter" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Konfirmasi Password Baru <span
                                    class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control"
                                placeholder="Ulangi password baru" required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-key me-1"></i> Ubah Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
