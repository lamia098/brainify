<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    protected $fillable = [
        'user_id', 'name', 'industry', 'description', 'tone', 'audience',
        'key_message', 'main_hashtag', 'dialect', 'color',
    ];

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(GeneratedContent::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(ContentPlan::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function initials(): string
    {
        return mb_substr(trim($this->name), 0, 1);
    }

    /** The brand profile sent to the AI service (see ai-service/app/schemas.py::Brand). */
    public function toAiPayload(): array
    {
        return [
            'name' => $this->name,
            'industry' => (string) $this->industry,
            'description' => (string) $this->description,
            'tone' => $this->tone,
            'audience' => (string) $this->audience,
            'key_message' => (string) $this->key_message,
            'main_hashtag' => (string) $this->main_hashtag,
            'dialect' => $this->dialect,
        ];
    }
}
