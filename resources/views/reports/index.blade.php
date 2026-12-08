@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <div class="row no-print">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <a href="{{ route('reports.pdf', $filters) }}" class="btn btn-primary">
                        <span class="material-icons-outlined" aria-hidden="true">print</span> Cetak Laporan
                    </a>
                </div>
                <h4 class="page-title">Laporan</h4>
            </div>
        </div>
    </div>

    {{-- FILTER --}}
    <div class="row no-print">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">Dari Tanggal Pinjam</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="{{ $filters['start_date'] }}">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">Sampai Tanggal Pinjam</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="{{ $filters['end_date'] }}">
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Semua Status</option>
                                @foreach (\App\Models\Loan::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">Tampilkan</button>
                            <a href="{{ route('reports.index') }}" class="btn btn-light">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">

                    <h4 class="header-title">Laporan Peminjaman &amp; Pengembalian ({{ $loans->count() }} data)</h4>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="text-muted table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Peminjam</th>
                                    <th>Nama Alat</th>
                                    <th>Kategori</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Rencana Kembali</th>
                                    <th>Tanggal Kembali</th>
                                    <th>Denda</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($loans as $loan)
                                    @php $return = $loan->loanReturn?->isConfirmed() ? $loan->loanReturn : null; @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $loan->user->name }}<br><small class="text-muted">{{ $loan->user->email }}</small></td>
                                        <td>{{ $loan->tool->name }}</td>
                                        <td>{{ $loan->tool->category->name }}</td>
                                        <td>{{ $loan->quantity }}</td>
                                        <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                                        <td>{{ $loan->due_date->format('d/m/Y') }}</td>
                                        <td>{{ $return ? $return->return_date->format('d/m/Y') : '-' }}</td>
                                        <td>{{ $return ? 'Rp ' . number_format($return->fine, 0, ',', '.') : '-' }}</td>
                                        <td>{{ $loan->statusLabel() }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="text-center text-muted">Tidak ada data untuk filter ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection
