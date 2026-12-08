<?php

namespace Tests\Feature;

use App\Livewire\LoansTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireLoanActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_menyetujui_peminjaman_tanpa_reload(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(5);
        $loan = $this->makeLoan($this->makeUser(), $tool);

        Livewire::actingAs($petugas)
            ->test(LoansTable::class)
            ->call('approve', $loan->id)
            ->assertHasNoErrors()
            ->assertDontSee('Serahkan Alat');

        $this->assertSame('borrowed', $loan->fresh()->status);
        $this->assertSame(4, $tool->fresh()->available_stock);
        $this->assertDatabaseHas('activity_logs', ['module' => 'Peminjaman', 'action' => 'APPROVE']);
    }

    public function test_persetujuan_ganda_tidak_mengurangi_stok_dua_kali(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(5);
        $loan = $this->makeLoan($this->makeUser(), $tool, 'pending', 2);

        $component = Livewire::actingAs($petugas)->test(LoansTable::class);
        $component->call('approve', $loan->id)->assertHasNoErrors();
        $component->call('approve', $loan->id)->assertSet('feedbackType', 'danger');

        $this->assertSame('borrowed', $loan->fresh()->status);
        $this->assertSame(3, $tool->fresh()->available_stock);
    }

    public function test_petugas_menolak_peminjaman_dengan_catatan(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool(5);
        $loan = $this->makeLoan($this->makeUser(), $tool);

        Livewire::actingAs($petugas)
            ->test(LoansTable::class)
            ->call('startReject', $loan->id)
            ->set('rejectNote', 'Stok sedang dipakai acara lain')
            ->call('reject')
            ->assertHasNoErrors();

        $loan->refresh();
        $this->assertSame('rejected', $loan->status);
        $this->assertSame('Stok sedang dipakai acara lain', $loan->note);
        $this->assertSame(5, $tool->fresh()->available_stock);
    }

    public function test_peminjam_tidak_boleh_menyetujui_melalui_komponen(): void
    {
        $peminjam = $this->makeUser('peminjam');
        $loan = $this->makeLoan($peminjam, $this->makeTool(5));

        Livewire::actingAs($peminjam)
            ->test(LoansTable::class)
            ->call('approve', $loan->id)
            ->assertForbidden();

        $this->assertSame('pending', $loan->fresh()->status);
    }

    public function test_pencarian_dan_filter_status(): void
    {
        $admin = $this->makeUser('admin');
        $tool = $this->makeTool(5);
        $peminjamPending = $this->makeUser();
        $this->makeLoan($peminjamPending, $tool, 'pending');
        $ditolak = $this->makeLoan($this->makeUser(), $tool, 'rejected');

        Livewire::actingAs($admin)
            ->test(LoansTable::class)
            ->set('status', 'rejected')
            ->assertSee($ditolak->tool->name)
            ->assertDontSee($peminjamPending->name);

        Livewire::actingAs($admin)
            ->test(LoansTable::class)
            ->set('search', 'tidak-ada-hasil')
            ->assertSee('Belum ada data peminjaman.');
    }
}
