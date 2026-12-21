<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadCount(['itineraries', 'reviews', 'favorites']);

        $sessions = $this->getActiveSessions($request, $user);

        $auditLogs = AuditLog::query()
            ->where('user_id', $user->id)
            ->latest()
            ->latest('id')
            ->limit(20)
            ->get();

        $usesDatabaseSession = config('session.driver') === 'database';

        return view('profile.show', compact('user', 'sessions', 'auditLogs', 'usesDatabaseSession'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $user->name = $validated['name'];
        $user->email = Str::lower($validated['email']);
        $user->phone = $validated['phone'] ?? null;
        $user->bio = $validated['bio'] ?? null;

        if ($request->boolean('remove_avatar') && ! $request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $changedFields = array_keys($user->getDirty());
        $user->save();

        if (! empty($changedFields)) {
            AuditLog::record(
                event: 'profile_updated',
                description: 'Pengguna memperbarui data profil pribadi.',
                user: $user,
                category: 'profile',
                status: 'success',
                auditable: $user,
                metadata: ['changed_fields' => $changedFields],
                request: $request,
            );
        }

        return redirect()->route('profile.show')
            ->with('success', 'Profil Anda berhasil diperbarui!');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $wasCreatingPassword = ! $user->hasPassword();
        $hadRememberCookie = $request->cookies->has(Auth::getRecallerName());

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        if ($hadRememberCookie) {
            Auth::login($user, true);
        } else {
            $request->session()->regenerate(true);
        }

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        AuditLog::record(
            event: 'password_changed',
            description: $wasCreatingPassword
                ? 'Pengguna berhasil membuat kata sandi baru untuk akun Google.'
                : 'Pengguna berhasil mengganti kata sandi akun.',
            user: $user,
            category: 'security',
            status: 'success',
            auditable: $user,
            request: $request,
        );

        return redirect()->route('profile.show')
            ->with('success', $wasCreatingPassword
                ? 'Kata sandi akun berhasil dibuat. Kini Anda juga dapat masuk menggunakan email dan kata sandi.'
                : 'Kata sandi Anda berhasil diperbarui dengan aman.');
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasPassword()) {
            return redirect()->route('profile.show')
                ->with('error', 'Buat kata sandi akun terlebih dahulu sebelum mencabut semua sesi perangkat lain sekaligus.');
        }

        $validated = $request->validate([
            'revoke_password' => ['required', 'string', 'current_password'],
        ], [
            'revoke_password.required' => 'Masukkan kata sandi Anda untuk mengonfirmasi keluar dari semua perangkat lain.',
            'revoke_password.current_password' => 'Kata sandi konfirmasi tidak sesuai.',
        ]);

        $currentSessionId = $request->session()->getId();

        Auth::logoutOtherDevices($validated['revoke_password']);

        $deletedCount = 0;

        if (config('session.driver') === 'database') {
            $deletedCount = DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        AuditLog::record(
            event: 'sessions_revoked',
            description: "Pengguna mencabut semua sesi login di perangkat lain ({$deletedCount} sesi dihentikan).",
            user: $user,
            category: 'security',
            status: 'success',
            auditable: $user,
            metadata: ['revoked_count' => $deletedCount],
            request: $request,
        );

        $message = $deletedCount > 0
            ? "Berhasil keluar dari {$deletedCount} sesi perangkat lain."
            : 'Semua sesi perangkat lain berhasil dicabut.';

        return redirect()->route('profile.show')->with('success', $message);
    }

    public function revokeSession(Request $request, string $sessionId): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (config('session.driver') !== 'database') {
            return redirect()->route('profile.show')
                ->with('error', 'Penghapusan sesi individual hanya tersedia saat menggunakan driver sesi database.');
        }

        if ($sessionId === $request->session()->getId()) {
            return redirect()->route('profile.show')
                ->with('error', 'Gunakan tombol Keluar untuk mengakhiri sesi perangkat saat ini.');
        }

        $deleted = DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('id', $sessionId)
            ->where('user_id', $user->id)
            ->delete();

        if ($deleted === 0) {
            return redirect()->route('profile.show')
                ->with('error', 'Sesi perangkat tidak ditemukan atau sudah berakhir.');
        }

        AuditLog::record(
            event: 'session_revoked',
            description: 'Pengguna mengakhiri salah satu sesi login perangkat lain.',
            user: $user,
            category: 'security',
            status: 'success',
            auditable: $user,
            metadata: ['session_id' => Str::mask($sessionId, '*', 4, -4)],
            request: $request,
        );

        return redirect()->route('profile.show')
            ->with('success', 'Sesi perangkat berhasil diakhiri.');
    }

    /**
     * Retrieve active database sessions for the authenticated user.
     *
     * @return Collection<int, object>
     */
    private function getActiveSessions(Request $request, User $user): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        $currentSessionId = $request->session()->getId();
        $activeThreshold = now()->subMinutes((int) config('session.lifetime', 120))->getTimestamp();

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', $activeThreshold)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $session) use ($currentSessionId): object {
                $lastActive = Carbon::createFromTimestamp((int) $session->last_activity);

                return (object) [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address ?? '-',
                    'user_agent' => $session->user_agent,
                    'agent' => AuditLog::parseUserAgent($session->user_agent),
                    'is_current_device' => $session->id === $currentSessionId,
                    'last_active_at' => $lastActive,
                    'last_active_human' => $lastActive->diffForHumans(),
                ];
            });
    }
}
