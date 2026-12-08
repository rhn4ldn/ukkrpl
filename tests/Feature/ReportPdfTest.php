<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportController;
use App\Models\Loan;
use App\Models\LoanReturn;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $budi;
    private User $siti;
    private User $andi;
    private User $dewi;
    private Tool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser('admin');
        $this->budi = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);
        $this->siti = User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test']);
        $this->andi = User::factory()->create(['name' => 'Andi Wijaya', 'email' => 'andi@example.test']);
        $this->dewi = User::factory()->create(['name' => 'Dewi Lestari', 'email' => 'dewi@example.test']);
        $this->tool = $this->makeTool(50);
    }

    private function seedReportData(): array
    {
        $a = $this->makeLoan($this->budi, $this->tool, Loan::BORROWED, 2, [
            'loan_date' => '2026-12-08',
            'due_date' => '2030-01-01',
        ]);
        $b = $this->makeLoan($this->siti, $this->tool, Loan::RETURNED, 1, [
            'loan_date' => '2026-12-15',
            'due_date' => '2030-01-01',
        ]);
        $c = $this->makeLoan($this->andi, $this->tool, Loan::PENDING, 3, [
            'loan_date' => '2026-12-20',
            'due_date' => '2030-01-01',
        ]);
        $d = $this->makeLoan($this->dewi, $this->tool, Loan::APPROVED, 1, [
            'loan_date' => '2026-12-07',
            'due_date' => '2030-01-01',
        ]);

        LoanReturn::create([
            'loan_id' => $b->id,
            'return_date' => '2026-12-16',
            'condition' => 'baik',
            'fine' => 10000,
            'status' => 'confirmed',
            'confirmed_by' => $this->admin->id,
        ]);

        return [$a, $b, $c, $d];
    }

    private function reportIds(array $filters): array
    {
        return app(ReportController::class)
            ->buildReportQuery($filters)
            ->pluck('id')
            ->all();
    }

    public function test_query_menerapkan_rentang_tanggal_inklusif_dan_status(): void
    {
        [$a, $b] = $this->seedReportData();

        $ids = $this->reportIds([
            'start_date' => '2026-12-08',
            'end_date' => '2026-12-15',
            'status' => null,
        ]);

        $this->assertSame([$a->id, $b->id], $ids);

        $ids = $this->reportIds([
            'start_date' => '2026-12-08',
            'end_date' => '2026-12-15',
            'status' => Loan::BORROWED,
        ]);

        $this->assertSame([$a->id], $ids);
    }

    public function test_query_menangani_filter_tanggal_tunggal_dan_semua_status(): void
    {
        [$a, $b, $c, $d] = $this->seedReportData();

        $this->assertSame(
            [$a->id, $b->id, $c->id],
            $this->reportIds(['start_date' => '2026-12-08', 'end_date' => null, 'status' => null]),
            'Hanya start_date harus mengambil data sejak tanggal tersebut.'
        );

        $this->assertSame(
            [$d->id, $a->id, $b->id],
            $this->reportIds(['start_date' => null, 'end_date' => '2026-12-15', 'status' => null]),
            'Hanya end_date harus mengambil data sampai tanggal tersebut.'
        );

        $this->assertSame(
            [$d->id, $a->id, $b->id, $c->id],
            $this->reportIds(['start_date' => null, 'end_date' => null, 'status' => null]),
            'Tanpa filter harus mengambil semua data.'
        );

        $this->assertSame(
            [$b->id],
            $this->reportIds(['start_date' => null, 'end_date' => null, 'status' => Loan::RETURNED]),
            'Filter status saja harus mengambil semua data dengan status tersebut.'
        );
    }

    public function test_halaman_laporan_menampilkan_data_terfilter(): void
    {
        $this->seedReportData();

        $response = $this->actingAs($this->admin)->get('/laporan?start_date=2026-12-08&end_date=2026-12-15');

        $response->assertOk()
            ->assertSee('Laporan Peminjaman &amp; Pengembalian (2 data)', false)
            ->assertSee(route('reports.pdf', ['start_date' => '2026-12-08', 'end_date' => '2026-12-15']))
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertDontSee('Andi Wijaya')
            ->assertDontSee('Dewi Lestari')
            ->assertSee('Rp 10.000');
    }

    public function test_filter_status_tidak_lagi_menawarkan_approved(): void
    {
        $this->seedReportData();

        $this->actingAs($this->admin)
            ->get('/laporan')
            ->assertOk()
            ->assertDontSee('value="approved"', false)
            ->assertSee('value="pending"', false)
            ->assertSee('value="borrowed"', false)
            ->assertSee('value="rejected"', false)
            ->assertSee('value="returned"', false);
    }

    public function test_tombol_cetak_membawa_filter_status_yang_aktif(): void
    {
        $this->seedReportData();

        $this->actingAs($this->admin)
            ->get('/laporan?status=returned')
            ->assertOk()
            ->assertSee(route('reports.pdf', ['status' => 'returned']));
    }

    public function test_filter_kosong_dan_semua_status_menampilkan_semua_data(): void
    {
        $this->seedReportData();

        $this->actingAs($this->admin)
            ->get('/laporan?start_date=&end_date=&status=')
            ->assertOk()
            ->assertSee('Laporan Peminjaman &amp; Pengembalian (4 data)', false);
    }

    public function test_halaman_laporan_menampilkan_pesan_saat_tidak_ada_data(): void
    {
        $this->seedReportData();

        $response = $this->actingAs($this->admin)->get('/laporan?status=rejected');

        $response->assertOk()
            ->assertSee('Laporan Peminjaman &amp; Pengembalian (0 data)', false)
            ->assertSee('Tidak ada data untuk filter ini.');
    }

    public function test_pdf_export_mengunduh_dokumen_sesuai_filter(): void
    {
        $this->seedReportData();

        $response = $this->actingAs($this->admin)
            ->get('/laporan/pdf?start_date=2026-12-08&end_date=2026-12-15&status=borrowed');

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload();

        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function test_pdf_export_tetap_valid_saat_tidak_ada_data(): void
    {
        $this->seedReportData();

        $response = $this->actingAs($this->admin)->get('/laporan/pdf?status=rejected');

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_filter_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin)->from('/laporan')
            ->get('/laporan?start_date=2026-12-15&end_date=2026-12-08')
            ->assertRedirect('/laporan')
            ->assertSessionHasErrors('end_date');

        $this->actingAs($this->admin)->from('/laporan')
            ->get('/laporan?start_date=bukan-tanggal')
            ->assertRedirect('/laporan')
            ->assertSessionHasErrors('start_date');

        $this->actingAs($this->admin)->from('/laporan')
            ->get('/laporan?status=status-palsu')
            ->assertRedirect('/laporan')
            ->assertSessionHasErrors('status');

        // approved adalah status legacy dan bukan filter alur yang valid lagi.
        $this->actingAs($this->admin)->from('/laporan')
            ->get('/laporan?status=approved')
            ->assertRedirect('/laporan')
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)->from('/laporan')
            ->get('/laporan/pdf?end_date=2026-12-08&start_date=2026-12-15')
            ->assertRedirect('/laporan')
            ->assertSessionHasErrors('end_date');
    }

    public function test_ekspor_pdf_hanya_untuk_admin_dan_petugas(): void
    {
        $this->get('/laporan/pdf')->assertRedirect(route('login'));

        $this->actingAs($this->makeUser('peminjam'))->get('/laporan/pdf')->assertForbidden();

        $this->actingAs($this->makeUser('petugas'))->get('/laporan/pdf')->assertOk();
        $this->actingAs($this->makeUser('admin'))->get('/laporan/pdf')->assertOk();
    }
}
