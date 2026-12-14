<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManagementReport extends Model
{
    protected $fillable = ['user_id', 'name', 'definition', 'published_at'];

    protected $casts = ['definition' => 'array', 'published_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
