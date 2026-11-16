<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class XAccount extends Model
{
    protected $table = 'x_accounts';

    protected $fillable = [
        'user_id', 'x_user_id', 'username', 'name', 'avatar_url', 'access_token', 'refresh_token', 'expires_at', 'scope',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
        ];
    }

    public function canPublish(): bool
    {
        return str_contains((string) $this->scope, 'tweet.write') && str_contains((string) $this->scope, 'media.write');
    }
}
