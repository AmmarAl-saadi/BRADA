<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $fillable = ['name', 'governorates', 'is_active', 'position'];

    protected function casts(): array
    {
        return ['governorates' => 'array', 'is_active' => 'boolean'];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    public function covers(?string $governorate): bool
    {
        $list = $this->governorates ?? [];

        return empty($list) || in_array($governorate, $list, true);
    }
}
