<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPlan extends Model
{
    protected $fillable = [
        'brand_id', 'plan_name', 'platform', 'publish_date', 'content_type',
        'content_idea', 'suggested_text', 'status',
    ];

    protected $casts = ['publish_date' => 'date'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
