<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Video extends Model
{
    protected $fillable = [
        'user_id', 'brand_id', 'platform', 'path', 'original_name', 'mime', 'size', 'duration', 'goal', 'caption',
        'status', 'score', 'report', 'privacy_level', 'allow_comment', 'allow_duet', 'allow_stitch',
        'brand_organic', 'brand_content', 'is_aigc', 'publish_id', 'publish_status', 'post_id',
        'post_url', 'error', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'report' => 'array',
            'allow_comment' => 'boolean',
            'allow_duet' => 'boolean',
            'allow_stitch' => 'boolean',
            'brand_organic' => 'boolean',
            'brand_content' => 'boolean',
            'is_aigc' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public const STATUSES = [
        'uploaded' => 'بانتظار التحليل',
        'reviewed' => 'تم التحليل',
        'publishing' => 'جارٍ الرفع',
        'processing' => 'المنصة تعالج المقطع',
        'published' => 'منشور',
        'failed' => 'فشل النشر',
    ];

    public const PLATFORMS = [
        'tiktok' => ['label' => 'تيك توك', 'icon' => 'p-TikTok', 'direct' => true],
        'snapchat' => ['label' => 'سناب شات', 'icon' => 'p-Snapchat', 'direct' => false],
        'x' => ['label' => 'إكس', 'icon' => 'p-X', 'direct' => true],
    ];

    public function platformLabel(): string
    {
        return self::PLATFORMS[$this->platform]['label'] ?? $this->platform;
    }

    public function platformIcon(): string
    {
        return self::PLATFORMS[$this->platform]['icon'] ?? 'i-video';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function absolutePath(): string
    {
        return Storage::disk('local')->path($this->path);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function scoreTone(): string
    {
        return match (true) {
            $this->score === null => 'none',
            $this->score >= 80 => 'good',
            $this->score >= 60 => 'mid',
            default => 'low',
        };
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['publishing', 'processing', 'published'], true);
    }
}
