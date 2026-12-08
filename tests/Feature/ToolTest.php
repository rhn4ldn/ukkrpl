<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ToolTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        $category = Category::firstOrCreate(['name' => 'Perkakas']);

        return $override + [
            'category_id' => $category->id,
            'code' => 'ALT-100',
            'name' => 'Bor Listrik',
            'description' => 'Bor tangan',
            'total_stock' => 4,
            'condition' => 'baik',
        ];
    }

    public function test_admin_dapat_menambah_alat(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/alat', $this->payload())->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('tools', ['code' => 'ALT-100', 'total_stock' => 4, 'available_stock' => 4]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'CREATE', 'module' => 'Alat', 'user_id' => $admin->id]);
    }

    public function test_validasi_form_tambah_alat(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeTool();

        $this->actingAs($admin)->post('/alat', [])
            ->assertSessionHasErrors(['category_id', 'code', 'name', 'total_stock', 'condition']);

        $this->actingAs($admin)->post('/alat', $this->payload(['total_stock' => -1, 'code' => 'T-1']))
            ->assertSessionHasErrors(['total_stock', 'code']);
    }

    public function test_admin_dapat_mengubah_dan_menghapus_alat(): void
    {
        $admin = $this->makeUser('admin');
        $tool = $this->makeTool(5);

        $this->actingAs($admin)->put("/alat/{$tool->id}", $this->payload(['code' => $tool->code, 'total_stock' => 8]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tools', ['id' => $tool->id, 'name' => 'Bor Listrik', 'total_stock' => 8, 'available_stock' => 8]);

        $this->actingAs($admin)->delete("/alat/{$tool->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('tools', ['id' => $tool->id]);
    }

    public function test_total_stok_tidak_boleh_kurang_dari_yang_sedang_dipinjam(): void
    {
        $admin = $this->makeUser('admin');
        $tool = $this->makeTool(5);
        $tool->update(['available_stock' => 2]); // 3 sedang dipinjam

        $this->actingAs($admin)->put("/alat/{$tool->id}", $this->payload(['code' => $tool->code, 'total_stock' => 2]))
            ->assertSessionHasErrors('total_stock');

        $this->assertSame(5, $tool->fresh()->total_stock);
    }

    public function test_alat_yang_punya_riwayat_tidak_dapat_dihapus(): void
    {
        $admin = $this->makeUser('admin');
        $tool = $this->makeTool();
        $this->makeLoan($this->makeUser(), $tool);

        $this->actingAs($admin)->delete("/alat/{$tool->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('tools', ['id' => $tool->id]);
    }

    public function test_crud_kategori_dan_pengguna_oleh_admin(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/kategori', ['name' => 'Multimedia']);
        $category = Category::where('name', 'Multimedia')->firstOrFail();
        $this->actingAs($admin)->put("/kategori/{$category->id}", ['name' => 'Audio Visual']);
        $this->assertDatabaseHas('categories', ['name' => 'Audio Visual']);
        $this->actingAs($admin)->post('/kategori', ['name' => 'Audio Visual'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->delete("/kategori/{$category->id}");
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);

        $this->actingAs($admin)->post('/pengguna', [
            'name' => 'Siti', 'email' => 'siti@rentify.test', 'role' => 'petugas', 'password' => 'rahasia1',
        ])->assertSessionHasNoErrors();
        $siti = \App\Models\User::where('email', 'siti@rentify.test')->firstOrFail();
        $this->assertNotSame('rahasia1', $siti->password); // password di-hash
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia1', $siti->password));

        $this->actingAs($admin)->put("/pengguna/{$siti->id}", ['name' => 'Siti N', 'email' => 'siti@rentify.test', 'role' => 'peminjam']);
        $this->assertDatabaseHas('users', ['id' => $siti->id, 'name' => 'Siti N', 'role' => 'peminjam']);

        $this->actingAs($admin)->delete("/pengguna/{$admin->id}")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/pengguna/{$siti->id}");
        $this->assertDatabaseMissing('users', ['id' => $siti->id]);
    }

    public function test_peminjam_melihat_daftar_dan_ketersediaan_alat(): void
    {
        $tool = $this->makeTool(3);

        $this->actingAs($this->makeUser())->get('/alat')
            ->assertOk()->assertSee($tool->name)->assertSee('Tersedia');
    }

    public function test_admin_dan_petugas_dapat_mengunggah_foto_alat(): void
    {
        Storage::fake('public');

        $tool = $this->makeTool();

        foreach (['admin', 'petugas'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)
                ->post(route('tools.photo.update', $tool), [
                    'photo' => UploadedFile::fake()->image("alat-{$role}.jpg", 800, 600),
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();

            $tool->refresh();
            $this->assertNotNull($tool->photo);
            Storage::disk('public')->assertExists($tool->photo);
            $this->assertDatabaseHas('activity_logs', [
                'action' => 'UPDATE',
                'module' => 'Alat',
                'user_id' => $user->id,
            ]);
        }
    }

    public function test_admin_dapat_mengunggah_foto_lewat_form_tambah_dan_ubah_alat(): void
    {
        Storage::fake('public');

        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/alat', $this->payload([
            'photo' => UploadedFile::fake()->image('awal.jpg'),
        ]))->assertSessionHasNoErrors();

        $tool = Tool::where('code', 'ALT-100')->firstOrFail();
        $firstPhoto = $tool->photo;

        $this->assertNotNull($firstPhoto);
        Storage::disk('public')->assertExists($firstPhoto);

        $this->actingAs($admin)->put("/alat/{$tool->id}", $this->payload([
            'code' => $tool->code,
            'photo' => UploadedFile::fake()->image('baru.jpg'),
        ]))->assertSessionHasNoErrors();

        $newPhoto = $tool->fresh()->photo;

        $this->assertNotSame($firstPhoto, $newPhoto);
        Storage::disk('public')->assertMissing($firstPhoto);
        Storage::disk('public')->assertExists($newPhoto);
    }

    public function test_petugas_dapat_menghapus_foto_alat(): void
    {
        Storage::fake('public');

        $tool = $this->makeTool();
        $petugas = $this->makeUser('petugas');

        $this->actingAs($petugas)->post(route('tools.photo.update', $tool), [
            'photo' => UploadedFile::fake()->image('alat.jpg'),
        ])->assertSessionHasNoErrors();

        $photo = $tool->fresh()->photo;
        Storage::disk('public')->assertExists($photo);

        $this->actingAs($petugas)->delete(route('tools.photo.delete', $tool))
            ->assertSessionHas('success');

        $this->assertNull($tool->fresh()->photo);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_peminjam_tidak_dapat_mengubah_foto_alat(): void
    {        Storage::fake('public');

        $tool = $this->makeTool();
        $photo = UploadedFile::fake()->image('alat.jpg');

        $this->actingAs($this->makeUser('peminjam'))
            ->post(route('tools.photo.update', $tool), ['photo' => $photo])
            ->assertForbidden();
        $this->actingAs($this->makeUser('peminjam'))
            ->delete(route('tools.photo.delete', $tool))
            ->assertForbidden();

        $this->assertNull($tool->fresh()->photo);
    }

    public function test_tamu_diarahkan_ke_login_saat_mengubah_foto_alat(): void
    {
        Storage::fake('public');

        $tool = $this->makeTool();

        $this->post(route('tools.photo.update', $tool), [
            'photo' => UploadedFile::fake()->image('alat.jpg'),
        ])->assertRedirect(route('login'));

        $this->delete(route('tools.photo.delete', $tool))->assertRedirect(route('login'));

        $this->assertNull($tool->fresh()->photo);
    }

    public function test_petugas_tidak_dapat_mengubah_data_alat_lewat_route_admin(): void
    {
        $tool = $this->makeTool(5);
        $petugas = $this->makeUser('petugas');

        $this->actingAs($petugas)
            ->put("/alat/{$tool->id}", $this->payload(['code' => $tool->code, 'name' => 'Diubah Petugas', 'total_stock' => 99]))
            ->assertForbidden();

        $this->assertDatabaseHas('tools', [
            'id' => $tool->id,
            'name' => $tool->name,
            'total_stock' => 5,
        ]);
    }

    public function test_upload_foto_harus_gambar_dan_maksimal_2_mb(): void
    {
        Storage::fake('public');

        $tool = $this->makeTool();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post(route('tools.photo.update', $tool), [
                'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('photo');

        $this->actingAs($admin)
            ->post(route('tools.photo.update', $tool), [
                'photo' => UploadedFile::fake()->image('besar.jpg')->size(2049),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertNull($tool->fresh()->photo);
    }

    public function test_mengganti_foto_menghapus_file_lama(): void
    {
        Storage::fake('public');

        $tool = $this->makeTool();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('tools.photo.update', $tool), [
            'photo' => UploadedFile::fake()->image('pertama.jpg'),
        ])->assertSessionHasNoErrors();

        $oldPhoto = $tool->fresh()->photo;
        Storage::disk('public')->assertExists($oldPhoto);

        $this->actingAs($admin)->post(route('tools.photo.update', $tool), [
            'photo' => UploadedFile::fake()->image('kedua.jpg'),
        ])->assertSessionHasNoErrors();

        $newPhoto = $tool->fresh()->photo;

        $this->assertNotSame($oldPhoto, $newPhoto);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($newPhoto);
    }

    public function test_menghapus_alat_menghapus_file_fotonya(): void
    {
        Storage::fake('public');

        $tool = $this->makeTool();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('tools.photo.update', $tool), [
            'photo' => UploadedFile::fake()->image('alat.jpg'),
        ]);

        $photo = $tool->fresh()->photo;
        Storage::disk('public')->assertExists($photo);

        $this->actingAs($admin)->delete(route('tools.destroy', $tool))->assertSessionHas('success');

        Storage::disk('public')->assertMissing($photo);
        $this->assertDatabaseMissing('tools', ['id' => $tool->id]);
    }

    public function test_alat_tanpa_foto_memakai_url_template(): void
    {
        $tool = $this->makeTool();

        $this->assertSame(asset('assets/images/tool-placeholder.svg'), $tool->photo_url);

        $tool->update(['photo' => 'tools/contoh.jpg']);

        $this->assertSame(asset('storage/tools/contoh.jpg'), $tool->photo_url);
    }

    public function test_halaman_alat_berisi_kartu_dengan_foto_untuk_semua_role(): void
    {
        $tool = $this->makeTool();

        foreach (['admin', 'petugas', 'peminjam'] as $role) {
            $response = $this->actingAs($this->makeUser($role))->get('/alat');

            $response->assertOk()
                ->assertSee('row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4', false)
                ->assertSee('rentify-tool-card')
                ->assertSee('tool-placeholder.svg')
                ->assertSee($tool->name);

            if ($role === 'admin') {
                $response->assertSee('Ubah Data')->assertSee('Ubah Foto')->assertDontSee('Ajukan Pinjam');
            } elseif ($role === 'petugas') {
                $response->assertSee('Ubah Foto')->assertDontSee('Ubah Data');
            } else {
                $response->assertSee('Ajukan Pinjam')->assertDontSee('Ubah Foto');
            }
        }
    }
}
