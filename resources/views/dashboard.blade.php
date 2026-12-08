@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="py-2 d-flex align-items-sm-center flex-sm-row flex-column">
        <div class="flex-grow-1">
            <h4 class="fs-18 fw-semibold m-0" style="color: #3D0000;">Dashboard</h4>
        </div>
    </div>

    {{-- ALERT PEMINJAMAN MELEWATI BATAS --}}
    @if ($overdueLoans->isNotEmpty())
        <div class="row">
            <div class="col-12">
                <div class="card overflow-hidden mb-3">
                    <div class="card-header bg-danger-subtle">
                        <h5 class="card-title text-black mb-0">
                            <span class="material-icons-outlined me-1" aria-hidden="true">alarm</span>
                            Peminjaman Melewati Batas Waktu ({{ $overdueLoans->count() }})
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Alat</th>
                                        @unless ($isPeminjam)
                                            <th>Peminjam</th>
                                        @endunless
                                        <th>Tanggal Pinjam</th>
                                        <th>Rencana Kembali</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($overdueLoans as $loan)
                                        <tr>
                                            <td>{{ $loan->tool->name }} ({{ $loan->quantity }})</td>
                                            @unless ($isPeminjam)
                                                <td>{{ $loan->user->name }}</td>
                                            @endunless
                                            <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                                            <td><span class="badge bg-danger-subtle text-danger">{{ $loan->due_date->format('d/m/Y') }}</span></td>
                                            <td><x-status-badge :status="$loan->status" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- STATISTIK --}}
    <div class="row mt-2">
        <x-stat-card icon="construction" color="primary" label="Total Alat" :value="$stats['totalTools']" />
        <x-stat-card icon="check_circle_outline" color="success" label="Alat Tersedia" :value="$stats['availableTools']" />
        <x-stat-card icon="pan_tool" color="info"
            :label="$isPeminjam ? 'Alat Sedang Saya Pinjam' : 'Alat Sedang Dipinjam'" :value="$stats['borrowedTools']" />
        <x-stat-card icon="schedule" color="warning"
            :label="$isPeminjam ? 'Pengajuan Saya Menunggu' : 'Menunggu Persetujuan'" :value="$stats['pendingLoans']" />
        <x-stat-card icon="block" color="danger"
            :label="$isPeminjam ? 'Pengajuan Saya Ditolak' : 'Pengajuan Ditolak'" :value="$stats['rejectedLoans']" />
        <x-stat-card icon="assignment" color="primary"
            :label="$isPeminjam ? 'Total Peminjaman Saya' : 'Total Peminjaman'" :value="$stats['totalLoans']" />
        <x-stat-card icon="keyboard_return" color="success"
            :label="$isPeminjam ? 'Pengembalian Saya' : 'Pengembalian'" :value="$stats['returnedLoans']" />
    </div>

    {{-- PENGAJUAN MENUNGGU (petugas & admin) --}}
    @unless ($isPeminjam)
        <div class="row mt-1">
            <div class="col-12">
                <div class="card overflow-hidden dashboard-activity-card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
                            <h5 class="card-title text-black mb-0">Pengajuan Menunggu Persetujuan</h5>
                            <a href="{{ route('loans.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-primary">Proses Pengajuan</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Peminjam</th>
                                        <th>Alat</th>
                                        <th>Jumlah</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Rencana Kembali</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($pendingLoans as $loan)
                                        <tr>
                                            <td>{{ $loan->user->name }}</td>
                                            <td>{{ $loan->tool->name }}</td>
                                            <td>{{ $loan->quantity }}</td>
                                            <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                                            <td>{{ $loan->due_date->format('d/m/Y') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted">Tidak ada pengajuan yang menunggu.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endunless

    {{-- PEMINJAMAN TERBARU --}}
    <div class="row mt-1">
        <div class="col-12">
            <div class="card overflow-hidden dashboard-activity-card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
                        <h5 class="card-title text-black mb-0">
                            {{ $isPeminjam ? 'Riwayat Peminjaman Terbaru' : 'Peminjaman Terbaru' }}
                        </h5>
                        <a href="{{ route('loans.index') }}" class="btn btn-sm btn-outline-primary">Semua Peminjaman</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    @unless ($isPeminjam)
                                        <th>Peminjam</th>
                                    @endunless
                                    <th>Alat</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Rencana Kembali</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentLoans as $loan)
                                    <tr>
                                        @unless ($isPeminjam)
                                            <td>{{ $loan->user->name }}</td>
                                        @endunless
                                        <td>{{ $loan->tool->name }}</td>
                                        <td>{{ $loan->quantity }}</td>
                                        <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                                        <td>{{ $loan->due_date->format('d/m/Y') }}</td>
                                        <td><x-status-badge :status="$loan->status" /></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">Belum ada data peminjaman.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- AKTIVITAS TERBARU (admin) --}}
    @if (auth()->user()->hasRole('admin'))
        <div class="row mt-1">
            <div class="col-12">
                <div class="card overflow-hidden dashboard-activity-card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
                            <h5 class="card-title text-black mb-0">Log Aktivitas (10 Terakhir)</h5>
                            <a href="{{ route('activity-logs') }}" class="btn btn-sm btn-outline-primary">Semua Log</a>
                        </div>
                    </div>
                    <div class="card-body">
                        @include('partials.log-table', ['logs' => $recentLogs])
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
