<?php

namespace Tests\Feature;

use App\Livewire\LoansTable;
use App\Models\Loan;
use App\Models\LoanReturn;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanFlowTest extends TestCase
{
    use RefreshDatabase;

    private function pengajuan(array $override = []): array
    {
        return $override + [
            'quantity' => 2,
            'loan_date' => today()->toDateString(),
            'due_date' => today()->addDays(5)->toDateString(),
            'note' => 'Praktik',
        ];
    }

    public function test_peminjam_mengajukan_peminjaman_berstatus_pending_tanpa_mengubah_stok(): void
    {
        $peminjam = $this->makeUser();
        $tool = $this->makeTool(5);

        $this->actingAs($peminjam)->post('/peminjaman', $this->pengajuan(['tool_id' => $tool->id]))
            ->assertSessionHasNoErrors()->assertRedirect(route('loans.index'));

        $this->assertDatabaseHas('loans', ['user_id' => $peminjam->id, 'tool_id' => $tool->id, 'quantity' => 2, 'status' => 'pending']);
        $this->assertSame(5, $tool->fresh()->available_stock);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $peminjam->id, 'module' => 'Peminjaman', 'action' => 'CREATE']);
    }

    public function test_validasi_form_pengajuan(): void
    {
        $peminjam = $this->makeUser();
        $tool = $this->makeTool(3);

        $this->actingAs($peminjam)->post('/peminjaman', [])
            ->assertSessionHasErrors(['tool_id', 'quantity', 'loan_date', 'due_date']);

        // jumlah melebihi stok
        $this->actingAs($peminjam)->post('/peminjaman', $this->pengajuan(['tool_id' => $tool->id, 'quantity' => 4]))
            ->assertSessionHasErrors('quantity');

        // rencana kembali sebelum tanggal pinjam
        $this->actingAs($peminjam)->post('/peminjaman', $this->pengajuan([
            'tool_id' => $tool->id, 'due_date' => today()->subDay()->toDateString(),
        ]))->assertSessionHasErrors('due_date');

        // tanggal pinjam di masa lalu
        $this->actingAs($peminjam)->post('/peminjaman', $this->pengajuan([
            'tool_id' => $tool->id, 'loan_date' => today()->subDays(2)->toDateString(),
        ]))->assertSessionHasErrors('loan_date');

        // jumlah nol
        $this->actingAs($peminjam)->post('/peminjaman', $this->pengajuan(['tool_id' => $tool->id, 'quantity' => 0]))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('loans', 0);
    }

    public function test_peminjam_tidak_bisa_memaksa_status_atau_peminjam_lain(): void
    {
        $peminjam = $this->makeUser();
        $lain = $this->makeUser();
        $tool = $this->makeTool(5);

        $this->actingAs($peminjam)->post('/peminjaman', $this->pengajuan([
            'tool_id' => $tool->id, 'status' => 'borrowed', 'user_id' => $lain->id,
        ]));

        $this->assertDatabaseHas('loans', ['user_id' => $peminjam->id, 'status' => 'pending']);
        $this->assertSame(5, $tool->fresh()->available_stock);
    }

    public function test_peminjam_melihat_label_status_alur_baru(): void
    {
        $peminjam = $this->makeUser();
        $tool = $this->makeTool(10);

        $this->makeLoan($peminjam, $tool, 'pending');
        $this->makeLoan($peminjam, $tool, 'borrowed');
        $this->makeLoan($peminjam, $tool, 'rejected');
        $this->makeLoan($peminjam, $tool, 'returned');

        $this->actingAs($peminjam)->get('/peminjaman')
            ->assertOk()
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Sedang Dipinjam')
            ->assertSee('Ditolak')
            ->assertSee('Selesai')
            ->assertDontSee('Disetujui');
    }

    public function test_petugas_menyetujui_peminjaman_langsung_borrowed_dan_stok_berkurang(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(5);
        $loan = $this->makeLoan($this->makeUser(), $tool, 'pending', 2);

        $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/setujui")->assertSessionHas('success');

        $loan->refresh();
        $this->assertSame('borrowed', $loan->status);
        $this->assertSame($petugas->id, $loan->approved_by);
        $this->assertSame(3, $tool->fresh()->available_stock);
        $this->assertDatabaseMissing('loans', ['id' => $loan->id, 'status' => 'approved']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $petugas->id, 'action' => 'APPROVE']);

        // tidak bisa disetujui dua kali (stok tidak berkurang lagi)
        $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/setujui")->assertSessionHasErrors('status');
        $this->assertSame('borrowed', $loan->fresh()->status);
        $this->assertSame(3, $tool->fresh()->available_stock);
    }

    public function test_persetujuan_ditolak_jika_stok_tidak_cukup_dan_stok_tidak_negatif(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(3);
        $a = $this->makeLoan($this->makeUser(), $tool, 'pending', 2);
        $b = $this->makeLoan($this->makeUser(), $tool, 'pending', 2);

        $this->actingAs($petugas)->post("/peminjaman/{$a->id}/setujui")->assertSessionHasNoErrors();
        $this->actingAs($petugas)->post("/peminjaman/{$b->id}/setujui")->assertSessionHasErrors('stock');

        $this->assertSame('borrowed', $a->fresh()->status);
        $this->assertSame('pending', $b->fresh()->status);
        $this->assertSame(1, $tool->fresh()->available_stock);
    }

    public function test_hanya_pengajuan_pending_yang_dapat_disetujui(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(10);
        $loans = [
            $this->makeLoan($this->makeUser(), $tool, 'borrowed'),
            $this->makeLoan($this->makeUser(), $tool, 'rejected'),
            $this->makeLoan($this->makeUser(), $tool, 'returned'),
        ];

        foreach ($loans as $loan) {
            $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/setujui")
                ->assertSessionHasErrors('status');

            $this->assertSame($loan->status, $loan->fresh()->status);
        }

        $this->assertSame(10, $tool->fresh()->available_stock);
    }

    public function test_petugas_menolak_peminjaman_dan_stok_tetap(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(5);
        $loan = $this->makeLoan($this->makeUser(), $tool, 'pending', 2);

        $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/tolak", ['note' => 'Sedang dipakai'])->assertSessionHas('success');

        $this->assertSame('rejected', $loan->fresh()->status);
        $this->assertSame('Sedang dipakai', $loan->fresh()->note);
        $this->assertSame($tool->id, $loan->fresh()->tool_id);
        $this->assertSame(5, $tool->fresh()->available_stock);
        $this->assertDatabaseHas('activity_logs', ['action' => 'REJECT']);

        // pengajuan yang sudah ditolak tidak bisa disetujui/ditolak lagi
        $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/setujui")->assertSessionHasErrors('status');
        $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/tolak")->assertSessionHasErrors('status');
        $this->assertSame('rejected', $loan->fresh()->status);
        $this->assertSame(5, $tool->fresh()->available_stock);
    }

    public function test_alur_lengkap_pinjam_sampai_kembali(): void
    {
        $peminjam = $this->makeUser();
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(5);

        // 1. ajukan
        $this->actingAs($peminjam)->post('/peminjaman', $this->pengajuan(['tool_id' => $tool->id]));
        $loan = Loan::firstOrFail();

        // 2. setujui -> langsung borrowed, tanpa tahap penyerahan alat
        $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/setujui")->assertSessionHasNoErrors();
        $this->assertSame('borrowed', $loan->fresh()->status);
        $this->assertSame(3, $tool->fresh()->available_stock);

        // 3. peminjam mengajukan pengembalian
        $this->actingAs($peminjam)->post('/pengembalian', ['loan_id' => $loan->id, 'condition' => 'baik', 'note' => 'Lengkap'])
            ->assertSessionHasNoErrors();
        $return = LoanReturn::firstOrFail();
        $this->assertSame('requested', $return->status);
        $this->assertSame(3, $tool->fresh()->available_stock); // stok belum kembali sebelum dikonfirmasi

        // 4. petugas konfirmasi
        $this->actingAs($petugas)->post("/pengembalian/{$return->id}/konfirmasi", [
            'return_date' => today()->toDateString(), 'condition' => 'baik',
        ])->assertSessionHasNoErrors();

        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame(5, $tool->fresh()->available_stock);
        $this->assertSame('confirmed', $return->fresh()->status);
        $this->assertSame(0, $return->fresh()->fine);
        $this->assertSame('Lengkap', $return->fresh()->note);
        $this->assertDatabaseHas('activity_logs', ['action' => 'RETURN', 'user_id' => $petugas->id]);

        // tidak bisa dikonfirmasi dua kali (stok tidak bertambah dua kali)
        $this->actingAs($petugas)->post("/pengembalian/{$return->id}/konfirmasi", [
            'return_date' => today()->toDateString(), 'condition' => 'baik',
        ])->assertSessionHasErrors('status');
        $this->assertSame(5, $tool->fresh()->available_stock);
    }

    public function test_pengembalian_terlambat_dikenakan_denda(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(2);
        $loan = $this->makeLoan($this->makeUser(), $tool, 'borrowed', 1, [
            'loan_date' => today()->subDays(10), 'due_date' => today()->subDays(3),
        ]);
        $tool->update(['available_stock' => 1]);
        $return = LoanReturn::create(['loan_id' => $loan->id, 'return_date' => today(), 'condition' => 'rusak_ringan', 'status' => 'requested']);

        $this->actingAs($petugas)->post("/pengembalian/{$return->id}/konfirmasi", [
            'return_date' => today()->toDateString(), 'condition' => 'rusak_ringan',
        ]);

        $this->assertSame(3 * LoanReturn::FINE_PER_DAY, $return->fresh()->fine);
        $this->assertSame('rusak_ringan', $return->fresh()->condition);
    }

    public function test_peminjam_tidak_bisa_mengembalikan_alat_milik_orang_lain(): void
    {
        $pemilik = $this->makeUser();
        $penyusup = $this->makeUser();
        $loan = $this->makeLoan($pemilik, $this->makeTool(), 'borrowed');

        $this->actingAs($penyusup)->post('/pengembalian', ['loan_id' => $loan->id, 'condition' => 'baik'])->assertForbidden();
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_pengembalian_hanya_untuk_peminjaman_borrowed(): void
    {
        $peminjam = $this->makeUser();
        $tool = $this->makeTool();

        $pending = $this->makeLoan($peminjam, $tool, 'pending');
        $rejected = $this->makeLoan($peminjam, $tool, 'rejected');

        foreach ([$pending, $rejected] as $loan) {
            $this->actingAs($peminjam)->post('/pengembalian', ['loan_id' => $loan->id, 'condition' => 'baik'])
                ->assertSessionHasErrors('loan_id');
        }

        $this->actingAs($peminjam)->post('/pengembalian', [])->assertSessionHasErrors(['loan_id', 'condition']);
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_admin_dapat_membuat_peminjaman_langsung_borrowed_dan_stok_konsisten(): void
    {
        $admin = $this->makeUser('admin');
        $peminjam = $this->makeUser();
        $tool = $this->makeTool(5);

        // tambah langsung berstatus borrowed -> stok berkurang
        $this->actingAs($admin)->post('/peminjaman', [
            'user_id' => $peminjam->id, 'tool_id' => $tool->id, 'quantity' => 2,
            'loan_date' => today()->toDateString(), 'due_date' => today()->addDays(2)->toDateString(), 'status' => 'borrowed',
        ])->assertSessionHasNoErrors();

        $loan = Loan::firstOrFail();
        $this->assertSame('borrowed', $loan->status);
        $this->assertSame($admin->id, $loan->approved_by);
        $this->assertSame(3, $tool->fresh()->available_stock);

        // ubah tanggal (alat & jumlah terkunci setelah borrowed)
        $this->actingAs($admin)->put("/peminjaman/{$loan->id}", [
            'loan_date' => today()->toDateString(), 'due_date' => today()->addDays(9)->toDateString(), 'quantity' => 4,
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $loan->fresh()->quantity);
        $this->assertSame(today()->addDays(9)->toDateString(), $loan->fresh()->due_date->toDateString());

        // hapus -> stok kembali
        $this->actingAs($admin)->delete("/peminjaman/{$loan->id}");
        $this->assertDatabaseCount('loans', 0);
        $this->assertSame(5, $tool->fresh()->available_stock);
    }

    public function test_admin_tidak_bisa_membuat_peminjaman_dengan_status_approved(): void
    {
        $admin = $this->makeUser('admin');
        $peminjam = $this->makeUser();
        $tool = $this->makeTool(5);

        $this->actingAs($admin)->post('/peminjaman', [
            'user_id' => $peminjam->id, 'tool_id' => $tool->id, 'quantity' => 2,
            'loan_date' => today()->toDateString(), 'due_date' => today()->addDays(2)->toDateString(), 'status' => 'approved',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseCount('loans', 0);
        $this->assertSame(5, $tool->fresh()->available_stock);
    }

    public function test_admin_crud_pengembalian(): void
    {
        $admin = $this->makeUser('admin');
        $tool = $this->makeTool(5);
        $loan = $this->makeLoan($this->makeUser(), $tool, 'borrowed', 2);
        $tool->update(['available_stock' => 3]);

        // tambah -> loan selesai, stok kembali
        $this->actingAs($admin)->post('/pengembalian', [
            'loan_id' => $loan->id, 'return_date' => today()->toDateString(), 'condition' => 'baik',
        ])->assertSessionHasNoErrors();
        $return = LoanReturn::firstOrFail();
        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame(5, $tool->fresh()->available_stock);

        // ubah
        $this->actingAs($admin)->put("/pengembalian/{$return->id}", [
            'return_date' => today()->toDateString(), 'condition' => 'rusak_berat', 'fine' => 15000, 'note' => 'Layar retak',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('returns', ['id' => $return->id, 'condition' => 'rusak_berat', 'fine' => 15000]);

        // hapus -> peminjaman kembali berstatus borrowed dan stok terpakai lagi
        $this->actingAs($admin)->delete("/pengembalian/{$return->id}");
        $this->assertDatabaseCount('returns', 0);
        $this->assertSame('borrowed', $loan->fresh()->status);
        $this->assertSame(3, $tool->fresh()->available_stock);
    }

    public function test_fitur_handover_sudah_dihapus_dari_route_dan_ui(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(5);
        $loan = $this->makeLoan($this->makeUser(), $tool, 'pending', 2);
        $this->makeLoan($this->makeUser(), $tool, 'borrowed', 1);

        $this->actingAs($petugas)->get('/peminjaman')
            ->assertOk()
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->assertSee('Sedang Dipinjam')
            ->assertDontSee('Serahkan Alat');

        $this->actingAs($petugas)->post("/peminjaman/{$loan->id}/serahkan")->assertNotFound();

        $this->assertSame('pending', $loan->fresh()->status);
        $this->assertSame(5, $tool->fresh()->available_stock);
        $this->assertFalse(method_exists(LoanService::class, 'handover'));
        $this->assertFalse(method_exists(LoansTable::class, 'handover'));
    }

    public function test_laporan_dapat_dilihat_petugas_dengan_filter(): void
    {
        $petugas = $this->makeUser('petugas');
        $peminjam = $this->makeUser();
        $tool = $this->makeTool();
        $this->makeLoan($peminjam, $tool, 'pending');
        $this->makeLoan($peminjam, $tool, 'rejected');

        $this->actingAs($petugas)->get('/laporan')->assertOk()
            ->assertSee($peminjam->name)->assertSee($tool->name)->assertSee('Cetak Laporan')
            ->assertDontSee('value="approved"', false);

        $this->actingAs($petugas)->get('/laporan?status=rejected')->assertOk()->assertSee('<td>Ditolak</td>', false)->assertDontSee('<td>Menunggu Persetujuan</td>', false);

        // approved bukan lagi status alur yang valid untuk filter laporan
        $this->actingAs($petugas)->from('/laporan')->get('/laporan?status=approved')
            ->assertRedirect('/laporan')->assertSessionHasErrors('status');

        $this->actingAs($petugas)->get('/laporan?start_date=2025-01-02&end_date=2025-01-01')->assertSessionHasErrors('end_date');
    }

    public function test_dashboard_menampilkan_statistik_dari_database(): void
    {
        $tool = $this->makeTool(5);
        $peminjam = $this->makeUser();
        $this->makeLoan($peminjam, $tool, 'pending');
        $this->makeLoan($peminjam, $tool, 'rejected');
        $this->makeLoan($peminjam, $tool, 'borrowed', 2);
        $this->makeLoan($peminjam, $tool, 'returned');
        $tool->update(['available_stock' => 2]);

        $this->actingAs($this->makeUser('petugas'))->get('/dashboard')
            ->assertOk()->assertSee('Total Alat')->assertSee('Menunggu Persetujuan')->assertSee('Pengajuan Ditolak')
            ->assertViewHas('stats', function (array $stats) {
                return $stats['pendingLoans'] === 1
                    && $stats['rejectedLoans'] === 1
                    && $stats['returnedLoans'] === 1
                    && $stats['totalLoans'] === 4
                    && $stats['borrowedTools'] === 3;
            });

        $this->actingAs($this->makeUser('admin'))->get('/dashboard')->assertOk()->assertSee('Log Aktivitas');
    }
}
