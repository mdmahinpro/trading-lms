<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['key', 'title', 'body', 'meta_description'];

    /**
     * Pages are addressed by their key (about, terms, privacy) rather than by
     * the primary key, both in the public URL and in the admin editor.
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }
}
