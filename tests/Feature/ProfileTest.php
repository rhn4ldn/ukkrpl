<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_dapat_mengubah_profil_dan_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put('/profil', ['name' => 'Nama Baru', 'email' => $user->email])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $user->fresh()->name);

        $this->actingAs($user)->put('/profil/password', ['current_password' => 'salah', 'password' => 'baru123', 'password_confirmation' => 'baru123'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/profil/password', ['current_password' => 'password', 'password' => 'baru123', 'password_confirmation' => 'baru123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('baru123', $user->fresh()->password));
    }

    public function test_user_dapat_mengunggah_dan_menghapus_foto(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $this->actingAs($user)->post('/profil/foto', ['profile_photo' => UploadedFile::fake()->image('foto.jpg')])
            ->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($user->fresh()->profile_photo);

        $this->actingAs($user)->delete('/profil/foto');
        $this->assertNull($user->fresh()->profile_photo);
    }
}
