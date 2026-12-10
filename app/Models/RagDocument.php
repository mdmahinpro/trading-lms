<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RagDocument extends Model
{
    protected $fillable = ['title', 'filename', 'is_active', 'indexed_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'indexed_at' => 'datetime'];
    }

    public function chunks()
    {
        return $this->hasMany(RagChunk::class)->orderBy('position');
    }
}
