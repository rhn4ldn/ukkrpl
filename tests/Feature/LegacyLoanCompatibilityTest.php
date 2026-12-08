<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\LoanReturn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyLoanCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_approved_lama_tetap_dianggap_memegang_stok(): void
    {
        $tool = $this->makeTool(5);
        $tool->update(['available_stock' => 3]); // stok 2 unit sudah dipesan saat approved
        $loan = $this->makeLoan($this->makeUser(), $tool, Loan::APPROVED, 2);

        $this->assertTrue($loan->holdsStock());
        $this->assertSame('Disetujui (data lama)', $loan->statusLabel());
        $this->assertArrayNotHasKey(Loan::APPROVED, Loan::STATUSES);
    }

    public function test_migrasi_approved_ke_borrowed_tidak_mengubah_stok(): void
    {
        $tool = $this->makeTool(5);
        $tool->update(['available_stock' => 3]);
        $loan = $this->makeLoan($this->makeUser(), $tool, Loan::APPROVED, 2);

        $migration = require database_path('migrations/2026_12_08_000001_normalize_legacy_approved_loans.php');
        $migration->up();

        $this->assertSame(Loan::BORROWED, $loan->fresh()->status);
        $this->assertSame(3, $tool->fresh()->available_stock);
    }

    public function test_admin_dapat_mengembalikan_record_approved_lama_dan_stok_kembali_sekali(): void
    {
        $admin = $this->makeUser('admin');
        $tool = $this->makeTool(5);
        $tool->update(['available_stock' => 3]); // stok sudah dipotong untuk 2 unit
        $loan = $this->makeLoan($this->makeUser(), $tool, Loan::APPROVED, 2);

        $this->actingAs($admin)->post('/pengembalian', [
            'loan_id' => $loan->id,
            'return_date' => today()->toDateString(),
            'condition' => 'baik',
        ])->assertSessionHasNoErrors();

        $this->assertSame(Loan::RETURNED, $loan->fresh()->status);
        $this->assertSame(5, $tool->fresh()->available_stock);
        $this->assertSame('confirmed', LoanReturn::firstOrFail()->status);
    }

    public function test_peminjam_tidak_bisa_mengajukan_pengembalian_untuk_record_approved_lama(): void
    {
        $peminjam = $this->makeUser();
        $tool = $this->makeTool(5);
        $tool->update(['available_stock' => 4]);
        $loan = $this->makeLoan($peminjam, $tool, Loan::APPROVED, 1);

        $this->actingAs($peminjam)->post('/pengembalian', ['loan_id' => $loan->id, 'condition' => 'baik'])
            ->assertSessionHasErrors('loan_id');

        $this->assertDatabaseCount('returns', 0);
        $this->assertSame(4, $tool->fresh()->available_stock);
    }

    public function test_menghapus_record_approved_lama_mengembalikan_stok_sekali(): void
    {
        $admin = $this->makeUser('admin');
        $tool = $this->makeTool(5);
        $tool->update(['available_stock' => 3]);
        $loan = $this->makeLoan($this->makeUser(), $tool, Loan::APPROVED, 2);

        $this->actingAs($admin)->delete("/peminjaman/{$loan->id}");

        $this->assertDatabaseMissing('loans', ['id' => $loan->id]);
        $this->assertSame(5, $tool->fresh()->available_stock);
    }
}
