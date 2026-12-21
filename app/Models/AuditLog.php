<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    /** @var list<string> */
    private const array SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'old_password',
        'revoke_password',
        'remember_token',
        'token',
        'secret',
        'api_key',
        'authorization',
        'cookie',
    ];

    protected $fillable = [
        'user_id',
        'email',
        'event',
        'category',
        'status',
        'description',
        'ip_address',
        'user_agent',
        'auditable_type',
        'auditable_id',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record a critical security, authentication, profile, or admin activity event.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $event,
        string $description,
        ?User $user = null,
        string $category = 'security',
        string $status = 'success',
        ?Model $auditable = null,
        array $metadata = [],
        ?string $email = null,
        ?Request $request = null,
    ): self {
        $activeRequest = $request ?? (app()->bound('request') ? request() : null);
        $userAgent = $activeRequest?->userAgent();

        return self::create([
            'user_id' => $user?->id,
            'email' => $email ?? $user?->email,
            'event' => $event,
            'category' => $category,
            'status' => $status,
            'description' => $description,
            'ip_address' => $activeRequest?->ip(),
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 1000, '') : null,
            'auditable_type' => $auditable !== null ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'metadata' => empty($metadata) ? null : self::sanitizeMetadata($metadata),
        ]);
    }

    /**
     * Parse a User-Agent string into human-readable device, platform, and browser info.
     *
     * @return array{device: string, platform: string, browser: string, is_desktop: bool}
     */
    public static function parseUserAgent(?string $userAgent): array
    {
        if (empty($userAgent)) {
            return [
                'device' => 'Perangkat Tidak Dikenal',
                'platform' => 'Tidak diketahui',
                'browser' => 'Tidak diketahui',
                'is_desktop' => true,
            ];
        }

        $platform = match (true) {
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') || str_contains($userAgent, 'iPod') => 'iOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS X') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Tidak diketahui',
        };

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') || str_contains($userAgent, 'EdgA/') || str_contains($userAgent, 'EdgiOS/') || str_contains($userAgent, 'Edge/') => 'Microsoft Edge',
            str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Firefox/') || str_contains($userAgent, 'FxiOS/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            str_contains($userAgent, 'Symfony') => 'Test Client',
            default => 'Browser Lain',
        };

        $isTablet = str_contains($userAgent, 'iPad') || (str_contains($userAgent, 'Android') && ! str_contains($userAgent, 'Mobile'));
        $isMobile = ! $isTablet && (str_contains($userAgent, 'Mobile') || str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPod'));

        $device = match (true) {
            $isTablet => 'Tablet',
            $isMobile => 'Mobile',
            default => 'Desktop',
        };

        return [
            'device' => $device,
            'platform' => $platform,
            'browser' => $browser,
            'is_desktop' => ! $isMobile && ! $isTablet,
        ];
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            'login_success' => 'Login Berhasil',
            'login_failed' => 'Login Gagal',
            'login_blocked' => 'Login Diblokir (Akun Ditangguhkan)',
            'google_auth_failed' => 'Autentikasi Google Gagal',
            'account_locked' => 'Akun Ditangguhkan Sementara',
            'register' => 'Registrasi Akun',
            'logout' => 'Logout',
            'profile_updated' => 'Perubahan Profil',
            'password_changed' => 'Perubahan Kata Sandi',
            'sessions_revoked' => 'Cabut Semua Sesi Lain',
            'session_revoked' => 'Akhiri Sesi Perangkat',
            'admin_user_updated' => 'Admin: Ubah Pengguna',
            'admin_user_deleted' => 'Admin: Hapus Pengguna',
            'admin_user_unlocked' => 'Admin: Buka Penangguhan Akun',
            'admin_destination_created' => 'Admin: Tambah Destinasi',
            'admin_destination_updated' => 'Admin: Ubah Destinasi',
            'admin_destination_deleted' => 'Admin: Hapus Destinasi',
            'admin_destination_imported' => 'Admin: Impor Destinasi Maps',
            'admin_itinerary_deleted' => 'Admin: Hapus Itinerary',
            'admin_review_deleted' => 'Admin: Hapus Ulasan',
            default => Str::of($this->event)->replace('_', ' ')->title()->toString(),
        };
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private static function sanitizeMetadata(array $metadata): array
    {
        $sanitized = [];

        foreach ($metadata as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $sanitized[$key] = is_array($value) ? self::sanitizeMetadata($value) : $value;
        }

        return $sanitized;
    }
}
