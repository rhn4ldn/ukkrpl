<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_role_dapat_login_dengan_akun_valid(): void
    {
        foreach (['admin', 'petugas', 'peminjam'] as $role) {
            $user = $this->makeUser($role);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);

            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $user = $this->makeUser('admin');

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_gagal_dengan_email_tidak_terdaftar(): void
    {
        $this->post('/login', ['email' => 'tidakada@rentify.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_validasi_form_login(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_halaman_login_tampil_dan_tamu_diarahkan_ke_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('Login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/alat')->assertRedirect('/login');
    }

    public function test_login_dan_logout_tercatat_di_log_aktivitas(): void
    {
        $user = $this->makeUser('admin');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/logout');

        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'LOGIN']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'LOGOUT']);
    }
}
