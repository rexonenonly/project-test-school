<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_halaman_login_bisa_dibuka_guest(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/students')->assertRedirect('/login');
    }

    public function test_login_password_salah_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'salah-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_sukses(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/students');
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_sukses(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guru_bisa_membuka_halaman_siswa(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $this->actingAs($user)->get('/students')->assertOk();
    }

    public function test_middleware_role_admin_mengizinkan_admin(): void
    {
        Route::middleware(['web', 'auth', 'role:admin'])->get('/_test/admin-only', fn () => 'ok');

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/_test/admin-only')->assertOk();
    }

    public function test_middleware_role_admin_menolak_guru(): void
    {
        Route::middleware(['web', 'auth', 'role:admin'])->get('/_test/admin-only', fn () => 'ok');

        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)->get('/_test/admin-only')->assertForbidden();
    }
}
