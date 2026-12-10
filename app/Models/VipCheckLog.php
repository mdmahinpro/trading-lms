<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VipCheckLog extends Model
{
    protected $fillable = ['broker', 'account_id', 'email', 'found', 'ip'];

    protected function casts(): array
    {
        return ['found' => 'boolean'];
    }
}
