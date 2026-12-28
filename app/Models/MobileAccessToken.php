<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MobileAccessToken extends Model
{
    protected $fillable = [
        'user_id',
        'token_hash',
        'device_name',
        'platform',
        'abilities',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'abilities' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Issue a new cryptographically secure mobile Bearer token.
     * Stores only the SHA-256 hash in the database.
     *
     * @return array{plain_token: string, model: self}
     */
    public static function issue(
        User $user,
        ?string $deviceName = null,
        string $platform = 'unknown',
        int $ttlDays = 90
    ): array {
        $plainToken = 'ahd_' . Str::random(60);

        $model = static::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainToken),
            'device_name' => $deviceName ? substr($deviceName, 0, 120) : null,
            'platform' => in_array($platform, ['android', 'ios', 'web'], true) ? $platform : 'unknown',
            'abilities' => ['*'],
            'last_used_at' => now(),
            'expires_at' => now()->addDays($ttlDays),
        ]);

        return [
            'plain_token' => $plainToken,
            'model' => $model,
        ];
    }

    /**
     * Look up an active, non-expired, non-revoked token record from a plaintext Bearer token.
     */
    public static function findActive(string $plainToken): ?self
    {
        if ($plainToken === '' || strlen($plainToken) < 20) {
            return null;
        }

        $token = static::with(['user.roles.permissions', 'user.department'])
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('revoked_at')
            ->first();

        if (!$token) {
            return null;
        }

        if ($token->expires_at !== null && now()->greaterThanOrEqualTo($token->expires_at)) {
            return null;
        }

        if (!$token->user || !$token->user->isActive() || $token->user->trashed()) {
            return null;
        }

        return $token;
    }

    public function revoke(): void
    {
        $this->forceFill(['revoked_at' => now()])->save();
    }
}
