<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\Tool;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        $isPeminjam = $user->hasRole('peminjam');

        // Peminjam hanya melihat data peminjamannya sendiri.
        $loans = fn () => $isPeminjam ? Loan::where('user_id', $user->id) : Loan::query();

        $stats = [
            'totalTools' => Tool::sum('total_stock'),
            'availableTools' => Tool::sum('available_stock'),
            'borrowedTools' => $isPeminjam
                ? $loans()->whereIn('status', Loan::STOCK_HOLDING_STATUSES)->sum('quantity')
                : Tool::sum('total_stock') - Tool::sum('available_stock'),
            'pendingLoans' => $loans()->where('status', Loan::PENDING)->count(),
            'rejectedLoans' => $loans()->where('status', Loan::REJECTED)->count(),
            'totalLoans' => $loans()->count(),
            'returnedLoans' => $loans()->where('status', Loan::RETURNED)->count(),
        ];

        $overdueLoans = $loans()->with(['user', 'tool'])
            ->whereIn('status', Loan::STOCK_HOLDING_STATUSES)
            ->whereDate('due_date', '<', today())
            ->orderBy('due_date')->limit(10)->get();

        $pendingLoans = $isPeminjam ? collect() : Loan::with(['user', 'tool'])
            ->where('status', Loan::PENDING)->latest()->limit(5)->get();

        $recentLoans = $loans()->with(['user', 'tool'])->latest()->limit(10)->get();

        $recentLogs = $user->hasRole('admin')
            ? ActivityLog::latest()->limit(10)->get()
            : collect();

        return view('dashboard', compact('stats', 'overdueLoans', 'pendingLoans', 'recentLoans', 'recentLogs', 'isPeminjam'));
    }
}
