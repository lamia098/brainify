<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'ai_provider', 'phone', 'phone_verified_at',
        'google_id', 'apple_id', 'avatar_url', 'onboarded_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class);
    }

    public function tiktok(): HasOne
    {
        return $this->hasOne(TikTokAccount::class);
    }

    public function xAccount(): HasOne
    {
        return $this->hasOne(XAccount::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    /** What to show under the name: email, else the phone number. */
    public function contact(): string
    {
        return (string) ($this->email ?: $this->phone);
    }

    public function initials(): string
    {
        return mb_substr(trim($this->name), 0, 1);
    }
}
