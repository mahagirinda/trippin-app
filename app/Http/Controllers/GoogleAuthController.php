<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class GoogleAuthController extends Controller
{
    private const string SESSION_STATE_KEY = 'google_oauth_state';

    private const string SESSION_VERIFIER_KEY = 'google_oauth_code_verifier';

    private const string SESSION_INTENT_KEY = 'google_oauth_intent';

    public function __construct(public GoogleOAuthService $googleOAuth) {}

    public function redirect(Request $request): RedirectResponse
    {
        $intent = $request->query('intent') === 'register' ? 'register' : 'login';

        if (! $this->googleOAuth->isConfigured()) {
            return redirect()->route($intent)
                ->with('error', 'Login dan pendaftaran dengan Google belum dikonfigurasi. Lengkapi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env.');
        }

        $state = $this->googleOAuth->generateState();
        $codeVerifier = $this->googleOAuth->generateCodeVerifier();
        $codeChallenge = $this->googleOAuth->generateCodeChallenge($codeVerifier);

        $request->session()->put([
            self::SESSION_STATE_KEY => $state,
            self::SESSION_VERIFIER_KEY => $codeVerifier,
            self::SESSION_INTENT_KEY => $intent,
        ]);

        return redirect()->away($this->googleOAuth->buildAuthorizationUrl($state, $codeChallenge));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull(self::SESSION_STATE_KEY);
        $codeVerifier = $request->session()->pull(self::SESSION_VERIFIER_KEY);
        $intent = $request->session()->pull(self::SESSION_INTENT_KEY, 'login');
        $fallbackRoute = $intent === 'register' ? 'register' : 'login';

        if ($request->filled('error')) {
            $errorCode = Str::limit((string) $request->query('error'), 100, '');

            AuditLog::record(
                event: 'google_auth_failed',
                description: 'Autentikasi Google dibatalkan atau ditolak oleh pengguna.',
                user: null,
                category: 'auth',
                status: 'failed',
                metadata: [
                    'provider' => 'google',
                    'error' => $errorCode,
                ],
                request: $request,
            );

            $message = $errorCode === 'access_denied'
                ? 'Proses masuk dengan Google dibatalkan.'
                : 'Autentikasi Google tidak dapat diselesaikan. Silakan coba lagi.';

            return redirect()->route($fallbackRoute)->with('error', $message);
        }

        if (! $this->googleOAuth->isConfigured()) {
            return redirect()->route($fallbackRoute)
                ->with('error', 'Login dan pendaftaran dengan Google belum dikonfigurasi.');
        }

        $receivedState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if (
            ! is_string($expectedState)
            || $expectedState === ''
            || ! is_string($codeVerifier)
            || $codeVerifier === ''
            || $code === ''
            || ! hash_equals($expectedState, $receivedState)
        ) {
            AuditLog::record(
                event: 'google_auth_failed',
                description: 'Callback Google ditolak karena token state tidak valid atau kedaluwarsa.',
                user: null,
                category: 'security',
                status: 'warning',
                metadata: [
                    'provider' => 'google',
                    'reason' => 'invalid_state',
                ],
                request: $request,
            );

            return redirect()->route($fallbackRoute)
                ->with('error', 'Sesi autentikasi Google tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
        }

        try {
            $googleUser = $this->googleOAuth->fetchUserFromCode($code, $codeVerifier);
        } catch (Throwable) {
            AuditLog::record(
                event: 'google_auth_failed',
                description: 'Gagal menukar kode otorisasi atau mengambil profil pengguna dari Google.',
                user: null,
                category: 'auth',
                status: 'failed',
                metadata: [
                    'provider' => 'google',
                    'reason' => 'exchange_failed',
                ],
                request: $request,
            );

            return redirect()->route($fallbackRoute)
                ->with('error', 'Gagal memverifikasi akun Google Anda. Silakan coba lagi beberapa saat lagi.');
        }

        if (! $googleUser['email_verified']) {
            AuditLog::record(
                event: 'google_auth_failed',
                description: 'Autentikasi Google ditolak karena alamat email Google belum terverifikasi.',
                user: null,
                category: 'security',
                status: 'warning',
                metadata: [
                    'provider' => 'google',
                    'reason' => 'unverified_email',
                ],
                email: $googleUser['email'],
                request: $request,
            );

            return redirect()->route($fallbackRoute)
                ->with('error', 'Alamat email pada akun Google Anda belum terverifikasi.');
        }

        $normalizedEmail = Str::lower(trim($googleUser['email']));

        $user = User::query()
            ->where('google_id', $googleUser['google_id'])
            ->first();

        if ($user === null) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->first();
        }

        if ($user !== null) {
            return $this->loginExistingUser($request, $user, $googleUser, $fallbackRoute);
        }

        return $this->registerNewUser($request, $googleUser, $normalizedEmail, $fallbackRoute);
    }

    /**
     * @param  array{google_id: string, email: string, email_verified: bool, name: string, avatar: ?string}  $googleUser
     */
    private function loginExistingUser(
        Request $request,
        User $user,
        array $googleUser,
        string $fallbackRoute,
    ): RedirectResponse {
        if ($user->isLocked()) {
            $remainingTime = $this->formatLockoutRemaining($user->lockoutSecondsRemaining());

            AuditLog::record(
                event: 'login_blocked',
                description: 'Percobaan login Google ditolak karena akun sedang ditangguhkan sementara.',
                user: $user,
                category: 'security',
                status: 'warning',
                auditable: $user,
                metadata: [
                    'provider' => 'google',
                    'locked_until' => $user->locked_until?->toIso8601String(),
                    'seconds_remaining' => $user->lockoutSecondsRemaining(),
                ],
                email: $user->email,
                request: $request,
            );

            return redirect()->route('login')
                ->with('error', "Akun Anda ditangguhkan sementara karena terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$remainingTime}.");
        }

        if ($user->google_id !== null && $user->google_id !== $googleUser['google_id']) {
            AuditLog::record(
                event: 'google_auth_failed',
                description: 'Percobaan login Google ditolak karena email sudah terhubung dengan akun Google berbeda.',
                user: $user,
                category: 'security',
                status: 'warning',
                auditable: $user,
                metadata: [
                    'provider' => 'google',
                    'reason' => 'google_id_mismatch',
                ],
                email: $user->email,
                request: $request,
            );

            return redirect()->route($fallbackRoute)
                ->with('error', 'Email ini sudah terhubung dengan akun Google lain.');
        }

        $wasLinked = $user->google_id === null;

        $user->google_id = $googleUser['google_id'];

        if ($googleUser['avatar'] !== null) {
            $user->google_avatar = $googleUser['avatar'];
        }

        if ($user->email_verified_at === null) {
            $user->email_verified_at = now();
        }

        $user->save();
        $user->resetLoginAttempts($request->ip());
        RateLimiter::clear(Str::transliterate(Str::lower($user->email).'|'.$request->ip()));

        Auth::login($user, true);

        AuditLog::record(
            event: 'login_success',
            description: $wasLinked
                ? 'Pengguna masuk dengan Google dan akun berhasil ditautkan.'
                : 'Pengguna berhasil masuk ke sistem menggunakan Google.',
            user: $user,
            category: 'auth',
            status: 'success',
            auditable: $user,
            metadata: [
                'provider' => 'google',
                'account_linked' => $wasLinked,
            ],
            email: $user->email,
            request: $request,
        );

        $flashMessage = $wasLinked
            ? 'Berhasil masuk! Akun Tripin Anda kini terhubung dengan Google.'
            : 'Berhasil masuk menggunakan akun Google.';

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.destinations.index'))
                ->with('success', $flashMessage);
        }

        return redirect()->intended(route('destinations.index'))
            ->with('success', $flashMessage);
    }

    /**
     * @param  array{google_id: string, email: string, email_verified: bool, name: string, avatar: ?string}  $googleUser
     */
    private function registerNewUser(
        Request $request,
        array $googleUser,
        string $normalizedEmail,
        string $fallbackRoute,
    ): RedirectResponse {
        $displayName = $googleUser['name'] !== ''
            ? Str::limit($googleUser['name'], 255, '')
            : Str::before($normalizedEmail, '@');

        $user = new User;
        $user->forceFill([
            'name' => $displayName,
            'email' => $normalizedEmail,
            'email_verified_at' => now(),
            'password' => null,
            'role' => 'user',
            'google_id' => $googleUser['google_id'],
            'google_avatar' => $googleUser['avatar'],
        ]);

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            $existingUser = User::query()
                ->where('google_id', $googleUser['google_id'])
                ->first()
                ?? User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();

            if ($existingUser !== null) {
                return $this->loginExistingUser($request, $existingUser, $googleUser, $fallbackRoute);
            }

            return redirect()->route($fallbackRoute)
                ->with('error', 'Terjadi konflik pendaftaran akun. Silakan coba masuk kembali dengan Google.');
        }

        $user->resetLoginAttempts($request->ip());
        RateLimiter::clear(Str::transliterate($normalizedEmail.'|'.$request->ip()));

        Auth::login($user, true);

        AuditLog::record(
            event: 'register',
            description: 'Akun wisatawan baru berhasil didaftarkan menggunakan Google.',
            user: $user,
            category: 'auth',
            status: 'success',
            auditable: $user,
            metadata: [
                'provider' => 'google',
            ],
            email: $user->email,
            request: $request,
        );

        return redirect()->route('destinations.index')
            ->with('success', 'Pendaftaran dengan Google berhasil! Selamat datang di Tripin.');
    }

    private function formatLockoutRemaining(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} detik";
        }

        $minutes = (int) ceil($seconds / 60);

        return "{$minutes} menit";
    }
}
