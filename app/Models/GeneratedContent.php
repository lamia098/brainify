<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedContent extends Model
{
    protected $fillable = [
        'brand_id', 'session_id', 'platform', 'language', 'provider', 'goal', 'tone', 'audience',
        'product', 'hook', 'body', 'hashtags', 'call_to_action', 'character_count', 'is_favorite',
    ];

    protected $casts = ['is_favorite' => 'boolean'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function fullText(): string
    {
        return trim($this->body."\n\n".$this->hashtags);
    }
}
