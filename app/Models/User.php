<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const int MAX_FAILED_LOGIN_ATTEMPTS = 5;

    public const int LOCKOUT_DURATION_MINUTES = 15;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar',
        'phone',
        'bio',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasPassword(): bool
    {
        return ! empty($this->password);
    }

    public function getAuthPassword(): string
    {
        return (string) ($this->password ?? '');
    }

    public function hasGoogleAccount(): bool
    {
        return ! empty($this->google_id);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function lockoutSecondsRemaining(): int
    {
        if (! $this->isLocked()) {
            return 0;
        }

        return (int) max(1, now()->diffInSeconds($this->locked_until, false));
    }

    /**
     * Record a failed login attempt atomically and lock the account when the threshold is reached.
     *
     * @return bool True if this attempt triggered a temporary lockout.
     */
    public function recordFailedLoginAttempt(): bool
    {
        return DB::transaction(function (): bool {
            /** @var self|null $lockedUser */
            $lockedUser = self::query()
                ->whereKey($this->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedUser === null) {
                return false;
            }

            if ($lockedUser->locked_until !== null && ! $lockedUser->locked_until->isFuture()) {
                $lockedUser->failed_login_attempts = 0;
                $lockedUser->locked_until = null;
            }

            $lockedUser->failed_login_attempts = ($lockedUser->failed_login_attempts ?? 0) + 1;
            $triggeredLockout = false;

            if ($lockedUser->failed_login_attempts >= self::MAX_FAILED_LOGIN_ATTEMPTS) {
                $lockedUser->locked_until = now()->addMinutes(self::LOCKOUT_DURATION_MINUTES);
                $triggeredLockout = true;
            }

            $lockedUser->save();

            $this->failed_login_attempts = $lockedUser->failed_login_attempts;
            $this->locked_until = $lockedUser->locked_until;

            return $triggeredLockout;
        });
    }

    public function resetLoginAttempts(?string $ipAddress = null): void
    {
        $this->failed_login_attempts = 0;
        $this->locked_until = null;
        $this->last_login_at = now();

        if ($ipAddress !== null) {
            $this->last_login_ip = $ipAddress;
        }

        $this->save();
    }

    public function unlockAccount(): void
    {
        $this->failed_login_attempts = 0;
        $this->locked_until = null;
        $this->save();
    }

    public function avatarUrl(): ?string
    {
        if (! empty($this->avatar)) {
            return asset('storage/'.$this->avatar);
        }

        if (! empty($this->google_avatar) && str_starts_with($this->google_avatar, 'https://')) {
            return $this->google_avatar;
        }

        return null;
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class, 'created_by');
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoriteFolders(): HasMany
    {
        return $this->hasMany(FavoriteFolder::class);
    }

    public function reviewVotes(): HasMany
    {
        return $this->hasMany(ReviewVote::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
