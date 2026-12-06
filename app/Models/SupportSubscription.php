<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportSubscription extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'monthly_price' => 'decimal:2'];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function plan()
    {
        return $this->belongsTo(SupportPlan::class, 'support_plan_id');
    }
}
