<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Alur lama memakai status `approved` sebagai tahap sebelum alat diserahkan.
     * Saat disetujui, stok sudah dikurangi (lihat riwayat LoanController/LoanService
     * dan Loan::holdsStock()). Karena itu memindahkan record lama ke `borrowed`
     * tidak mengubah stok sama sekali dan tidak berisiko memotong stok dua kali.
     *
     * Enum `loans.status` sengaja tidak diubah agar data historis tetap aman dan
     * migrasi ini tidak memerlukan rebuild tabel.
     */
    public function up(): void
    {
        DB::table('loans')
            ->where('status', 'approved')
            ->update(['status' => 'borrowed']);
    }

    /**
     * Tidak dapat dibalik dengan aman: record `borrowed` bisa berasal dari
     * persetujuan baru maupun data lama. Stok tidak diubah, jadi no-op.
     */
    public function down(): void
    {
        //
    }
};
