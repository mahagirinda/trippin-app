<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function configureGoogleOAuth(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);
    }

    public function test_login_and_register_pages_display_google_auth_buttons_only_when_configured(): void
    {
        // Hidden when both client ID and secret are empty
        config([
            'services.google.client_id' => '',
            'services.google.client_secret' => '',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Masuk atau Daftar dengan Google')
            ->assertDontSee(route('auth.google.redirect', ['intent' => 'login']), false);

        $this->get('/register')
            ->assertOk()
            ->assertDontSee('Daftar atau Masuk dengan Google')
            ->assertDontSee(route('auth.google.redirect', ['intent' => 'register']), false);

        // Still hidden when only client_id is configured without client_secret
        config([
            'services.google.client_id' => 'only-client-id',
            'services.google.client_secret' => '',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Masuk atau Daftar dengan Google');

        // Visible on both pages once both client_id and client_secret are configured
        $this->configureGoogleOAuth();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk atau Daftar dengan Google')
            ->assertSee(route('auth.google.redirect', ['intent' => 'login']), false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('Daftar atau Masuk dengan Google')
            ->assertSee(route('auth.google.redirect', ['intent' => 'register']), false);
    }

    public function test_redirect_sends_guest_to_google_with_pkce_and_state(): void
    {
        $this->configureGoogleOAuth();

        $response = $this->get('/auth/google/redirect?intent=register');

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith(GoogleOAuthService::AUTHORIZATION_URL.'?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('test-google-client-id.apps.googleusercontent.com', $query['client_id'] ?? null);
        $this->assertSame('http://localhost:8000/auth/google/callback', $query['redirect_uri'] ?? null);
        $this->assertSame('code', $query['response_type'] ?? null);
        $this->assertSame('openid email profile', $query['scope'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
        $this->assertSame('select_account', $query['prompt'] ?? null);
        $this->assertNotEmpty($query['state'] ?? null);
        $this->assertNotEmpty($query['code_challenge'] ?? null);

        $this->assertSame($query['state'], session('google_oauth_state'));
        $this->assertSame('register', session('google_oauth_intent'));

        $verifier = (string) session('google_oauth_code_verifier');
        $expectedChallenge = (new GoogleOAuthService)->generateCodeChallenge($verifier);
        $this->assertSame($expectedChallenge, $query['code_challenge']);
    }

    public function test_redirect_returns_error_when_google_credentials_are_missing(): void
    {
        config([
            'services.google.client_id' => '',
            'services.google.client_secret' => '',
        ]);

        $this->get('/auth/google/redirect?intent=register')
            ->assertRedirect(route('register'))
            ->assertSessionHas('error');

        $this->get('/auth/google/redirect?intent=login')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_authenticated_users_are_redirected_away_from_google_auth_routes(): void
    {
        $this->configureGoogleOAuth();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/auth/google/redirect')->assertRedirect('/');
        $this->actingAs($user)->get('/auth/google/callback')->assertRedirect('/');
    }

    public function test_callback_registers_new_user_with_default_user_role_and_logs_in(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response([
                'access_token' => 'google-access-token-123',
                'token_type' => 'Bearer',
            ], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => '109876543210987654321',
                'name' => 'Risa Kurniawan',
                'email' => 'Risa.Kurniawan@Gmail.com',
                'email_verified' => true,
                'picture' => 'https://lh3.googleusercontent.com/a/risa-avatar',
            ], 200),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'valid-state-token',
            'google_oauth_code_verifier' => 'valid-code-verifier',
            'google_oauth_intent' => 'register',
        ])->get('/auth/google/callback?state=valid-state-token&code=auth-code-xyz');

        $response->assertRedirect(route('destinations.index'));
        $response->assertSessionHas('success');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'risa.kurniawan@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Risa Kurniawan', $user->name);
        $this->assertSame('user', $user->role);
        $this->assertSame('109876543210987654321', $user->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/risa-avatar', $user->google_avatar);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->hasPassword());
        $this->assertTrue($user->hasGoogleAccount());
        $this->assertNotNull($user->last_login_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'event' => 'register',
            'category' => 'auth',
            'status' => 'success',
        ]);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === GoogleOAuthService::TOKEN_URL
                && $request['code'] === 'auth-code-xyz'
                && $request['code_verifier'] === 'valid-code-verifier';
        });
    }

    public function test_callback_logs_in_existing_google_admin_and_redirects_to_admin_panel(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        $admin = User::factory()->create([
            'email' => 'admin.google@example.com',
            'role' => 'admin',
        ]);
        $admin->forceFill(['google_id' => 'google-admin-sub-001'])->save();

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response(['access_token' => 'admin-token'], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => 'google-admin-sub-001',
                'name' => 'Admin Tripin',
                'email' => 'admin.google@example.com',
                'email_verified' => true,
                'picture' => 'https://lh3.googleusercontent.com/a/admin-photo',
            ], 200),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'admin-state',
            'google_oauth_code_verifier' => 'admin-verifier',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=admin-state&code=admin-code');

        $response->assertRedirect(route('admin.destinations.index'));
        $this->assertAuthenticatedAs($admin);
        $this->assertSame('https://lh3.googleusercontent.com/a/admin-photo', $admin->fresh()->google_avatar);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'login_success',
            'category' => 'auth',
            'status' => 'success',
        ]);
    }

    public function test_callback_links_existing_email_account_when_google_email_is_verified(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        $existingUser = User::factory()->unverified()->create([
            'email' => 'dewi@example.com',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'user',
        ]);

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response(['access_token' => 'link-token'], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => 'google-sub-dewi',
                'name' => 'Dewi Google',
                'email' => 'DEWI@EXAMPLE.COM',
                'email_verified' => true,
                'picture' => 'https://lh3.googleusercontent.com/a/dewi',
            ], 200),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'link-state',
            'google_oauth_code_verifier' => 'link-verifier',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=link-state&code=link-code');

        $response->assertRedirect(route('destinations.index'));
        $this->assertAuthenticatedAs($existingUser);
        $this->assertSame(1, User::query()->count());

        $existingUser->refresh();
        $this->assertSame('google-sub-dewi', $existingUser->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/dewi', $existingUser->google_avatar);
        $this->assertNotNull($existingUser->email_verified_at);
        $this->assertTrue($existingUser->hasPassword());
    }

    public function test_callback_rejects_unverified_google_email(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        User::factory()->create(['email' => 'target@example.com']);

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response(['access_token' => 'unverified-token'], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => 'google-sub-unverified',
                'name' => 'Attacker',
                'email' => 'target@example.com',
                'email_verified' => false,
            ], 200),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'state-123',
            'google_oauth_code_verifier' => 'verifier-123',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=state-123&code=code-123');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Alamat email pada akun Google Anda belum terverifikasi.');
        $this->assertGuest();
        $this->assertNull(User::query()->where('email', 'target@example.com')->first()?->google_id);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'google_auth_failed',
            'category' => 'security',
            'status' => 'warning',
            'email' => 'target@example.com',
        ]);
    }

    public function test_callback_rejects_invalid_or_missing_state_parameter(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        $response = $this->withSession([
            'google_oauth_state' => 'expected-state',
            'google_oauth_code_verifier' => 'verifier-123',
            'google_oauth_intent' => 'register',
        ])->get('/auth/google/callback?state=tampered-state&code=code-123');

        $response->assertRedirect(route('register'));
        $response->assertSessionHas('error', 'Sesi autentikasi Google tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'google_auth_failed',
            'category' => 'security',
            'status' => 'warning',
        ]);
    }

    public function test_callback_handles_user_cancellation_error(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        $response = $this->withSession([
            'google_oauth_state' => 'state-cancel',
            'google_oauth_code_verifier' => 'verifier-cancel',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?error=access_denied');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Proses masuk dengan Google dibatalkan.');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'google_auth_failed',
            'category' => 'auth',
            'status' => 'failed',
        ]);
    }

    public function test_callback_handles_token_exchange_failure_and_connection_error(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::failedConnection(),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'state-fail',
            'google_oauth_code_verifier' => 'verifier-fail',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=state-fail&code=bad-code');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Gagal memverifikasi akun Google Anda. Silakan coba lagi beberapa saat lagi.');
        $this->assertGuest();
    }

    public function test_callback_blocks_login_for_locked_account(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        $lockedUser = User::factory()->create([
            'email' => 'locked@example.com',
        ]);
        $lockedUser->forceFill([
            'google_id' => 'google-locked-sub',
            'failed_login_attempts' => User::MAX_FAILED_LOGIN_ATTEMPTS,
            'locked_until' => now()->addMinutes(10),
        ])->save();

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response(['access_token' => 'locked-token'], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => 'google-locked-sub',
                'name' => 'Locked User',
                'email' => 'locked@example.com',
                'email_verified' => true,
            ], 200),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'locked-state',
            'google_oauth_code_verifier' => 'locked-verifier',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=locked-state&code=locked-code');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $lockedUser->id,
            'event' => 'login_blocked',
            'category' => 'security',
            'status' => 'warning',
        ]);
    }

    public function test_callback_rejects_mismatched_google_id_for_already_linked_account(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        $linkedUser = User::factory()->create(['email' => 'linked@example.com']);
        $linkedUser->forceFill(['google_id' => 'original-google-sub'])->save();

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response(['access_token' => 'mismatch-token'], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => 'different-google-sub',
                'name' => 'Other Google',
                'email' => 'linked@example.com',
                'email_verified' => true,
            ], 200),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'mismatch-state',
            'google_oauth_code_verifier' => 'mismatch-verifier',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=mismatch-state&code=mismatch-code');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Email ini sudah terhubung dengan akun Google lain.');
        $this->assertGuest();
    }

    public function test_google_only_user_cannot_login_with_password_until_setting_one_on_profile(): void
    {
        $user = User::factory()->googleOnly()->create([
            'email' => 'googleonly@example.com',
        ]);

        // Password login must fail safely without server error
        $this->post('/login', [
            'email' => 'googleonly@example.com',
            'password' => 'any-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Profile page shows Google badge and password creation form
        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Terhubung Google')
            ->assertSee('Buat Kata Sandi Akun');

        // Revoking all other sessions prompts to create password first
        $this->actingAs($user)
            ->post('/profile/sessions/revoke-others', [])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('error');

        // User can set initial password without current_password
        $this->actingAs($user)
            ->put('/profile/password', [
                'password' => 'MyNewPass123!',
                'password_confirmation' => 'MyNewPass123!',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->hasPassword());
        $this->assertTrue(Hash::check('MyNewPass123!', (string) $user->password));

        $log = AuditLog::query()
            ->where('user_id', $user->id)
            ->where('event', 'password_changed')
            ->first();
        $this->assertNotNull($log);

        // Once password is set, subsequent password updates require current_password
        $this->actingAs($user)
            ->put('/profile/password', [
                'password' => 'AnotherPass456!',
                'password_confirmation' => 'AnotherPass456!',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_login_intent_automatically_registers_new_google_user(): void
    {
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response([
                'access_token' => 'google-login-signup-token',
                'token_type' => 'Bearer',
            ], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => 'google-new-via-login-sub',
                'name' => 'Andi Pratama',
                'email' => 'andi.pratama@gmail.com',
                'email_verified' => true,
                'picture' => 'https://lh3.googleusercontent.com/a/andi-avatar',
            ], 200),
        ]);

        $response = $this->withSession([
            'google_oauth_state' => 'login-intent-state',
            'google_oauth_code_verifier' => 'login-intent-verifier',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=login-intent-state&code=login-intent-code');

        $response->assertRedirect(route('destinations.index'));
        $response->assertSessionHas('success');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'andi.pratama@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Andi Pratama', $user->name);
        $this->assertSame('user', $user->role);
        $this->assertSame('google-new-via-login-sub', $user->google_id);
        $this->assertFalse($user->hasPassword());
    }

    public function test_google_user_with_database_session_stays_authenticated_after_creating_first_password(): void
    {
        config(['session.driver' => 'database']);
        $this->configureGoogleOAuth();
        Http::preventStrayRequests();

        Http::fake([
            GoogleOAuthService::TOKEN_URL => Http::response(['access_token' => 'db-session-token'], 200),
            GoogleOAuthService::USERINFO_URL => Http::response([
                'sub' => 'google-db-session-sub',
                'name' => 'Sinta Dewi',
                'email' => 'sinta@example.com',
                'email_verified' => true,
            ], 200),
        ]);

        $callbackResponse = $this->withSession([
            'google_oauth_state' => 'db-state',
            'google_oauth_code_verifier' => 'db-verifier',
            'google_oauth_intent' => 'login',
        ])->get('/auth/google/callback?state=db-state&code=db-code');

        $callbackResponse->assertRedirect(route('destinations.index'));

        $user = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $sessionId = DB::table('sessions')->where('user_id', $user->id)->value('id');
        $this->assertNotNull($sessionId);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());

        // Set initial password using the active database session
        $this->withCookie(config('session.cookie'), $sessionId)
            ->put('/profile/password', [
                'password' => 'FirstSecret123!',
                'password_confirmation' => 'FirstSecret123!',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $newSessionId = DB::table('sessions')->where('user_id', $user->id)->value('id');
        $this->assertNotNull($newSessionId);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());

        // Subsequent authenticated request with AuthenticateSession middleware succeeds
        $this->withCookie(config('session.cookie'), $newSessionId)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Ganti Kata Sandi Aman');
    }

    public function test_admin_can_update_google_only_user_without_setting_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $googleUser = User::factory()->googleOnly('google-admin-edit-sub')->create([
            'name' => 'Wisatawan Google',
            'email' => 'google.user@example.com',
            'role' => 'user',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $googleUser), [
                'name' => 'Wisatawan Google Updated',
                'email' => 'google.user@example.com',
                'role' => 'user',
                'password' => '',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $googleUser->refresh();
        $this->assertSame('Wisatawan Google Updated', $googleUser->name);
        $this->assertSame('google-admin-edit-sub', $googleUser->google_id);
        $this->assertFalse($googleUser->hasPassword());
    }

    public function test_avatar_url_prefers_local_avatar_and_falls_back_to_google_avatar(): void
    {
        $user = User::factory()->googleOnly(
            googleAvatar: 'https://lh3.googleusercontent.com/a/photo-123'
        )->create([
            'avatar' => null,
        ]);

        $this->assertSame('https://lh3.googleusercontent.com/a/photo-123', $user->avatarUrl());

        $user->avatar = 'avatars/custom.jpg';
        $this->assertSame(asset('storage/avatars/custom.jpg'), $user->avatarUrl());

        // Non-HTTPS external avatar is ignored
        $user->avatar = null;
        $user->google_avatar = 'javascript:alert(1)';
        $this->assertNull($user->avatarUrl());
    }
}
