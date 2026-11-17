<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Design extends Model
{
    protected $fillable = [
        'brand_id', 'kind', 'format', 'template', 'idea', 'headline', 'subline', 'cta', 'image_path',
        'script', 'provider_id', 'status', 'progress', 'video_path', 'error',
    ];

    protected function casts(): array
    {
        return ['script' => 'array', 'progress' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
