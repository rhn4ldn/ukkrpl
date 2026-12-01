<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    /** Matriks hak akses sesuai tabel fitur RPL. */
    public function test_matriks_hak_akses_halaman_per_role(): void
    {
        $matrix = [
            // url               => [admin, petugas, peminjam]
            '/dashboard' => [200, 200, 200],
            '/profil' => [200, 200, 200],
            '/alat' => [200, 200, 200],
            '/peminjaman' => [200, 200, 200],
            '/pengembalian' => [200, 200, 200],
            '/kategori' => [200, 403, 403],
            '/pengguna' => [200, 403, 403],
            '/log-aktivitas' => [200, 403, 403],
            '/laporan' => [200, 200, 403],
            '/peminjaman/tambah' => [200, 403, 403],
            '/pengembalian/tambah' => [200, 403, 403],
        ];

        foreach (['admin', 'petugas', 'peminjam'] as $i => $role) {
            $user = $this->makeUser($role);

            foreach ($matrix as $url => $expected) {
                $this->actingAs($user)->get($url)->assertStatus($expected[$i], "{$role} -> {$url}");
            }
        }
    }

    public function test_petugas_dan_peminjam_tidak_boleh_mengubah_data_master(): void
    {
        $tool = $this->makeTool();
        $payload = ['category_id' => $tool->category_id, 'code' => 'X1', 'name' => 'X', 'total_stock' => 1, 'condition' => 'baik'];

        foreach (['petugas', 'peminjam'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)->post('/alat', $payload)->assertForbidden();
            $this->actingAs($user)->put("/alat/{$tool->id}", $payload)->assertForbidden();
            $this->actingAs($user)->delete("/alat/{$tool->id}")->assertForbidden();
            $this->actingAs($user)->post('/kategori', ['name' => 'Baru'])->assertForbidden();
            $this->actingAs($user)->post('/pengguna', ['name' => 'A', 'email' => 'a@a.test', 'role' => 'admin', 'password' => 'secret1'])->assertForbidden();
        }

        $this->assertDatabaseCount('tools', 1);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_peminjam_tidak_boleh_menyetujui_atau_mengonfirmasi(): void
    {
        $peminjam = $this->makeUser('peminjam');
        $loan = $this->makeLoan($peminjam, $this->makeTool());

        $this->actingAs($peminjam)->post("/peminjaman/{$loan->id}/setujui")->assertForbidden();
        $this->actingAs($peminjam)->post("/peminjaman/{$loan->id}/tolak")->assertForbidden();
        $this->actingAs($peminjam)->delete("/peminjaman/{$loan->id}")->assertForbidden();

        $this->assertSame('pending', $loan->fresh()->status);
    }

    public function test_petugas_tidak_boleh_mengajukan_peminjaman_atau_menghapus(): void
    {
        $petugas = $this->makeUser('petugas');
        $tool = $this->makeTool();
        $loan = $this->makeLoan($this->makeUser(), $tool);

        $this->actingAs($petugas)->post('/peminjaman', [
            'tool_id' => $tool->id, 'quantity' => 1, 'loan_date' => today()->toDateString(), 'due_date' => today()->addDay()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($petugas)->delete("/peminjaman/{$loan->id}")->assertForbidden();
        $this->actingAs($petugas)->put("/peminjaman/{$loan->id}", [])->assertForbidden();
    }

    public function test_peminjam_hanya_melihat_data_miliknya(): void
    {
        $tool = $this->makeTool(10);
        $saya = $this->makeUser();
        $orangLain = $this->makeUser();
        $this->makeLoan($saya, $tool, 'pending', 1, ['note' => 'milik-saya']);
        $this->makeLoan($orangLain, $tool, 'pending', 1, ['note' => 'milik-orang']);

        $response = $this->actingAs($saya)->get('/peminjaman')->assertOk();
        $response->assertSee($saya->name)->assertDontSee($orangLain->name);
    }
}
