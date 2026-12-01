<div class="table-responsive">
    <table class="table table-sm mb-0">
        <thead>
            <tr>
                <th style="width:160px;">Waktu</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Modul</th>
                <th>Detail</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                @php
                    $badge = match ($log->action) {
                        'CREATE' => ['bg-success-subtle text-success', 'Dibuat'],
                        'UPDATE' => ['bg-warning-subtle text-warning-emphasis', 'Diperbarui'],
                        'DELETE' => ['bg-danger-subtle text-danger', 'Dihapus'],
                        'APPROVE' => ['bg-info-subtle text-info-emphasis', 'Disetujui'],
                        'REJECT' => ['bg-danger-subtle text-danger', 'Ditolak'],
                        'BORROW' => ['bg-primary-subtle text-primary', 'Dipinjam'],
                        'RETURN_REQUEST' => ['bg-warning-subtle text-warning-emphasis', 'Ajukan Kembali'],
                        'RETURN' => ['bg-success-subtle text-success', 'Dikembalikan'],
                        'LOGIN' => ['bg-secondary-subtle text-secondary', 'Login'],
                        'LOGOUT' => ['bg-secondary-subtle text-secondary', 'Logout'],
                        default => ['bg-secondary-subtle text-secondary', $log->action],
                    };
                @endphp
                <tr>
                    <td class="text-muted">
                        {{ $log->created_at->format('d/m/Y') }}<br>
                        <small>{{ $log->created_at->format('H:i:s') }}</small>
                    </td>
                    <td>{{ $log->user_name ?? 'System' }}</td>
                    <td><span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span></td>
                    <td>{{ $log->module }}</td>
                    <td>{{ $log->description }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">Belum ada aktivitas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
