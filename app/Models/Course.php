<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = [
        'slug', 'title', 'tagline', 'badge', 'level', 'duration_label',
        'price', 'currency', 'bullets', 'description', 'thumbnail', 'playlist_id',
        'trading_type', 'status', 'is_featured', 'position',
    ];

    protected function casts(): array
    {
        return [
            'bullets' => 'array',
            'price' => 'decimal:2',
            'is_featured' => 'boolean',
        ];
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('position');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    public function priceLabel(): string
    {
        return $this->isFree() ? 'Free' : '$'.number_format((float) $this->price, 0);
    }

    public function scopePublished($query)
    {
        return $query->whereIn('status', ['published', 'coming_soon']);
    }

    public function scopeVisible($query)
    {
        return $query->where('status', 'published');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
