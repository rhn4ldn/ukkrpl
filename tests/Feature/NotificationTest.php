<?php

namespace Tests\Feature;

use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_peminjam_hanya_mendapat_pengingat_peminjamannya_sendiri(): void
    {
        $peminjam = $this->makeUser('peminjam');
        $peminjamLain = $this->makeUser('peminjam');

        $alatSendiri = $this->makeTool();
        $alatLain = $this->makeTool();

        $this->makeLoan($peminjam, $alatSendiri, 'borrowed', 1, ['due_date' => today()->addDay()]);
        $this->makeLoan($peminjamLain, $alatLain, 'borrowed', 1, ['due_date' => today()->subDay()]);

        $items = app(NotificationService::class)->forUser($peminjam);

        $this->assertCount(1, $items);
        $this->assertSame('loan', $items[0]['type']);
        $this->assertStringContainsString($alatSendiri->name, $items[0]['message']);
        $this->assertStringContainsString('jatuh tempo besok', $items[0]['message']);
        $this->assertStringNotContainsString($alatLain->name, $items[0]['message']);
    }

    public function test_pengingat_mencakup_yang_sudah_terlambat(): void
    {
        $peminjam = $this->makeUser('peminjam');
        $alat = $this->makeTool();
        $this->makeLoan($peminjam, $alat, 'borrowed', 1, ['due_date' => today()->subDays(2)]);

        $items = app(NotificationService::class)->forUser($peminjam);

        $this->assertCount(1, $items);
        $this->assertStringContainsString('terlambat 2 hari', $items[0]['message']);
    }

    public function test_admin_mendapat_pengingat_peminjaman_dan_stok_habis(): void
    {
        $admin = $this->makeUser('admin');
        $peminjam = $this->makeUser('peminjam');

        $dipinjam = $this->makeTool();
        $this->makeLoan($peminjam, $dipinjam, 'borrowed', 1, ['due_date' => today()->addDay()]);

        $stokTotalNol = $this->makeTool(0);
        $stokTersediaNol = $this->makeTool(3);
        $stokTersediaNol->update(['available_stock' => 0]);

        $items = collect(app(NotificationService::class)->forUser($admin));

        $this->assertTrue($items->where('type', 'loan')->isNotEmpty());
        $this->assertTrue($items->where('type', 'stock')->isNotEmpty());

        $stockMessages = $items->where('type', 'stock')->pluck('message')->implode(' ');
        $this->assertStringContainsString($stokTotalNol->name, $stockMessages);
        $this->assertStringContainsString($stokTersediaNol->name, $stockMessages);
    }

    public function test_petugas_tidak_mendapat_notifikasi_stok_habis(): void
    {
        $petugas = $this->makeUser('petugas');
        $peminjam = $this->makeUser('peminjam');
        $alat = $this->makeTool();
        $this->makeLoan($peminjam, $alat, 'borrowed', 1, ['due_date' => today()->addDay()]);
        $this->makeTool(0);

        $items = collect(app(NotificationService::class)->forUser($petugas));

        $this->assertTrue($items->where('type', 'loan')->isNotEmpty());
        $this->assertTrue($items->where('type', 'stock')->isEmpty());
    }

    public function test_toast_hanya_muncul_pada_login_pertama_di_hari_yang_sama(): void
    {
        $user = $this->makeUser('peminjam');
        $tool = $this->makeTool();
        $this->makeLoan($user, $tool, 'borrowed', 1, ['due_date' => today()->addDay()]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHas('daily_notifications');

        $this->assertTrue($user->fresh()->notification_seen_on->isSameDay(today()));

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionMissing('daily_notifications');

        $this->travel(1)->days();

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHas('daily_notifications');

        $this->travelBack();
    }
}
