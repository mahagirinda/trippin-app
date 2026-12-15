<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_profile_endpoints(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->put('/profile', ['name' => 'Hacker'])->assertRedirect('/login');
        $this->put('/profile/password', [])->assertRedirect('/login');
        $this->post('/profile/sessions/revoke-others', [])->assertRedirect('/login');
        $this->delete('/profile/sessions/fake-session-id')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_profile_and_escapes_dangerous_content(): void
    {
        $user = User::factory()->create([
            'name' => "Maha <script>alert('xss')</script>",
            'bio' => '<img src=x onerror=alert(1)>',
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk();
        $response->assertSee('Informasi Profil & Avatar', false);
        $response->assertSee('Ganti Kata Sandi Aman');
        $response->assertSee('Session Manager');
        $response->assertSee('Riwayat Login');
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_user_can_update_profile_details_and_cannot_escalate_privileges(): void
    {
        $user = User::factory()->create([
            'name' => 'Wisatawan Lama',
            'email' => 'lama@example.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->put('/profile', [
            'name' => 'Wisatawan Baru',
            'email' => 'Baru@Example.com',
            'phone' => '+62 812-3456-7890',
            'bio' => 'Suka mendaki gunung dan pantai.',
            'role' => 'admin',
            'failed_login_attempts' => 99,
        ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Wisatawan Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame('+62 812-3456-7890', $user->phone);
        $this->assertSame('Suka mendaki gunung dan pantai.', $user->bio);
        $this->assertSame('user', $user->role);
        $this->assertSame(0, $user->failed_login_attempts);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'event' => 'profile_updated',
            'category' => 'profile',
            'status' => 'success',
        ]);
    }

    public function test_profile_update_validates_duplicate_email_and_invalid_phone(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['email' => 'mine@example.com']);

        $response = $this->actingAs($user)->put('/profile', [
            'name' => '',
            'email' => 'taken@example.com',
            'phone' => 'invalid-phone@@@',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'phone']);
        $this->assertSame('mine@example.com', $user->fresh()->email);
    }

    public function test_user_can_upload_replace_and_remove_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user']);
        $firstAvatar = UploadedFile::fake()->image('avatar1.jpg', 200, 200);

        $this->actingAs($user)
            ->put('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $firstAvatar,
            ])
            ->assertRedirect('/profile');

        $user->refresh();
        $firstPath = $user->avatar;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // Replace avatar and ensure old file is removed
        $secondAvatar = UploadedFile::fake()->image('avatar2.png', 200, 200);

        $this->actingAs($user)
            ->put('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $secondAvatar,
            ])
            ->assertRedirect('/profile');

        $user->refresh();
        $secondPath = $user->avatar;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Remove avatar explicitly
        $this->actingAs($user)
            ->put('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'remove_avatar' => '1',
            ])
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertNull($user->avatar);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_avatar_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $maliciousFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');

        $response = $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $maliciousFile,
        ]);

        $response->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar);
    }

    public function test_user_can_change_password_when_verifying_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPass123!'),
        ]);

        $response = $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'OldPass123!',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecurePass456!', $user->password));
        $this->assertFalse(Hash::check('OldPass123!', $user->password));

        $log = AuditLog::where('user_id', $user->id)
            ->where('event', 'password_changed')
            ->first();
        $this->assertNotNull($log);
        $this->assertSame('security', $log->category);
    }

    public function test_password_change_fails_with_wrong_current_password_or_same_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentPass123!'),
        ]);

        // Wrong current password
        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'WrongOldPass!',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])->assertSessionHasErrors('current_password');

        // Same password as current password
        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'CurrentPass123!',
            'password' => 'CurrentPass123!',
            'password_confirmation' => 'CurrentPass123!',
        ])->assertSessionHasErrors('password');

        // Password remains unchanged
        $this->assertTrue(Hash::check('CurrentPass123!', $user->fresh()->password));
    }

    public function test_profile_update_rejects_case_variant_duplicate_email_without_server_error(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['email' => 'mine@example.com']);

        $response = $this->actingAs($user)->put('/profile', [
            'name' => $user->name,
            'email' => 'TAKEN@EXAMPLE.COM',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame('mine@example.com', $user->fresh()->email);
    }

    public function test_password_change_with_database_session_destroys_old_session_and_invalidates_other_devices(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create([
            'password' => Hash::make('OldPass123!'),
        ]);

        // Log in on current device
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'OldPass123!',
        ])->assertRedirect('/destinations');

        $oldCurrentSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');
        $this->assertNotNull($oldCurrentSessionId);

        // Simulate another active device session
        DB::table('sessions')->insert([
            'id' => 'other-device-before-pw-change',
            'user_id' => $user->id,
            'ip_address' => '203.0.113.55',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/122.0.0.0',
            'payload' => base64_encode('other'),
            'last_activity' => now()->timestamp,
        ]);

        $response = $this->withCookie(config('session.cookie'), $oldCurrentSessionId)
            ->put('/profile/password', [
                'current_password' => 'OldPass123!',
                'password' => 'BrandNewPass456!',
                'password_confirmation' => 'BrandNewPass456!',
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('success');

        // Old session ID must be destroyed (no ghost duplicate session) and other devices cleared
        $this->assertDatabaseMissing('sessions', ['id' => $oldCurrentSessionId]);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-before-pw-change']);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());

        // New current session stays authenticated on the redirected GET /profile
        $newSessionId = DB::table('sessions')
            ->where('user_id', $user->id)
            ->value('id');
        $this->assertNotNull($newSessionId);
        $this->assertNotSame($oldCurrentSessionId, $newSessionId);

        $this->withCookie(config('session.cookie'), $newSessionId)
            ->get('/profile')
            ->assertOk();
    }
}
