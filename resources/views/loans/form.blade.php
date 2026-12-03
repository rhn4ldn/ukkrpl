@extends('layouts.app')

@section('title', $loan ? 'Ubah Peminjaman' : 'Tambah Peminjaman')

@section('content')
    @php
        // Alat, jumlah, dan peminjam hanya bisa diubah selama peminjaman masih pending.
        $locked = $loan && $loan->status !== 'pending';
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <a href="{{ route('loans.index') }}" class="btn btn-light">
                        <span class="material-icons-outlined" aria-hidden="true">arrow_back</span> Kembali
                    </a>
                </div>
                <h4 class="page-title">{{ $loan ? 'Ubah Peminjaman' : 'Tambah Peminjaman' }}</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $loan ? route('loans.update', $loan) : route('loans.store') }}">
                        @csrf
                        @if ($loan)
                            @method('PUT')
                        @endif

                        @if ($locked)
                            <div class="alert alert-info">
                                Status <x-status-badge :status="$loan->status" /> — peminjam, alat, dan jumlah tidak dapat diubah
                                agar stok tetap konsisten. Tanggal dan catatan masih dapat diubah.
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="user_id" class="form-label">Peminjam <span class="text-danger">*</span></label>
                            <select class="form-select" id="user_id" name="user_id" required @disabled($locked)>
                                <option value="">Pilih Peminjam</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" @selected(old('user_id', $loan?->user_id) == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="tool_id" class="form-label">Alat <span class="text-danger">*</span></label>
                                <select class="form-select" id="tool_id" name="tool_id" required @disabled($locked)>
                                    <option value="">Pilih Alat</option>
                                    @foreach ($tools as $tool)
                                        <option value="{{ $tool->id }}" @selected(old('tool_id', $loan?->tool_id) == $tool->id)>{{ $tool->name }} (tersedia {{ $tool->available_stock }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="quantity" class="form-label">Jumlah <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="quantity" name="quantity" min="1"
                                    value="{{ old('quantity', $loan?->quantity ?? 1) }}" required @disabled($locked)>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="loan_date" class="form-label">Tanggal Peminjaman <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="loan_date" name="loan_date" required
                                    value="{{ old('loan_date', ($loan?->loan_date ?? today())->toDateString()) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="due_date" class="form-label">Rencana Pengembalian <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="due_date" name="due_date" required
                                    value="{{ old('due_date', ($loan?->due_date ?? today()->addDays(7))->toDateString()) }}">
                            </div>
                        </div>

                        @unless ($loan)
                            <div class="mb-3">
                                <label for="status" class="form-label">Status Awal <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="pending" @selected(old('status') === 'pending')>Menunggu (pending)</option>
                                    <option value="approved" @selected(old('status') === 'approved')>Disetujui (stok langsung berkurang)</option>
                                    <option value="borrowed" @selected(old('status') === 'borrowed')>Dipinjam (stok langsung berkurang)</option>
                                </select>
                            </div>
                        @endunless

                        <div class="mb-3">
                            <label for="note" class="form-label">Catatan</label>
                            <textarea class="form-control" id="note" name="note" rows="2" maxlength="500">{{ old('note', $loan?->note) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="{{ route('loans.index') }}" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
