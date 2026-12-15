<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityBruteForceAndAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_includes_password_strength_meter_component(): void
    {
        $response = $this->get('/register');

        $response->assertOk();
        $response->assertSee('data-password-strength-wrapper', false);
        $response->assertSee('data-password-strength-bar', false);
        $response->assertSee('Kekuatan Kata Sandi');
    }

    public function test_login_success_and_logout_record_audit_logs_with_ip_and_user_agent(): void
    {
        $user = User::factory()->create([
            'email' => 'traveler@example.com',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'user',
        ]);

        $this->withServerVariables([
            'REMOTE_ADDR' => '103.55.66.77',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/122.0.0.0 Safari/537.36',
        ])->post('/login', [
            'email' => 'traveler@example.com',
            'password' => 'ValidPass123!',
        ])->assertRedirect('/destinations');

        $loginLog = AuditLog::where('user_id', $user->id)->where('event', 'login_success')->first();
        $this->assertNotNull($loginLog);
        $this->assertSame('103.55.66.77', $loginLog->ip_address);
        $this->assertStringContainsString('Chrome/122.0.0.0', (string) $loginLog->user_agent);
        $this->assertSame('success', $loginLog->status);

        $user->refresh();
        $this->assertSame(0, $user->failed_login_attempts);
        $this->assertSame('103.55.66.77', $user->last_login_ip);
        $this->assertNotNull($user->last_login_at);

        $this->post('/logout')->assertRedirect('/');
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'event' => 'logout',
            'category' => 'auth',
            'status' => 'success',
        ]);
    }

    public function test_failed_logins_across_rotating_ips_trigger_temporary_account_lockout(): void
    {
        $user = User::factory()->create([
            'email' => 'target@example.com',
            'password' => Hash::make('CorrectPass123!'),
            'role' => 'user',
        ]);

        // 4 failed attempts from 4 distinct IPs (bypasses per-IP throttle)
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$attempt}"])
                ->post('/login', [
                    'email' => 'target@example.com',
                    'password' => 'WrongPass!',
                ])
                ->assertSessionHasErrors(['email' => 'Email atau password yang Anda masukkan salah.']);
        }

        $user->refresh();
        $this->assertSame(4, $user->failed_login_attempts);
        $this->assertFalse($user->isLocked());

        // 5th consecutive failure from another IP triggers temporary lockout
        $lockResponse = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.5'])
            ->post('/login', [
                'email' => 'target@example.com',
                'password' => 'WrongPass!',
            ]);

        $lockResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('ditangguhkan sementara', session('errors')->first('email'));

        $user->refresh();
        $this->assertTrue($user->isLocked());
        $this->assertSame(5, $user->failed_login_attempts);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'event' => 'account_locked',
            'category' => 'security',
            'status' => 'warning',
        ]);

        // Even with the CORRECT password from a fresh IP, login is blocked while locked
        $blockedResponse = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.6'])
            ->post('/login', [
                'email' => 'target@example.com',
                'password' => 'CorrectPass123!',
            ]);

        $blockedResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('ditangguhkan sementara', session('errors')->first('email'));
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'event' => 'login_blocked',
            'status' => 'warning',
        ]);

        // After lockout window expires (15+ minutes), user can log in again and counter resets
        $this->travel(User::LOCKOUT_DURATION_MINUTES + 1)->minutes();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->post('/login', [
                'email' => 'target@example.com',
                'password' => 'CorrectPass123!',
            ])
            ->assertRedirect('/destinations');

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertFalse($user->isLocked());
        $this->assertSame(0, $user->failed_login_attempts);
    }

    public function test_failed_login_for_unknown_email_still_records_audit_log(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.88'])
            ->post('/login', [
                'email' => 'ghost@example.com',
                'password' => 'somepass',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'email' => 'ghost@example.com',
            'event' => 'login_failed',
            'status' => 'failed',
            'ip_address' => '203.0.113.88',
        ]);
    }

    public function test_admin_data_modifications_record_audit_logs_without_leaking_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $targetUser = User::factory()->create([
            'name' => 'Target User',
            'email' => 'target-admin@example.com',
            'role' => 'user',
        ]);
        $targetUser->forceFill([
            'failed_login_attempts' => 5,
            'locked_until' => now()->addMinutes(15),
        ])->save();

        // Admin unlocks account
        $this->actingAs($admin)
            ->post("/admin/users/{$targetUser->id}/unlock")
            ->assertRedirect('/admin/users');

        $this->assertFalse($targetUser->fresh()->isLocked());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'admin_user_unlocked',
            'category' => 'admin',
        ]);

        // Admin updates user including password
        $this->actingAs($admin)->put("/admin/users/{$targetUser->id}", [
            'name' => 'Target Updated',
            'email' => $targetUser->email,
            'role' => 'admin',
            'password' => 'SuperSecretReset99!',
        ])->assertRedirect('/admin/users');

        $updateLog = AuditLog::where('event', 'admin_user_updated')->latest('id')->first();
        $this->assertNotNull($updateLog);
        $this->assertSame($admin->id, $updateLog->user_id);
        $this->assertTrue($updateLog->metadata['password_changed'] ?? false);
        $this->assertStringNotContainsString('SuperSecretReset99!', json_encode($updateLog->metadata));

        // Admin creates, updates, and deletes destination
        $this->actingAs($admin)->post('/admin/destinations', [
            'name' => 'Pantai Sanur',
            'category' => 'pantai',
            'description' => 'Pantai tenang untuk matahari terbit.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6783,
            'longitude' => 115.2618,
        ])->assertRedirect('/admin/destinations');

        $destination = Destination::where('slug', 'pantai-sanur')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'admin_destination_created',
            'category' => 'admin',
            'auditable_id' => $destination->id,
        ]);

        $this->actingAs($admin)->put("/admin/destinations/{$destination->slug}", [
            'name' => 'Pantai Sanur Bali',
            'category' => 'pantai',
            'description' => 'Diperbarui oleh admin.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6783,
            'longitude' => 115.2618,
        ])->assertRedirect('/admin/destinations');

        $destination->refresh();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'admin_destination_updated',
            'category' => 'admin',
            'auditable_id' => $destination->id,
        ]);

        // Admin moderates review & itinerary
        $review = Review::create([
            'user_id' => $targetUser->id,
            'destination_id' => $destination->id,
            'rating' => 2,
            'comment' => 'Komentar moderasi',
        ]);
        $itinerary = Itinerary::create([
            'user_id' => $targetUser->id,
            'title' => 'Trip Uji Audit',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
        ]);

        $this->actingAs($admin)->delete("/admin/reviews/{$review->id}")->assertRedirect('/admin/reviews');
        $this->actingAs($admin)->delete("/admin/itineraries/{$itinerary->id}")->assertRedirect('/admin/itineraries');
        $this->actingAs($admin)->delete("/admin/destinations/{$destination->slug}")->assertRedirect('/admin/destinations');
        $this->actingAs($admin)->delete("/admin/users/{$targetUser->id}")->assertRedirect('/admin/users');

        foreach (['admin_review_deleted', 'admin_itinerary_deleted', 'admin_destination_deleted', 'admin_user_deleted'] as $event) {
            $this->assertDatabaseHas('audit_logs', [
                'user_id' => $admin->id,
                'event' => $event,
                'category' => 'admin',
            ]);
        }
    }

    public function test_only_admins_can_view_and_filter_system_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($user)->post("/admin/users/{$admin->id}/unlock")->assertForbidden();

        AuditLog::record(
            event: 'login_failed',
            description: 'Percobaan login mencurigakan.',
            user: $user,
            category: 'auth',
            status: 'failed',
            email: $user->email,
        );

        $response = $this->actingAs($admin)->get('/admin/audit-logs?category=auth&status=failed');

        $response->assertOk();
        $response->assertSee('Sistem Audit Log Aktivitas Keamanan');
        $response->assertSee('Percobaan login mencurigakan.');
    }

    public function test_registration_rejects_case_variant_duplicate_email_without_server_error(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->post('/register', [
            'name' => 'Duplicate Case',
            'email' => 'EXISTING@EXAMPLE.COM',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame(1, User::whereRaw('LOWER(email) = ?', ['existing@example.com'])->count());
    }

    public function test_lockout_resets_cleanly_at_exact_expiry_timestamp(): void
    {
        $exactBoundary = Carbon::create(2026, 12, 15, 10, 0, 0);
        Carbon::setTestNow($exactBoundary);

        try {
            $user = User::factory()->create([
                'email' => 'boundary@example.com',
                'password' => Hash::make('CorrectPass123!'),
            ]);
            $user->forceFill([
                'failed_login_attempts' => User::MAX_FAILED_LOGIN_ATTEMPTS,
                'locked_until' => $exactBoundary,
            ])->save();

            // At exact expiry moment (0 microseconds), account is no longer locked; a single wrong attempt should count as 1, not immediately re-lock
            $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.70'])
                ->post('/login', [
                    'email' => 'boundary@example.com',
                    'password' => 'WrongPass!',
                ]);

            $response->assertSessionHasErrors(['email' => 'Email atau password yang Anda masukkan salah.']);
            $user->refresh();
            $this->assertSame(1, $user->failed_login_attempts);
            $this->assertFalse($user->isLocked());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_unlock_allows_immediate_login_from_same_ip_after_lockout(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'email' => 'unlockme@example.com',
            'password' => Hash::make('CorrectPass123!'),
            'role' => 'user',
        ]);

        // 5 consecutive failures from the same IP trigger both DB lockout and per-IP RateLimiter
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
                ->post('/login', [
                    'email' => 'unlockme@example.com',
                    'password' => 'WrongPass!',
                ]);
        }

        $this->assertTrue($user->fresh()->isLocked());

        // Admin unlocks user immediately
        $this->actingAs($admin)
            ->post("/admin/users/{$user->id}/unlock")
            ->assertRedirect('/admin/users');

        auth()->logout();

        // User can immediately log in from the same IP without waiting 60s for RateLimiter
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
            ->post('/login', [
                'email' => 'unlockme@example.com',
                'password' => 'CorrectPass123!',
            ])
            ->assertRedirect('/destinations');

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_password_reset_and_user_deletion_cleanup_sessions_and_avatar(): void
    {
        config(['session.driver' => 'database']);
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $avatarPath = UploadedFile::fake()->image('victim.jpg')->store('avatars', 'public');
        $target = User::factory()->create([
            'email' => 'cleanup@example.com',
            'avatar' => $avatarPath,
            'role' => 'user',
        ]);

        DB::table('sessions')->insert([
            'id' => 'target-active-session',
            'user_id' => $target->id,
            'ip_address' => '103.10.10.10',
            'user_agent' => 'Mozilla/5.0 (Linux) Chrome/124.0',
            'payload' => base64_encode('target'),
            'last_activity' => now()->timestamp,
        ]);

        // Admin resets target's password -> target's DB sessions are purged
        $this->actingAs($admin)
            ->put("/admin/users/{$target->id}", [
                'name' => $target->name,
                'email' => 'CLEANUP@EXAMPLE.COM',
                'role' => 'user',
                'password' => 'ResetByAdmin123!',
            ])
            ->assertRedirect('/admin/users');

        $this->assertSame('cleanup@example.com', $target->fresh()->email);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-active-session']);

        // Re-insert session and delete target -> both avatar and sessions are cleaned up
        DB::table('sessions')->insert([
            'id' => 'target-before-delete',
            'user_id' => $target->id,
            'ip_address' => '103.10.10.10',
            'user_agent' => 'Mozilla/5.0 (Linux) Chrome/124.0',
            'payload' => base64_encode('target'),
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/users/{$target->id}")
            ->assertRedirect('/admin/users');

        Storage::disk('public')->assertMissing($avatarPath);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-before-delete']);
    }
}
