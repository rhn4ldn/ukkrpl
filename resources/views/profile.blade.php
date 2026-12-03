@extends('layouts.app')

@section('title', 'Profil')

@section('content')

    <div class="container-fluid">

        <div class="py-2 d-flex align-items-sm-center flex-sm-row flex-column">
            <div class="flex-grow-1">
                <h4 class="fs-18 fw-semibold m-0" style="color: #3D0000;">Profile</h4>
            </div>
        </div>

        <div class="row">
            <div class="col-12">

                <div class="card profile-header-card overflow-hidden">

                    <div class="profile-banner">
                        
                    </div>

                    <div class="card-body profile-header-body">

                        <div class="d-flex align-items-center">

                            <div class="position-relative me-4 profile-avatar-wrapper">

                                @if ($user->profile_photo)
                                    <img src="{{ asset('storage/' . $user->profile_photo) }}" alt="Profile Photo"
                                        class="rounded-circle img-fluid img-thumbnail profile-avatar">
                                @else
                                    <div
                                        class="rounded-circle img-thumbnail bg-primary-subtle d-flex align-items-center justify-content-center profile-avatar">
                                        <span class="material-icons-outlined fs-40 text-primary" aria-hidden="true">person_outline</span>
                                    </div>
                                @endif

                                <button type="button"
                                    class="position-absolute top-0 start-0 rounded-circle border border-white bg-primary d-flex align-items-center justify-content-center p-0 profile-camera-button"
                                    aria-label="Ubah foto profil" title="Ubah foto profil" data-bs-toggle="modal"
                                    data-bs-target="#modalFotoProfile">
                                    <span class="material-icons-outlined text-white fs-16" aria-hidden="true">photo_camera</span>
                                </button>

                            </div>

                            <div class="flex-grow-1">

                                <h4 class="mb-1 text-dark fs-20 fw-semibold">
                                    {{ $user->name }}
                                </h4>

                                <p class="my-1 text-muted fs-16">
                                    {{ ucfirst($user->role) }}
                                </p>

                                <span class="fs-15 text-muted">
                                    <span class="material-icons-outlined me-2 align-middle" aria-hidden="true">mail_outline</span>
                                    {{ $user->email }}
                                </span>

                                @if ($user->profile_photo)
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                            data-bs-target="#modalHapusFotoProfile">
                                            <span class="material-icons-outlined me-1" aria-hidden="true">delete_outline</span>
                                            Hapus Foto
                                        </button>
                                    </div>
                                @endif

                            </div>

                        </div>

                    </div>

                </div>

            </div>
        </div>

        <div class="card">
            <div class="card-body">

                <div class="row g-4">

                    <div class="col-lg-6">

                        <div class="card border shadow-none mb-0">
                            <div class="card-body">

                                <h5 class="mb-4">
                                    Informasi Pribadi
                                </h5>

                                <form action="{{ route('profile.update') }}" method="POST">

                                    @csrf
                                    @method('PUT')

                                    <div class="mb-3">
                                        <label for="name" class="form-label">Nama</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                            value="{{ old('name', $user->name) }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="email" class="form-label">
                                            Email
                                        </label>

                                        <input type="email" class="form-control" id="email" name="email"
                                            value="{{ old('email', $user->email) }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="phone" class="form-label">No. HP</label>
                                        <input type="text" class="form-control" id="phone" name="phone" maxlength="20"
                                            value="{{ old('phone', $user->phone) }}">
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        Simpan Perubahan
                                    </button>

                                </form>

                            </div>
                        </div>

                    </div>

                    <div class="col-lg-6">

                        <div class="card border shadow-none mb-0">
                            <div class="card-body">

                                <h5 class="mb-4">
                                    Ubah Password
                                </h5>

                                <form action="{{ route('profile.password.update') }}" method="POST">

                                    @csrf
                                    @method('PUT')

                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">
                                            Password Saat Ini
                                        </label>

                                        <input type="password" class="form-control" id="current_password"
                                            name="current_password" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="password" class="form-label">
                                            Password Baru
                                        </label>

                                        <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="password_confirmation" class="form-label">
                                            Konfirmasi Password Baru
                                        </label>

                                        <input type="password" class="form-control" id="password_confirmation"
                                            name="password_confirmation" required>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        Ubah Password
                                    </button>

                                </form>

                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
                    <h5 class="card-title text-black mb-0">
                        Aktivitas Terbaru
                    </h5>
                    @if ($user->role === 'admin')
                        <a href="{{ route('activity-logs') }}" class="btn btn-sm btn-outline-primary">
                            Semua Log
                        </a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th style="width:160px;">Waktu</th>
                                <th>Modul</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentActivities as $log)
                                <tr>
                                    <td class="text-muted">
                                        {{ $log->created_at ? $log->created_at->format('d/m/Y') : '-' }}
                                        <br>
                                        <small>{{ $log->created_at ? $log->created_at->format('H:i:s') : '' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-secondary">{{ $log->module }}</span>
                                    </td>
                                    <td class="text-muted">{{ $log->description }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        Belum ada aktivitas.
                                    </td>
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

    <div class="modal fade" id="modalFotoProfile" tabindex="-1" aria-labelledby="modalFotoProfileLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('profile.photo.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="modal-header">
                        <h5 class="modal-title" id="modalFotoProfileLabel">Ubah Foto Profil</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="profile_photo" class="form-label">Pilih Foto</label>
                            <input type="file" class="form-control" id="profile_photo" name="profile_photo"
                                accept=".jpg,.jpeg,.png,.webp" required>
                            <div class="form-text">
                                Format yang diizinkan: JPG, JPEG, PNG, WEBP. Ukuran maksimal 2 MB.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalHapusFotoProfile" tabindex="-1" aria-labelledby="modalHapusFotoProfileLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('profile.photo.delete') }}" method="POST">
                    @csrf
                    @method('DELETE')

                    <div class="modal-header">
                        <h5 class="modal-title" id="modalHapusFotoProfileLabel">Hapus Foto Profil</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        Apakah anda yakin ingin menghapus foto profil?
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </div>

                </form>
            </div>
        </div>
    </div>

@endsection
