<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_login_and_register_pages(): void
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }

    public function test_login_page_shows_demo_credentials_outside_production(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee('Akun Uji Coba Cepat (Klik untuk Isi)')
            ->assertSee('admin@tripin.test')
            ->assertSee('user@tripin.test')
            ->assertSee('fillCredentials', false);
    }

    public function test_login_page_hides_demo_credentials_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertDontSee('Akun Uji Coba Cepat')
            ->assertDontSee('admin@tripin.test')
            ->assertDontSee('user@tripin.test')
            ->assertDontSee('fillCredentials', false);
    }

    public function test_user_can_register_with_default_user_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/destinations');
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('user', $user->role);
    }

    public function test_registration_validation_requires_password_min_8_and_confirmation(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi2@example.com',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::create([
            'name' => 'Dewi Lestari',
            'email' => 'dewi@example.com',
            'password' => Hash::make('secret1234'),
            'role' => 'user',
        ]);

        $response = $this->post('/login', [
            'email' => 'dewi@example.com',
            'password' => 'secret1234',
        ]);

        $response->assertRedirect('/destinations');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_invalid_credentials_returns_generic_error(): void
    {
        $response = $this->post('/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'wrongpass',
        ]);

        $response->assertSessionHasErrors(['email' => 'Email atau password yang Anda masukkan salah.']);
        $this->assertGuest();
    }

    public function test_login_throttling_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'attack@example.com',
                'password' => 'wrong',
            ]);
        }

        // Percobaan ke-6 harus terkena limit throttle
        $response = $this->post('/login', [
            'email' => 'attack@example.com',
            'password' => 'wrong',
        ]);

        $response->assertSessionHasErrors('email');
        $errors = session('errors')->get('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', $errors[0]);
    }

    public function test_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Siti',
            'email' => 'siti@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }
}
