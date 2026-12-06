<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicketMessage extends Model
{
    protected $guarded = [];

    protected $casts = ['read_at' => 'datetime'];

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
