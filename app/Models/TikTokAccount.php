<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TikTokAccount extends Model
{
    protected $table = 'tiktok_accounts';

    protected $fillable = [
        'user_id', 'open_id', 'display_name', 'avatar_url', 'access_token', 'refresh_token',
        'expires_at', 'refresh_expires_at', 'scope',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
            'refresh_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canPublish(): bool
    {
        return str_contains((string) $this->scope, 'video.publish');
    }
}
