<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasTranslations;

    protected $fillable = [
        'product_id', 'user_id', 'author_name', 'rating', 'title', 'translations', 'body', 'status', 'reply',
    ];

    protected function casts(): array
    {
        return ['translations' => 'array', 'rating' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', ReviewStatus::Approved->value);
    }

    public function statusEnum(): ReviewStatus
    {
        return ReviewStatus::from($this->status);
    }
}
