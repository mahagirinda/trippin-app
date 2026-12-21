<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(public GoogleOAuthService $googleOAuth) {}

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended(route('destinations.index'));
        }

        return view('auth.login', [
            'googleAuthEnabled' => $this->googleOAuth->isConfigured(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $normalizedEmail = Str::lower($credentials['email']);
        $throttleKey = Str::transliterate($normalizedEmail.'|'.$request->ip());

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($user !== null && $user->isLocked()) {
            $remainingTime = $this->formatLockoutRemaining($user->lockoutSecondsRemaining());

            AuditLog::record(
                event: 'login_blocked',
                description: 'Percobaan login ditolak karena akun sedang ditangguhkan sementara.',
                user: $user,
                category: 'security',
                status: 'warning',
                auditable: $user,
                metadata: [
                    'locked_until' => $user->locked_until?->toIso8601String(),
                    'seconds_remaining' => $user->lockoutSecondsRemaining(),
                ],
                email: $normalizedEmail,
                request: $request,
            );

            return back()->withErrors([
                'email' => "Akun Anda ditangguhkan sementara karena terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$remainingTime}.",
            ])->onlyInput('email');
        }

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            AuditLog::record(
                event: 'login_blocked',
                description: 'Percobaan login ditolak oleh pembatas laju (rate limiter).',
                user: $user,
                category: 'security',
                status: 'warning',
                auditable: $user,
                metadata: ['retry_after_seconds' => $seconds],
                email: $normalizedEmail,
                request: $request,
            );

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $attemptCredentials = [
            'email' => $user?->email ?? $credentials['email'],
            'password' => $credentials['password'],
        ];

        if (Auth::attempt($attemptCredentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            /** @var User $authenticatedUser */
            $authenticatedUser = Auth::user();
            $authenticatedUser->resetLoginAttempts($request->ip());

            AuditLog::record(
                event: 'login_success',
                description: 'Pengguna berhasil masuk ke sistem.',
                user: $authenticatedUser,
                category: 'auth',
                status: 'success',
                auditable: $authenticatedUser,
                metadata: ['remember' => $request->boolean('remember')],
                email: $authenticatedUser->email,
                request: $request,
            );

            if ($authenticatedUser->isAdmin()) {
                return redirect()->intended(route('admin.destinations.index'));
            }

            return redirect()->intended(route('destinations.index'));
        }

        RateLimiter::hit($throttleKey, 60);

        if ($user !== null) {
            $justLocked = $user->recordFailedLoginAttempt();

            if ($justLocked) {
                AuditLog::record(
                    event: 'account_locked',
                    description: 'Akun ditangguhkan sementara setelah '.User::MAX_FAILED_LOGIN_ATTEMPTS.' percobaan login gagal berturut-turut.',
                    user: $user,
                    category: 'security',
                    status: 'warning',
                    auditable: $user,
                    metadata: [
                        'failed_attempts' => $user->failed_login_attempts,
                        'locked_until' => $user->locked_until?->toIso8601String(),
                    ],
                    email: $user->email,
                    request: $request,
                );

                return back()->withErrors([
                    'email' => 'Akun Anda ditangguhkan sementara selama '.User::LOCKOUT_DURATION_MINUTES.' menit karena terlalu banyak percobaan login gagal berturut-turut.',
                ])->onlyInput('email');
            }

            AuditLog::record(
                event: 'login_failed',
                description: 'Percobaan login gagal karena kata sandi tidak sesuai.',
                user: $user,
                category: 'auth',
                status: 'failed',
                auditable: $user,
                metadata: [
                    'failed_attempts' => $user->failed_login_attempts,
                    'remaining_attempts' => max(0, User::MAX_FAILED_LOGIN_ATTEMPTS - $user->failed_login_attempts),
                ],
                email: $user->email,
                request: $request,
            );
        } else {
            AuditLog::record(
                event: 'login_failed',
                description: 'Percobaan login gagal dengan email tidak terdaftar.',
                user: null,
                category: 'auth',
                status: 'failed',
                auditable: null,
                metadata: [],
                email: $normalizedEmail,
                request: $request,
            );
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended(route('destinations.index'));
        }

        return view('auth.register', [
            'googleAuthEnabled' => $this->googleOAuth->isConfigured(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => Str::lower(trim($request->input('email'))),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => 'user',
        ]);

        $user->resetLoginAttempts($request->ip());

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record(
            event: 'register',
            description: 'Akun wisatawan baru berhasil didaftarkan.',
            user: $user,
            category: 'auth',
            status: 'success',
            auditable: $user,
            email: $user->email,
            request: $request,
        );

        return redirect()->route('destinations.index')->with('success', 'Pendaftaran berhasil! Selamat datang di Tripin.');
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var ?User $user */
        $user = Auth::user();

        if ($user !== null) {
            AuditLog::record(
                event: 'logout',
                description: 'Pengguna keluar dari sistem.',
                user: $user,
                category: 'auth',
                status: 'success',
                auditable: $user,
                email: $user->email,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil logout.');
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
