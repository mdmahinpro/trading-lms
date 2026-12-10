<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VipMember extends Model
{
    protected $fillable = ['broker', 'account_id', 'email', 'status', 'member_label', 'notes', 'last_checked_at'];

    protected function casts(): array
    {
        return ['last_checked_at' => 'datetime'];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
