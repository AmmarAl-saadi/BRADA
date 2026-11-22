<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'name', 'file_name', 'mime_type', 'size', 'path', 'disk', 'alt',
        'conversions', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['conversions' => 'array', 'size' => 'integer'];
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function conversion(string $name): string
    {
        $path = $this->conversions[$name] ?? $this->path;

        return Storage::disk($this->disk)->url($path);
    }
}
