@extends('layouts.app')

@section('title', 'Data Peminjaman')

@section('content')
    @php
        $role = auth()->user()->role;
        $isAdmin = $role === 'admin';
        $isPeminjam = $role === 'peminjam';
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

    {{-- Tabel reaktif: setujui / tolak / serahkan tanpa reload (Livewire) --}}
    <livewire:loans-table />

    {{-- MODAL PENGAJUAN PEMINJAMAN & PENGEMBALIAN (peminjam) --}}
    @if ($isPeminjam)
        @include('partials.loan-request-modal', ['requestTools' => $tools])

        <div class="modal fade" id="returnRequestModal" tabindex="-1" aria-labelledby="returnRequestModalLabel" aria-hidden="true"
            x-data="modalForm">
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
