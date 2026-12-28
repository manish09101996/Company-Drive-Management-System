<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

class FileShareLink extends Model
{
    use HasFactory;

    public const ACCESS_RESTRICTED = 'restricted';
    public const ACCESS_PUBLIC = 'public';

    protected $fillable = [
        'file_id',
        'token',
        'access_type',
        'is_enabled',
        'allow_download',
        'password_hash',
        'expires_at',
        'view_count',
        'download_count',
        'last_accessed_at',
        'created_by',
        'updated_by',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'allow_download' => 'boolean',
        'expires_at' => 'datetime',
        'last_accessed_at' => 'datetime',
        'view_count' => 'integer',
        'download_count' => 'integer',
    ];

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Generate a cryptographically secure, URL-safe sharing token (256-bit entropy).
     */
    public static function generateUniqueToken(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while (static::where('token', $token)->exists());

        return $token;
    }

    /**
     * Check whether the link has passed its configured expiration timestamp.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->greaterThanOrEqualTo($this->expires_at);
    }

    /**
     * Check whether the link is actively accessible by anyone with the URL.
     */
    public function isPubliclyActive(): bool
    {
        return $this->access_type === self::ACCESS_PUBLIC
            && $this->is_enabled
            && !$this->isExpired();
    }

    /**
     * Check whether password protection is enabled on this link.
     */
    public function hasPassword(): bool
    {
        return !empty($this->password_hash);
    }

    /**
     * Verify a candidate password against the stored hash.
     */
    public function verifyPassword(string $password): bool
    {
        if (!$this->hasPassword()) {
            return true;
        }

        return Hash::check($password, $this->password_hash);
    }

    /**
     * Session key used to track password unlock state for this share token.
     */
    public function getUnlockSessionKey(): string
    {
        return 'public_share_unlocked.' . $this->id;
    }

    /**
     * Deterministic fingerprint tying an unlocked session to the current token and password hash.
     * Changing the token or password immediately invalidates prior unlocked sessions.
     */
    public function getUnlockFingerprint(): string
    {
        return hash('sha256', $this->token . '|' . ($this->password_hash ?? ''));
    }

    /**
     * Full public preview URL for this share link.
     */
    public function getPublicUrlAttribute(): string
    {
        return route('public.share.show', ['token' => $this->token]);
    }

    /**
     * Serialize share configuration safely for authenticated JSON responses (never exposes password hash).
     */
    public function toSafeArray(): array
    {
        return [
            'access_type' => $this->access_type,
            'is_enabled' => (bool) $this->is_enabled,
            'is_publicly_active' => $this->isPubliclyActive(),
            'is_expired' => $this->isExpired(),
            'allow_download' => (bool) $this->allow_download,
            'has_password' => $this->hasPassword(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'expires_at_input' => $this->expires_at?->format('Y-m-d\TH:i'),
            'expires_at_human' => $this->expires_at?->format('M d, Y H:i'),
            'public_url' => $this->public_url,
            'token' => $this->token,
            'view_count' => (int) $this->view_count,
            'download_count' => (int) $this->download_count,
            'last_accessed_at' => $this->last_accessed_at?->diffForHumans(),
        ];
    }
}
