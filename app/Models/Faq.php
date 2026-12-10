<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = ['question', 'answer', 'position', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
