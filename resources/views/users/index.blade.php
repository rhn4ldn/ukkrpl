@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"
                        data-reset data-title="Tambah Pengguna" data-method="POST"
                        data-action="{{ route('users.store') }}" data-password-required="1">
                        <span class="material-icons-outlined" aria-hidden="true">add</span> Tambah Pengguna
                    </button>
                </div>
                <h4 class="page-title">Pengguna</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="header-title">Data Pengguna</h4>

                    <div class="table-responsive">
                        <table class="table table-borderless table-centered align-middle table-nowrap mb-0 datatable">
                            <thead class="text-muted table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>No. HP</th>
                                    <th>Role</th>
                                    <th class="text-center no-sort">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $user->name }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->phone ?? '-' }}</td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary text-capitalize">{{ $user->role }}</span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                                                data-bs-target="#userModal" data-title="Ubah Pengguna" data-method="PUT"
                                                data-action="{{ route('users.update', $user) }}"
                                                data-fill="{{ json_encode(['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role, 'password' => '']) }}">
                                                <span class="material-icons-outlined" aria-hidden="true">edit</span>
                                            </button>
                                            @if ($user->id !== auth()->id())
                                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                                    data-bs-target="#deleteModal"
                                                    data-action="{{ route('users.destroy', $user) }}"
                                                    data-fill="{{ json_encode(['name' => $user->name]) }}">
                                                    <span class="material-icons-outlined" aria-hidden="true">delete_outline</span>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH / UBAH --}}
    <div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true"
        x-data="modalForm">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalLabel">Tambah Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form method="POST" action="{{ route('users.store') }}">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" data-toggle-method disabled>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="user-name" class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="user-name" name="name" maxlength="255" required>
                        </div>
                        <div class="mb-3">
                            <label for="user-email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="user-email" name="email" maxlength="255" required>
                        </div>
                        <div class="mb-3">
                            <label for="user-phone" class="form-label">No. HP</label>
                            <input type="text" class="form-control" id="user-phone" name="phone" maxlength="20">
                        </div>
                        <div class="mb-3">
                            <label for="user-role" class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="user-role" name="role" required>
                                @foreach (\App\Models\User::ROLES as $role)
                                    <option value="{{ $role }}" @selected($role === 'peminjam')>{{ ucfirst($role) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="user-password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="user-password" name="password" minlength="6"
                                autocomplete="new-password">
                            <div class="form-text">Wajib diisi untuk pengguna baru. Kosongkan jika tidak ingin mengubah password.</div>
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
@endsection
