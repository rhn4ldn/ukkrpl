@props(['status'])

@php
    $classes = [
        'pending' => 'bg-warning-subtle text-warning-emphasis',
        // legacy: `approved` hanya untuk record lama yang belum dinormalisasi
        'approved' => 'bg-info-subtle text-info-emphasis',
        'rejected' => 'bg-danger-subtle text-danger',
        'borrowed' => 'bg-primary-subtle text-primary',
        'returned' => 'bg-success-subtle text-success',
        // status pengembalian
        'requested' => 'bg-warning-subtle text-warning-emphasis',
        'confirmed' => 'bg-success-subtle text-success',
        // status ketersediaan alat
        'available' => 'bg-success-subtle text-success',
        'unavailable' => 'bg-danger-subtle text-danger',
    ];
    $labels = \App\Models\Loan::STATUSES + \App\Models\Loan::LEGACY_STATUSES + [
        'requested' => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'available' => 'Tersedia',
        'unavailable' => 'Habis',
    ];
@endphp

<span class="badge {{ $classes[$status] ?? 'bg-secondary-subtle text-secondary' }}">{{ $labels[$status] ?? $status }}</span>
