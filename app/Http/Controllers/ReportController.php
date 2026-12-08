<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /** Laporan peminjaman & pengembalian, difilter lewat query string. */
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $loans = $this->buildReportQuery($filters)->get();

        return view('reports.index', compact('loans', 'filters'));
    }

    /** Ekspor PDF memakai filter dan query yang sama dengan tabel laporan. */
    public function exportPdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $loans = $this->buildReportQuery($filters)->get();

        $summary = [
            'total' => $loans->count(),
            'borrowed' => $loans->whereIn('status', Loan::STOCK_HOLDING_STATUSES)->count(),
            'returned' => $loans->where('status', Loan::RETURNED)->count(),
            'fines' => $loans->sum(fn (Loan $loan) => $loan->loanReturn?->isConfirmed()
                ? (int) $loan->loanReturn->fine
                : 0),
        ];

        $generatedAt = now();

        // Footer dan nomor halaman digambar lewat script Dompdf di view PDF.
        $pdf = Pdf::loadView('reports.pdf', [
            'loans' => $loans,
            'filters' => $filters,
            'summary' => $summary,
            'generatedAt' => $generatedAt,
        ])->setPaper('a4', 'landscape')->setOption('isPhpEnabled', true);

        return $pdf->download('laporan-peminjaman-' . $generatedAt->format('Ymd-His') . '.pdf');
    }

    /** Satu sumber filter untuk tabel laporan dan ekspor PDF. */
    protected function validatedFilters(Request $request): array
    {
        $rules = [
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(array_keys(Loan::STATUSES))],
        ];

        if ($request->filled('start_date')) {
            $rules['end_date'][] = 'after_or_equal:start_date';
        }

        $validated = $request->validate($rules);

        return [
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'status' => $validated['status'] ?? null,
        ];
    }

    /** Query tunggal yang dipakai tabel laporan dan PDF. */
    public function buildReportQuery(array $filters)
    {
        return Loan::with(['user', 'tool.category', 'loanReturn'])
            ->when(filled($filters['start_date'] ?? null), fn ($q) => $q->whereDate('loan_date', '>=', $filters['start_date']))
            ->when(filled($filters['end_date'] ?? null), fn ($q) => $q->whereDate('loan_date', '<=', $filters['end_date']))
            ->when(filled($filters['status'] ?? null), fn ($q) => $q->where('status', $filters['status']))
            ->orderBy('loan_date')
            ->orderBy('id');
    }
}
