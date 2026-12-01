<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Laporan peminjaman & pengembalian. Dicetak lewat fitur print browser. */
    public function index(Request $request)
    {
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $loans = Loan::with(['user', 'tool.category', 'loanReturn'])
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('loan_date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('loan_date', '<=', $request->end_date))
            ->when(array_key_exists($request->status, Loan::STATUSES), fn ($q) => $q->where('status', $request->status))
            ->orderBy('loan_date')->orderBy('id')
            ->get();

        return view('reports.index', compact('loans'));
    }
}
