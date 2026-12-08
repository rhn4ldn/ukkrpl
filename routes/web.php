<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// ---------- Login ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ---------- Semua role ----------
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profil/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profil/foto', [ProfileController::class, 'deletePhoto'])->name('profile.photo.delete');

    // Daftar alat, peminjaman, dan pengembalian dapat dilihat semua role
    // (peminjam hanya melihat data miliknya sendiri).
    Route::get('/alat', [ToolController::class, 'index'])->name('tools.index');
    Route::get('/peminjaman', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/pengembalian', [ReturnController::class, 'index'])->name('returns.index');

    // ---------- Admin + Peminjam: mengajukan peminjaman / pengembalian ----------
    Route::middleware('role:admin,peminjam')->group(function () {
        Route::post('/peminjaman', [LoanController::class, 'store'])->name('loans.store');
        Route::post('/pengembalian', [ReturnController::class, 'store'])->name('returns.store');
    });

    // ---------- Admin + Petugas: persetujuan, konfirmasi, laporan ----------
    Route::middleware('role:admin,petugas')->group(function () {
        // Foto alat: admin & petugas boleh mengubah/menghapus, data alat lain tetap admin.
        Route::post('/alat/{tool}/foto', [ToolController::class, 'updatePhoto'])->name('tools.photo.update');
        Route::delete('/alat/{tool}/foto', [ToolController::class, 'deletePhoto'])->name('tools.photo.delete');

        Route::post('/peminjaman/{loan}/setujui', [LoanController::class, 'approve'])->name('loans.approve');
        Route::post('/peminjaman/{loan}/tolak', [LoanController::class, 'reject'])->name('loans.reject');
        Route::post('/peminjaman/{loan}/serahkan', [LoanController::class, 'handover'])->name('loans.handover');
        Route::post('/pengembalian/{loanReturn}/konfirmasi', [ReturnController::class, 'confirm'])->name('returns.confirm');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
    });

    // ---------- Admin saja ----------
    Route::middleware('role:admin')->group(function () {
        Route::resource('alat', ToolController::class)->only(['store', 'update', 'destroy'])
            ->parameters(['alat' => 'tool'])->names('tools');
        Route::resource('kategori', CategoryController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kategori' => 'category'])->names('categories');
        Route::resource('pengguna', UserController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['pengguna' => 'user'])->names('users');

        Route::get('/peminjaman/tambah', [LoanController::class, 'create'])->name('loans.create');
        Route::get('/peminjaman/{loan}/edit', [LoanController::class, 'edit'])->name('loans.edit');
        Route::put('/peminjaman/{loan}', [LoanController::class, 'update'])->name('loans.update');
        Route::delete('/peminjaman/{loan}', [LoanController::class, 'destroy'])->name('loans.destroy');

        Route::get('/pengembalian/tambah', [ReturnController::class, 'create'])->name('returns.create');
        Route::get('/pengembalian/{loanReturn}/edit', [ReturnController::class, 'edit'])->name('returns.edit');
        Route::put('/pengembalian/{loanReturn}', [ReturnController::class, 'update'])->name('returns.update');
        Route::delete('/pengembalian/{loanReturn}', [ReturnController::class, 'destroy'])->name('returns.destroy');

        Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('activity-logs');
    });
});
