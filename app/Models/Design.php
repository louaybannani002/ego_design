<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Design extends Model
{
    protected $fillable = [
        'public_id',
        'artwork_path',
        'preview_path',
        'config',
        'source',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Design $design) {
            $design->public_id ??= (string) Str::uuid();
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function artworkUrl(): ?string
    {
        return $this->artwork_path ? Storage::disk('public')->url($this->artwork_path) : null;
    }

    public function previewUrl(): ?string
    {
        return $this->preview_path ? Storage::disk('public')->url($this->preview_path) : null;
    }
}
