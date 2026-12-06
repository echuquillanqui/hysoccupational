<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportPlan extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'monthly_price' => 'decimal:2', 'hours_limit' => 'decimal:2'];
    }
}
