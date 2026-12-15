<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    public function test_profile_displays_only_authenticated_users_active_sessions(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('ValidPass123!'),
        ]);
        $otherUser = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'ValidPass123!',
        ])->assertRedirect('/destinations');

        $currentSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');
        $this->assertNotNull($currentSessionId);

        DB::table('sessions')->insert([
            [
                'id' => 'user-desktop-session',
                'user_id' => $user->id,
                'ip_address' => '103.10.20.30',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
                'payload' => base64_encode('payload'),
                'last_activity' => now()->subMinutes(5)->timestamp,
            ],
            [
                'id' => 'other-user-session',
                'user_id' => $otherUser->id,
                'ip_address' => '198.51.100.44',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/121.0',
                'payload' => base64_encode('payload'),
                'last_activity' => now()->subMinutes(2)->timestamp,
            ],
        ]);

        $response = $this->withCookie(config('session.cookie'), $currentSessionId)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Perangkat Ini');
        $response->assertSee('103.10.20.30');
        $response->assertSee('macOS');
        $response->assertSee('Chrome');
        $response->assertDontSee('198.51.100.44');
    }

    public function test_user_can_revoke_all_other_device_sessions_with_valid_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('MySecret123!'),
        ]);
        $otherUser = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'MySecret123!',
        ])->assertRedirect('/destinations');

        $currentSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');
        $this->assertNotNull($currentSessionId);

        DB::table('sessions')->insert([
            [
                'id' => 'other-device-phone',
                'user_id' => $user->id,
                'ip_address' => '203.0.113.10',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1',
                'payload' => base64_encode('phone'),
                'last_activity' => now()->subMinutes(10)->timestamp,
            ],
            [
                'id' => 'other-device-laptop',
                'user_id' => $user->id,
                'ip_address' => '203.0.113.11',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edg/120.0.0.0',
                'payload' => base64_encode('laptop'),
                'last_activity' => now()->subMinutes(20)->timestamp,
            ],
            [
                'id' => 'stranger-session',
                'user_id' => $otherUser->id,
                'ip_address' => '198.51.100.99',
                'user_agent' => 'Mozilla/5.0 (Linux) Firefox/120.0',
                'payload' => base64_encode('stranger'),
                'last_activity' => now()->timestamp,
            ],
        ]);

        $response = $this->withCookie(config('session.cookie'), $currentSessionId)
            ->post('/profile/sessions/revoke-others', [
                'revoke_password' => 'MySecret123!',
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('success');

        // Current session and other user's session remain; user's other sessions are deleted
        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId, 'user_id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['id' => 'stranger-session']);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-phone']);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-laptop']);

        // User stays authenticated on current device on the next request
        $this->withCookie(config('session.cookie'), $currentSessionId)
            ->get('/profile')
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'event' => 'sessions_revoked',
            'category' => 'security',
        ]);
    }

    public function test_revoke_other_sessions_requires_valid_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('MySecret123!'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'MySecret123!',
        ])->assertRedirect('/destinations');

        $currentSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');

        DB::table('sessions')->insert([
            'id' => 'other-device-session',
            'user_id' => $user->id,
            'ip_address' => '203.0.113.50',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0)',
            'payload' => base64_encode('payload'),
            'last_activity' => now()->timestamp,
        ]);

        $response = $this->withCookie(config('session.cookie'), $currentSessionId)
            ->post('/profile/sessions/revoke-others', [
                'revoke_password' => 'WrongPassword!',
            ]);

        $response->assertSessionHasErrors('revoke_password');
        $this->assertDatabaseHas('sessions', ['id' => 'other-device-session']);
    }

    public function test_user_can_revoke_single_other_session_but_not_another_users_session(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('MySecret123!'),
        ]);
        $otherUser = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'MySecret123!',
        ])->assertRedirect('/destinations');

        $currentSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');

        DB::table('sessions')->insert([
            [
                'id' => 'my-other-session',
                'user_id' => $user->id,
                'ip_address' => '203.0.113.15',
                'user_agent' => 'Mozilla/5.0 (Android 14; Mobile)',
                'payload' => base64_encode('payload'),
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'victim-session-id',
                'user_id' => $otherUser->id,
                'ip_address' => '198.51.100.77',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0)',
                'payload' => base64_encode('payload'),
                'last_activity' => now()->timestamp,
            ],
        ]);

        // Revoking own other session succeeds
        $this->withCookie(config('session.cookie'), $currentSessionId)
            ->delete('/profile/sessions/my-other-session')
            ->assertRedirect('/profile')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => 'my-other-session']);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'event' => 'session_revoked',
        ]);

        // Attempting IDOR delete of another user's session fails safely
        $this->withCookie(config('session.cookie'), $currentSessionId)
            ->delete('/profile/sessions/victim-session-id')
            ->assertRedirect('/profile')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sessions', ['id' => 'victim-session-id']);
    }

    public function test_user_cannot_revoke_current_session_via_single_session_endpoint(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('MySecret123!'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'MySecret123!',
        ])->assertRedirect('/destinations');

        $currentSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');
        $this->assertNotNull($currentSessionId);

        $this->withCookie(config('session.cookie'), $currentSessionId)
            ->delete("/profile/sessions/{$currentSessionId}")
            ->assertRedirect('/profile')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId]);
    }

    public function test_expired_sessions_are_not_shown_as_active_sessions(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('MySecret123!'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'MySecret123!',
        ])->assertRedirect('/destinations');

        $currentSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');

        DB::table('sessions')->insert([
            'id' => 'expired-zombie-session',
            'user_id' => $user->id,
            'ip_address' => '198.51.100.200',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Firefox/120.0',
            'payload' => base64_encode('expired'),
            'last_activity' => now()->subMinutes((int) config('session.lifetime', 120) + 10)->timestamp,
        ]);

        $response = $this->withCookie(config('session.cookie'), $currentSessionId)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('1 Sesi Terdeteksi');
        $response->assertDontSee('198.51.100.200');
    }

    public function test_non_database_session_driver_does_not_display_stale_database_session_rows(): void
    {
        $user = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'stale-db-session',
            'user_id' => $user->id,
            'ip_address' => '203.0.113.222',
            'user_agent' => 'Mozilla/5.0 (Linux) Chrome/120.0',
            'payload' => base64_encode('stale'),
            'last_activity' => now()->timestamp,
        ]);

        config(['session.driver' => 'array']);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk();
        $response->assertDontSee('203.0.113.222');
        $response->assertSee('Driver sesi saat ini bukan database');
    }

    public function test_two_real_sessions_evict_second_device_cookie_on_revoke_others(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('DualDevice123!'),
        ]);

        // Device 1 logs in
        $this->withServerVariables(['REMOTE_ADDR' => '103.1.1.1', 'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X) Chrome/124.0'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'DualDevice123!',
            ])->assertRedirect('/destinations');

        $device1SessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('ip_address', '103.1.1.1')
            ->value('id');
        $this->assertNotNull($device1SessionId);

        // Reset in-memory auth/session state to simulate an independent Device 2 browser
        $this->flushSession();
        auth()->logout();
        // Re-login Device 2 cleanly via fresh request without Device 1 cookie
        // Note: auth()->logout() above flushed in-memory guard; ensure Device 1 row still exists
        $this->assertDatabaseHas('sessions', ['id' => $device1SessionId, 'user_id' => $user->id]);

        $this->withServerVariables(['REMOTE_ADDR' => '103.2.2.2', 'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile Safari/604.1'])
            ->withCookies([])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'DualDevice123!',
            ])->assertRedirect('/destinations');

        $device2SessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('ip_address', '103.2.2.2')
            ->value('id');
        $this->assertNotNull($device2SessionId);
        $this->assertNotSame($device1SessionId, $device2SessionId);

        // Device 1 revokes all other sessions
        auth()->forgetGuards();
        $this->withCookie(config('session.cookie'), $device1SessionId)
            ->post('/profile/sessions/revoke-others', [
                'revoke_password' => 'DualDevice123!',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('success');

        // Device 1 stays authenticated
        app('session.store')->flush();
        auth()->forgetGuards();
        $this->withCookie(config('session.cookie'), $device1SessionId)
            ->get('/profile')
            ->assertOk();

        // Device 2 is evicted and redirected to /login
        app('session.store')->flush();
        auth()->forgetGuards();
        $this->withCookie(config('session.cookie'), $device2SessionId)
            ->get('/profile')
            ->assertRedirect('/login');
    }
}
