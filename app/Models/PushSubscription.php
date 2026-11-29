<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @property int $id
 * @property int $personal_access_token_id
 * @property string $user_id
 * @property string $endpoint
 * @property string $public_key
 * @property string $auth_token
 * @property string $content_encoding
 * @property Carbon|null $last_used_at
 */
class PushSubscription extends Model
{
    public const MAX_PER_USER = 10;

    public const UPDATED_AT = null;

    protected $fillable = [
        'endpoint', 'personal_access_token_id', 'public_key', 'auth_token', 'content_encoding', 'user_agent',
    ];

    protected $hidden = ['endpoint', 'public_key', 'auth_token', 'personal_access_token_id'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    /** @return BelongsTo<PersonalAccessToken, $this> */
    public function accessToken(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'personal_access_token_id');
    }

    /** @param Builder<PushSubscription> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereHas('accessToken', function (Builder $tokens) {
            $tokens->where(fn (Builder $expiry) => $expiry->whereNull('expires_at')->orWhere('expires_at', '>', now()));

            if ($minutes = config('sanctum.expiration')) {
                $tokens->where('created_at', '>', now()->subMinutes($minutes));
            }
        });
    }
}
