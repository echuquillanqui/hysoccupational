<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = ['ruc', 'legal_name', 'trade_name', 'address', 'email', 'phone'];

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }
}
