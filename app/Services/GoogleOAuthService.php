<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleOAuthService
{
    public const string AUTHORIZATION_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const string USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function clientId(): string
    {
        return trim((string) config('services.google.client_id', ''));
    }

    public function clientSecret(): string
    {
        return trim((string) config('services.google.client_secret', ''));
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect', ''));

        if ($configured === '') {
            return route('auth.google.callback');
        }

        if (str_starts_with($configured, 'http://') || str_starts_with($configured, 'https://')) {
            return $configured;
        }

        return url($configured);
    }

    public function generateState(): string
    {
        return Str::random(40);
    }

    public function generateCodeVerifier(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public function generateCodeChallenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    public function buildAuthorizationUrl(string $state, string $codeChallenge): string
    {
        $query = http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);

        return self::AUTHORIZATION_URL.'?'.$query;
    }

    /**
     * Exchange an OAuth authorization code for the authenticated Google user's profile.
     *
     * @return array{
     *     google_id: string,
     *     email: string,
     *     email_verified: bool,
     *     name: string,
     *     avatar: ?string
     * }
     *
     * @throws RuntimeException
     */
    public function fetchUserFromCode(string $code, string $codeVerifier): array
    {
        try {
            $tokenResponse = Http::asForm()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->post(self::TOKEN_URL, [
                    'code' => $code,
                    'client_id' => $this->clientId(),
                    'client_secret' => $this->clientSecret(),
                    'redirect_uri' => $this->redirectUri(),
                    'grant_type' => 'authorization_code',
                    'code_verifier' => $codeVerifier,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Google OAuth token exchange connection failed.', [
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Gagal terhubung ke server autentikasi Google.', 0, $exception);
        }

        if (! $tokenResponse->successful()) {
            Log::warning('Google OAuth token exchange returned error status.', [
                'status' => $tokenResponse->status(),
                'error' => $tokenResponse->json('error'),
            ]);

            throw new RuntimeException('Gagal menukar kode otorisasi Google.');
        }

        $accessToken = $tokenResponse->json('access_token');

        if (! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Token akses Google tidak ditemukan pada respons.');
        }

        try {
            $userResponse = Http::withToken($accessToken)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->get(self::USERINFO_URL);
        } catch (ConnectionException $exception) {
            Log::warning('Google OAuth userinfo request connection failed.', [
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Gagal mengambil informasi profil dari Google.', 0, $exception);
        }

        if (! $userResponse->successful()) {
            Log::warning('Google OAuth userinfo request returned error status.', [
                'status' => $userResponse->status(),
            ]);

            throw new RuntimeException('Gagal mengambil informasi profil dari Google.');
        }

        $payload = $userResponse->json();

        if (! is_array($payload)) {
            throw new RuntimeException('Format profil pengguna Google tidak valid.');
        }

        $googleId = isset($payload['sub']) && is_string($payload['sub']) ? trim($payload['sub']) : '';
        $email = isset($payload['email']) && is_string($payload['email']) ? Str::lower(trim($payload['email'])) : '';

        if ($googleId === '' || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Data identitas akun Google tidak lengkap.');
        }

        $name = isset($payload['name']) && is_string($payload['name']) ? trim($payload['name']) : '';
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $avatar = null;
        if (isset($payload['picture']) && is_string($payload['picture'])) {
            $candidateAvatar = trim($payload['picture']);
            if (
                str_starts_with($candidateAvatar, 'https://')
                && strlen($candidateAvatar) <= 2048
                && filter_var($candidateAvatar, FILTER_VALIDATE_URL) !== false
            ) {
                $avatar = $candidateAvatar;
            }
        }

        return [
            'google_id' => $googleId,
            'email' => $email,
            'email_verified' => $emailVerified,
            'name' => $name,
            'avatar' => $avatar,
        ];
    }
}
