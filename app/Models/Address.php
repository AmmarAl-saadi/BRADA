<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'label', 'name', 'phone', 'governorate', 'city',
        'line1', 'line2', 'notes', 'is_default',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toSnapshot(): array
    {
        return [
            'name' => $this->name,
            'phone' => $this->phone,
            'governorate' => $this->governorate,
            'city' => $this->city,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'notes' => $this->notes,
        ];
    }

    public function getOneLineAttribute(): string
    {
        return collect([$this->line1, $this->line2, $this->city, $this->governorate])
            ->filter()->implode(', ');
    }
}
