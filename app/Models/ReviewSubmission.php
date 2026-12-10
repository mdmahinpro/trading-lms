<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewSubmission extends Model
{
    protected $fillable = ['user_id', 'name', 'course', 'quote', 'rating', 'approved'];

    protected function casts(): array
    {
        return ['approved' => 'boolean'];
    }
}
