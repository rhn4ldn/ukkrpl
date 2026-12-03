@extends('layouts.app')

@section('title', $loanReturn ? 'Ubah Pengembalian' : 'Tambah Pengembalian')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <a href="{{ route('returns.index') }}" class="btn btn-light">
                        <span class="material-icons-outlined" aria-hidden="true">arrow_back</span> Kembali
                    </a>
                </div>
                <h4 class="page-title">{{ $loanReturn ? 'Ubah Pengembalian' : 'Tambah Pengembalian' }}</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ $loanReturn ? route('returns.update', $loanReturn) : route('returns.store') }}">
                        @csrf
                        @if ($loanReturn)
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label for="loan_id" class="form-label">Peminjaman <span class="text-danger">*</span></label>
                            @if ($loanReturn)
                                <input type="text" class="form-control" disabled
                                    value="#{{ $loanReturn->loan->id }} - {{ $loanReturn->loan->tool->name }} x{{ $loanReturn->loan->quantity }} ({{ $loanReturn->loan->user->name }})">
                            @else
                                <select class="form-select" id="loan_id" name="loan_id" required>
                                    <option value="">Pilih Peminjaman yang Belum Dikembalikan</option>
                                    @foreach ($loans as $loan)
                                        <option value="{{ $loan->id }}" @selected(old('loan_id') == $loan->id)>
                                            #{{ $loan->id }} - {{ $loan->tool->name }} x{{ $loan->quantity }} ({{ $loan->user->name }}, kembali {{ $loan->due_date->format('d/m/Y') }})
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="return_date" class="form-label">Tanggal Pengembalian <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="return_date" name="return_date" required
                                    value="{{ old('return_date', ($loanReturn?->return_date ?? today())->toDateString()) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="condition" class="form-label">Kondisi Alat <span class="text-danger">*</span></label>
                                <select class="form-select" id="condition" name="condition" required>
                                    @foreach (\App\Models\Tool::CONDITIONS as $value => $label)
                                        <option value="{{ $value }}" @selected(old('condition', $loanReturn?->condition ?? 'baik') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="fine" class="form-label">Denda (Rp)</label>
                            <input type="number" class="form-control" id="fine" name="fine" min="0"
                                value="{{ old('fine', $loanReturn?->fine) }}" @required($loanReturn)>
                            <div class="form-text">
                                @unless ($loanReturn)
                                    Kosongkan agar dihitung otomatis (Rp {{ number_format(\App\Models\LoanReturn::FINE_PER_DAY, 0, ',', '.') }} per hari terlambat).
                                @endunless
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="note" class="form-label">Catatan</label>
                            <textarea class="form-control" id="note" name="note" rows="2" maxlength="500">{{ old('note', $loanReturn?->note) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="{{ route('returns.index') }}" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
