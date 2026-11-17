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
            'plan_ends_at' => 'datetime',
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

    // ---------------- subscription ----------------

    public function designs(): HasMany
    {
        return $this->hasMany(Design::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isOwner(): bool
    {
        return $this->email && in_array(strtolower($this->email), array_map('strtolower', config('brainify.billing.owner_emails', [])), true);
    }

    /** The plan in force now: a paid plan until it ends, then free. The owner always has the top plan. */
    public function currentPlan(): string
    {
        if ($this->isOwner()) {
            return 'business';
        }
        $plan = $this->plan ?: 'free';
        if ($plan !== 'free' && (! $this->plan_ends_at || $this->plan_ends_at->isPast())) {
            return 'free';
        }

        return array_key_exists($plan, config('brainify.plans')) ? $plan : 'free';
    }

    public function planInfo(): array
    {
        return config('brainify.plans.'.$this->currentPlan());
    }

    /** null = unlimited */
    public function limit(string $key): ?int
    {
        return $this->planInfo()['limits'][$key] ?? null;
    }

    public function usage(string $key): int
    {
        $since = now()->startOfMonth();

        return match ($key) {
            'checks' => $this->videos()->where('created_at', '>=', $since)->count(),
            'posts' => GeneratedContent::whereIn('brand_id', $this->brands()->select('id'))->where('created_at', '>=', $since)->count(),
            'brands' => $this->brands()->count(),
            'designs' => $this->designs()->whereIn('kind', ['image', 'motion'])->where('created_at', '>=', $since)->count(),
            'sora' => $this->designs()->where('kind', 'sora')->where('created_at', '>=', $since)->count(),
            default => 0,
        };
    }

    /** Is there room for $needed more of $key under the current plan? */
    public function canUse(string $key, int $needed = 1): bool
    {
        $limit = $this->limit($key);

        return $limit === null || $this->usage($key) + $needed <= $limit;
    }

    public function canSeeDesigner(): bool
    {
        return config('brainify.designer_public') || $this->isOwner();
    }

    /** Paid-only features (planner, publish, sora). */
    public function allows(string $feature): bool
    {
        $v = $this->planInfo()['limits'][$feature] ?? false;

        return $v === null || (bool) $v;
    }

    public function lockMessage(string $feature): string
    {
        return [
            'planner' => 'خطة المحتوى متاحة في باقة برو وبزنس.',
            'publish' => 'النشر المباشر متاح في باقة برو وبزنس. تقدر تنزّل المقطع والوصف وتنشرهم يدويًا.',
            'sora' => 'فيديو AI متاح في باقة بزنس.',
        ][$feature] ?? 'هذي الميزة متاحة في الباقات المدفوعة.';
    }

    public function limitMessage(string $key): string
    {
        $limit = $this->limit($key);
        $what = ['checks' => "{$limit} فحوص مقاطع بالشهر", 'posts' => "{$limit} منشور بالشهر", 'brands' => "عدد العلامات التجارية: {$limit}", 'designs' => "{$limit} تصميم وموشن بالشهر", 'sora' => $limit ? "{$limit} فيديو AI بالشهر" : 'فيديو AI متاح في باقة بزنس'][$key] ?? '';

        return "وصلت حد باقتك ({$what}). رقِّ باقتك لتكمل.";
    }
}
