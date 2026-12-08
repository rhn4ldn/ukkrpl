@php
    $logoPath = str_replace('\\', '/', public_path('assets/images/branding/rentify-logo.svg'));
    $startDate = $filters['start_date'] ? \Carbon\Carbon::parse($filters['start_date']) : null;
    $endDate = $filters['end_date'] ? \Carbon\Carbon::parse($filters['end_date']) : null;
    $periodText = match (true) {
        $startDate && $endDate => $startDate->format('d/m/Y') . ' s.d. ' . $endDate->format('d/m/Y'),
        (bool) $startDate => 'Sejak ' . $startDate->format('d/m/Y'),
        (bool) $endDate => 'Sampai ' . $endDate->format('d/m/Y'),
        default => 'Semua tanggal',
    };
    $statusText = $filters['status']
        ? (\App\Models\Loan::STATUSES[$filters['status']] ?? $filters['status'])
        : 'Semua Status';
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Peminjaman dan Pengembalian Alat</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 9mm 18mm 9mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #1f2937;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8pt;
            line-height: 1.35;
        }

        .document-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3mm;
        }

        .document-header td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 44mm;
        }

        .logo {
            width: 40mm;
        }

        .title-cell {
            text-align: center;
        }

        .brand {
            color: #b91c1c;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 1.5pt;
        }

        .document-title {
            margin: 1mm 0;
            color: #111827;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.2pt;
        }

        .document-subtitle {
            color: #4b5563;
            font-size: 8pt;
        }

        .meta-cell {
            width: 62mm;
            color: #374151;
            font-size: 7.5pt;
            text-align: right;
            line-height: 1.6;
        }

        .meta-label {
            color: #6b7280;
        }

        .header-rule {
            margin-bottom: 3mm;
            border-top: 0.6mm solid #b91c1c;
        }

        .section-title {
            margin: 0 0 1.5mm;
            color: #374151;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.6pt;
            text-transform: uppercase;
        }

        .filter-table {
            width: 100%;
            margin-bottom: 3mm;
            border-collapse: collapse;
        }

        .filter-table td {
            width: 33.33%;
            padding: 2.5mm 3mm;
            border: 0.3mm solid #e5e7eb;
            background: #f9fafb;
        }

        .filter-label {
            display: block;
            margin-bottom: 0.8mm;
            color: #6b7280;
            font-size: 7pt;
        }

        .filter-value {
            color: #111827;
            font-size: 8pt;
            font-weight: bold;
        }

        .summary-table {
            width: 100%;
            margin-bottom: 4mm;
            border-collapse: separate;
            border-spacing: 2mm 0;
        }

        .summary-table td {
            width: 25%;
            padding: 2.5mm 3mm;
            border: 0.3mm solid #e5e7eb;
            border-top: 0.8mm solid #b91c1c;
            background: #f9fafb;
        }

        .summary-label {
            margin-bottom: 0.8mm;
            color: #6b7280;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
        }

        .summary-value {
            color: #111827;
            font-size: 11pt;
            font-weight: bold;
        }

        .summary-value.fine {
            color: #b91c1c;
            font-size: 9.5pt;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.5pt;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table tr {
            page-break-inside: avoid;
        }

        .report-table th,
        .report-table td {
            padding: 1.8mm 1.4mm;
            border: 0.3mm solid #9ca3af;
            vertical-align: top;
        }

        .report-table th {
            background: #e5e7eb;
            color: #111827;
            font-size: 7pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        .report-table td {
            background: #ffffff;
            word-wrap: break-word;
        }

        .report-table tbody tr:nth-child(even) td {
            background: #f9fafb;
        }

        .report-table .center {
            text-align: center;
        }

        .report-table .right {
            text-align: right;
            white-space: nowrap;
        }

        .report-table .email {
            font-size: 7pt;
        }

        .empty-row td {
            padding: 10mm 4mm;
            color: #6b7280;
            font-size: 8pt;
            font-style: italic;
            text-align: center;
        }
    </style>
</head>

<body>
    <table class="document-header">
        <tr>
            <td class="logo-cell">
                <img src="{{ $logoPath }}" class="logo" alt="Rentify">
            </td>
            <td class="title-cell">
                <div class="brand">RENTIFY</div>
                <div class="document-title">LAPORAN PEMINJAMAN DAN PENGEMBALIAN ALAT</div>
                <div class="document-subtitle">Sistem Peminjaman Alat</div>
            </td>
            <td class="meta-cell">
                <div><span class="meta-label">Dibuat:</span> {{ $generatedAt->format('d/m/Y H:i') }} WIB</div>
                <div><span class="meta-label">Periode:</span> {{ $periodText }}</div>
            </td>
        </tr>
    </table>

    <div class="header-rule"></div>

    <div class="section-title">Informasi Filter</div>
    <table class="filter-table">
        <tr>
            <td>
                <span class="filter-label">Dari Tanggal Pinjam</span>
                <span class="filter-value">{{ $startDate ? $startDate->format('d/m/Y') : 'Tidak dibatasi' }}</span>
            </td>
            <td>
                <span class="filter-label">Sampai Tanggal Pinjam</span>
                <span class="filter-value">{{ $endDate ? $endDate->format('d/m/Y') : 'Tidak dibatasi' }}</span>
            </td>
            <td>
                <span class="filter-label">Status</span>
                <span class="filter-value">{{ $statusText }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">Ringkasan Laporan</div>
    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Total Data</div>
                <div class="summary-value">{{ $summary['total'] }}</div>
            </td>
            <td>
                <div class="summary-label">Dipinjam</div>
                <div class="summary-value">{{ $summary['borrowed'] }}</div>
            </td>
            <td>
                <div class="summary-label">Selesai</div>
                <div class="summary-value">{{ $summary['returned'] }}</div>
            </td>
            <td>
                <div class="summary-label">Total Denda</div>
                <div class="summary-value fine">Rp {{ number_format($summary['fines'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Daftar Peminjaman dan Pengembalian</div>
    <table class="report-table">
        <colgroup>
            <col style="width: 8mm">
            <col style="width: 38mm">
            <col style="width: 44mm">
            <col style="width: 38mm">
            <col style="width: 26mm">
            <col style="width: 10mm">
            <col style="width: 21mm">
            <col style="width: 21mm">
            <col style="width: 21mm">
            <col style="width: 27mm">
            <col style="width: 25mm">
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>Peminjam</th>
                <th>Email</th>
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
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $loan->user->name }}</td>
                    <td class="email">{{ $loan->user->email }}</td>
                    <td>{{ $loan->tool->name }}</td>
                    <td>{{ $loan->tool->category?->name ?? '-' }}</td>
                    <td class="center">{{ $loan->quantity }}</td>
                    <td class="center">{{ $loan->loan_date->format('d/m/Y') }}</td>
                    <td class="center">{{ $loan->due_date->format('d/m/Y') }}</td>
                    <td class="center">{{ $return ? $return->return_date->format('d/m/Y') : '-' }}</td>
                    <td class="right">{{ $return ? 'Rp ' . number_format($return->fine, 0, ',', '.') : '-' }}</td>
                    <td class="center">{{ $loan->statusLabel() }}</td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="11">Tidak ada data peminjaman yang cocok dengan filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            $size = 7;
            $color = [0.42, 0.45, 0.5];
            $left = 'Dokumen ini dihasilkan secara otomatis oleh sistem Rentify.';
            $right = 'Dicetak {{ $generatedAt->format('d/m/Y H:i') }} WIB';
            $page = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';

            $pdf->page_line(25, 560, 817, 560, [0.82, 0.84, 0.86], 0.5);
            $pdf->page_text(25, 574, $left, $font, $size, $color);
            $pdf->page_text(817 - $fontMetrics->getTextWidth($right, $font, $size), 574, $right, $font, $size, $color);
            $pdf->page_text((842 - $fontMetrics->getTextWidth($page, $font, $size)) / 2, 574, $page, $font, $size, $color);
        }
    </script>
</body>

</html>
