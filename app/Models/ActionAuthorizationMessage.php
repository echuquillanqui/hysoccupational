<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActionAuthorizationMessage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
