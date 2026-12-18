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

    /**
     * The courses that lead the home page.
     *
     * A course is featured when the owner ticked the box on the form. The
     * flag was stored and shown in the form but never read by any query,
     * so ticking it did nothing.
     *
     * The featured courses come first, and the rest follow in their
     * position order. A course that is not published is never shown,
     * whatever its flags say.
     */
    public function scopeFeatured($query)
    {
        return $query->published()
            ->orderByRaw('CASE WHEN is_featured = 1 THEN 0 ELSE 1 END')
            ->orderBy('position');
    }

    /**
     * Where a new course lands in the order.
     *
     * The form leaves the position empty for most new courses. A position
     * of zero puts the new course at the very front of the home page, and a
     * missing position sorts it last on the courses page. Putting it after
     * the existing ones is what an owner expects: a new course joins the
     * end of the list rather than jumping the queue.
     */
    public static function nextPosition(): int
    {
        return ((int) static::max('position')) + 1;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
