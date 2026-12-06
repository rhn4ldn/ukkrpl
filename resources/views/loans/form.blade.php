@extends('layouts.app')

@section('title', $loan ? 'Ubah Peminjaman' : 'Tambah Peminjaman')

@section('content')
    @php
        // Alat, jumlah, dan peminjam hanya bisa diubah selama peminjaman masih pending.
        $locked = $loan && $loan->status !== 'pending';
        // Peta stok tersedia untuk validasi instan di sisi klien.
        $toolStocks = $tools->mapWithKeys(fn ($tool) => [$tool->id => $tool->available_stock]);
        // Nilai awal untuk state Alpine (x-model menimpa value HTML).
        $initial = [
            'toolId' => (string) old('tool_id', $loan?->tool_id ?? ''),
            'quantity' => old('quantity', $loan?->quantity ?? 1),
            'loanDate' => old('loan_date', ($loan?->loan_date ?? today())->toDateString()),
            'dueDate' => old('due_date', ($loan?->due_date ?? today()->addDays(7))->toDateString()),
        ];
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
                    <form method="POST" action="{{ $loan ? route('loans.update', $loan) : route('loans.store') }}"
                        x-data="loanForm({ stocks: @js($toolStocks), locked: {{ $locked ? 'true' : 'false' }}, toolId: @js($initial['toolId']), quantity: @js($initial['quantity']), loanDate: @js($initial['loanDate']), dueDate: @js($initial['dueDate']) })"
                        x-on:submit="if (!canSubmit) $event.preventDefault()">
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
                                <select class="form-select" id="tool_id" name="tool_id" x-model="toolId" required @disabled($locked)>
                                    <option value="">Pilih Alat</option>
                                    @foreach ($tools as $tool)
                                        <option value="{{ $tool->id }}" @selected(old('tool_id', $loan?->tool_id) == $tool->id)>{{ $tool->name }} (tersedia {{ $tool->available_stock }})</option>
                                    @endforeach
                                </select>
                                <div class="form-text text-success" x-show="!locked && hasTool" x-cloak>
                                    Stok tersedia saat ini: <strong x-text="maxStock"></strong> unit.
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="quantity" class="form-label">Jumlah <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="quantity" name="quantity" min="1"
                                    x-model.number="quantity" :max="(!locked && hasTool) ? maxStock : null"
                                    value="{{ old('quantity', $loan?->quantity ?? 1) }}" required @disabled($locked)>
                                <div class="form-text text-danger" x-show="overStock" x-cloak>
                                    Jumlah melebihi stok tersedia (<span x-text="maxStock"></span> unit).
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="loan_date" class="form-label">Tanggal Peminjaman <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="loan_date" name="loan_date" required
                                    x-model="loanDate" value="{{ old('loan_date', ($loan?->loan_date ?? today())->toDateString()) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="due_date" class="form-label">Rencana Pengembalian <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="due_date" name="due_date" required
                                    x-model="dueDate" :min="loanDate || null"
                                    value="{{ old('due_date', ($loan?->due_date ?? today()->addDays(7))->toDateString()) }}">
                                <div class="form-text text-danger" x-show="dateInvalid" x-cloak>
                                    Tanggal kembali tidak boleh lebih awal dari tanggal peminjaman.
                                </div>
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

                        <button type="submit" class="btn btn-primary" :disabled="!canSubmit">Simpan</button>
                        <a href="{{ route('loans.index') }}" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
