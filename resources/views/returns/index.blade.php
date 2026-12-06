@extends('layouts.app')

@section('title', 'Data Pengembalian')

@section('content')
    @php
        $role = auth()->user()->role;
        $isAdmin = $role === 'admin';
        $isPeminjam = $role === 'peminjam';
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                @if ($isAdmin)
                    <div class="page-title-right">
                        <a href="{{ route('returns.create') }}" class="btn btn-primary">
                            <span class="material-icons-outlined" aria-hidden="true">add</span> Tambah Pengembalian
                        </a>
                    </div>
                @endif
                <h4 class="page-title">{{ $isPeminjam ? 'Pengembalian Saya' : 'Data Pengembalian' }}</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="header-title">{{ $isPeminjam ? 'Riwayat Pengembalian' : 'Pantauan Pengembalian' }}</h4>

                    <div class="table-responsive">
                        <table class="table table-borderless table-centered align-middle table-nowrap mb-0 datatable">
                            <thead class="text-muted table-light">
                                <tr>
                                    <th>No</th>
                                    @unless ($isPeminjam)
                                        <th>Peminjam</th>
                                    @endunless
                                    <th>Alat</th>
                                    <th>Rencana Kembali</th>
                                    <th>Tanggal Kembali</th>
                                    <th>Kondisi</th>
                                    <th>Denda</th>
                                    <th>Status</th>
                                    @unless ($isPeminjam)
                                        <th class="text-center no-sort">Aksi</th>
                                    @endunless
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($returns as $return)
                                    @php $loan = $return->loan; @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        @unless ($isPeminjam)
                                            <td>{{ $loan->user->name }}</td>
                                        @endunless
                                        <td>{{ $loan->tool->name }} ({{ $loan->quantity }})</td>
                                        <td>{{ $loan->due_date->format('d/m/Y') }}</td>
                                        <td>{{ $return->return_date->format('d/m/Y') }}</td>
                                        <td>{{ $return->conditionLabel() }}</td>
                                        <td>{{ $return->isConfirmed() ? 'Rp ' . number_format($return->fine, 0, ',', '.') : '-' }}</td>
                                        <td><x-status-badge :status="$return->status" /></td>
                                        @unless ($isPeminjam)
                                            <td class="text-center">
                                                @if (! $return->isConfirmed())
                                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal"
                                                        data-bs-target="#confirmModal"
                                                        data-action="{{ route('returns.confirm', $return) }}"
                                                        data-fill="{{ json_encode([
                                                            'name' => $loan->tool->name . ' - ' . $loan->user->name,
                                                            'return_date' => $return->return_date->toDateString(),
                                                            'condition' => $return->condition,
                                                            'note' => $return->note,
                                                        ]) }}">
                                                        Konfirmasi
                                                    </button>
                                                @endif

                                                @if ($isAdmin)
                                                    <a href="{{ route('returns.edit', $return) }}" class="btn btn-sm btn-warning">
                                                        <span class="material-icons-outlined" aria-hidden="true">edit</span>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                                        data-bs-target="#deleteModal" data-action="{{ route('returns.destroy', $return) }}"
                                                        data-fill="{{ json_encode(['name' => 'pengembalian ' . $loan->tool->name . ' oleh ' . $loan->user->name]) }}">
                                                        <span class="material-icons-outlined" aria-hidden="true">delete_outline</span>
                                                    </button>
                                                @endif
                                            </td>
                                        @endunless
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI PENGEMBALIAN (admin & petugas) --}}
    @unless ($isPeminjam)
        <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true"
            x-data="modalForm">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmModalLabel">Konfirmasi Pengembalian</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST">
                        @csrf
                        <div class="modal-body">
                            <p>Konfirmasi alat <strong data-fill-text="name"></strong> sudah diterima?</p>

                            <div class="mb-3">
                                <label for="confirm-date" class="form-label">Tanggal Pengembalian <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="confirm-date" name="return_date"
                                    max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm-condition" class="form-label">Kondisi Alat <span class="text-danger">*</span></label>
                                <select class="form-select" id="confirm-condition" name="condition" required>
                                    @foreach (\App\Models\Tool::CONDITIONS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="confirm-note" class="form-label">Catatan</label>
                                <textarea class="form-control" id="confirm-note" name="note" rows="2" maxlength="500"></textarea>
                            </div>
                            <div class="form-text">
                                Denda keterlambatan dihitung otomatis: Rp {{ number_format(\App\Models\LoanReturn::FINE_PER_DAY, 0, ',', '.') }} per hari.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success">Konfirmasi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endunless
@endsection
