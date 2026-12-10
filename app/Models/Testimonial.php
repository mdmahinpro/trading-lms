<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['name', 'photo', 'course', 'quote', 'rating', 'language', 'published', 'position'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
