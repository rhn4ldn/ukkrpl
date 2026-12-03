@extends('layouts.app')

@section('title', 'Data Peminjaman')

@section('content')
    @php
        $role = auth()->user()->role;
        $isAdmin = $role === 'admin';
        $isPeminjam = $role === 'peminjam';
        $canProcess = $role !== 'peminjam'; // admin & petugas
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    @if ($isPeminjam)
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#loanRequestModal">
                            <span class="material-icons-outlined" aria-hidden="true">add</span> Ajukan Peminjaman
                        </button>
                    @elseif ($isAdmin)
                        <a href="{{ route('loans.create') }}" class="btn btn-primary">
                            <span class="material-icons-outlined" aria-hidden="true">add</span> Tambah Peminjaman
                        </a>
                    @endif
                </div>
                <h4 class="page-title">{{ $isPeminjam ? 'Peminjaman Saya' : 'Data Peminjaman' }}</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h4 class="header-title mb-0">{{ $isPeminjam ? 'Status Pengajuan & Riwayat Peminjaman' : 'Pengajuan & Data Peminjaman' }}</h4>

                        <form method="GET" action="{{ route('loans.index') }}">
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                @foreach (\App\Models\Loan::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-borderless table-centered align-middle table-nowrap mb-0 datatable">
                            <thead class="text-muted table-light">
                                <tr>
                                    <th>No</th>
                                    @unless ($isPeminjam)
                                        <th>Peminjam</th>
                                    @endunless
                                    <th>Alat</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Rencana Kembali</th>
                                    <th>Tanggal Kembali</th>
                                    <th>Status</th>
                                    <th class="text-center no-sort">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($loans as $loan)
                                    @php $return = $loan->loanReturn; @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        @unless ($isPeminjam)
                                            <td>{{ $loan->user->name }}</td>
                                        @endunless
                                        <td>{{ $loan->tool->name }}</td>
                                        <td>{{ $loan->quantity }}</td>
                                        <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                                        <td>
                                            @if ($loan->isOverdue())
                                                <span class="badge bg-danger-subtle text-danger">{{ $loan->due_date->format('d/m/Y') }}</span>
                                            @else
                                                {{ $loan->due_date->format('d/m/Y') }}
                                            @endif
                                        </td>
                                        <td>{{ $return?->isConfirmed() ? $return->return_date->format('d/m/Y') : '-' }}</td>
                                        <td>
                                            <x-status-badge :status="$loan->status" />
                                            @if ($return && ! $return->isConfirmed())
                                                <br><small class="text-muted">Pengembalian diajukan</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="alton-actions">
                                                {{-- Admin & petugas: memproses pengajuan --}}
                                                @if ($canProcess && $loan->status === 'pending')
                                                    <form action="{{ route('loans.approve', $loan) }}" method="POST" class="d-inline-flex m-0">
                                                        @csrf
                                                        <button type="submit" class="alton-action alton-action--primary">Setujui</button>
                                                    </form>
                                                    <button type="button" class="alton-action alton-action--danger" data-bs-toggle="modal"
                                                        data-bs-target="#rejectModal" data-action="{{ route('loans.reject', $loan) }}"
                                                        data-reset data-fill="{{ json_encode(['name' => $loan->tool->name . ' - ' . $loan->user->name]) }}">
                                                        Tolak
                                                    </button>
                                                @endif

                                                @if ($canProcess && $loan->status === 'approved')
                                                    <form action="{{ route('loans.handover', $loan) }}" method="POST" class="d-inline-flex m-0">
                                                        @csrf
                                                        <button type="submit" class="alton-action alton-action--dark">Serahkan Alat</button>
                                                    </form>
                                                @endif

                                                {{-- Peminjam: mengajukan pengembalian --}}
                                                @if ($isPeminjam && $loan->status === 'borrowed' && ! $return)
                                                    <button type="button" class="alton-action alton-action--primary" data-bs-toggle="modal"
                                                        data-bs-target="#returnRequestModal" data-reset
                                                        data-fill="{{ json_encode(['loan_id' => $loan->id, 'name' => $loan->tool->name]) }}">
                                                        Kembalikan
                                                    </button>
                                                @endif

                                                {{-- Admin: ubah & hapus --}}
                                                @if ($isAdmin)
                                                    <a href="{{ route('loans.edit', $loan) }}" class="alton-action alton-action--icon"
                                                        aria-label="Ubah peminjaman" title="Ubah">
                                                        <span class="material-icons-outlined" aria-hidden="true">edit</span>
                                                    </a>
                                                    <button type="button" class="alton-action alton-action--icon alton-action--danger"
                                                        data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                        data-action="{{ route('loans.destroy', $loan) }}"
                                                        aria-label="Hapus peminjaman" title="Hapus"
                                                        data-fill="{{ json_encode(['name' => 'peminjaman ' . $loan->tool->name . ' oleh ' . $loan->user->name]) }}">
                                                        <span class="material-icons-outlined" aria-hidden="true">delete_outline</span>
                                                    </button>
                                                @endif
                                            </div>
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

    {{-- MODAL TOLAK (admin & petugas) --}}
    @if ($canProcess)
        <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="rejectModalLabel">Tolak Pengajuan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST">
                        @csrf
                        <div class="modal-body">
                            <p>Tolak pengajuan <strong data-fill-text="name"></strong>?</p>
                            <label for="reject-note" class="form-label">Alasan (opsional)</label>
                            <textarea class="form-control" id="reject-note" name="note" rows="2" maxlength="500"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Tolak</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL PENGAJUAN PEMINJAMAN & PENGEMBALIAN (peminjam) --}}
    @if ($isPeminjam)
        @include('partials.loan-request-modal', ['requestTools' => $tools])

        <div class="modal fade" id="returnRequestModal" tabindex="-1" aria-labelledby="returnRequestModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="returnRequestModalLabel">Ajukan Pengembalian</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="{{ route('returns.store') }}">
                        @csrf
                        <input type="hidden" name="loan_id">
                        <div class="modal-body">
                            <p>Kembalikan alat <strong data-fill-text="name"></strong>?</p>

                            <div class="mb-3">
                                <label for="return-condition" class="form-label">Kondisi Alat <span class="text-danger">*</span></label>
                                <select class="form-select" id="return-condition" name="condition" required>
                                    @foreach (\App\Models\Tool::CONDITIONS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="return-note" class="form-label">Catatan</label>
                                <textarea class="form-control" id="return-note" name="note" rows="2" maxlength="500"></textarea>
                            </div>
                            <div class="form-text">Petugas akan mengonfirmasi pengembalian setelah alat diterima.</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Ajukan Pengembalian</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
