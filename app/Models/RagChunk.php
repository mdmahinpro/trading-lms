<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RagChunk extends Model
{
    protected $fillable = ['rag_document_id', 'position', 'content', 'embedding'];

    protected function casts(): array
    {
        return ['embedding' => 'array'];
    }

    public function ragDocument()
    {
        return $this->belongsTo(RagDocument::class);
    }
}
