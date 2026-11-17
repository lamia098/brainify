<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'ref', 'plan', 'period', 'amount', 'currency', 'status', 'provider_id', 'method', 'message', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'amount' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function riyals(): string
    {
        return number_format($this->amount / 100, $this->amount % 100 ? 2 : 0);
    }
}
