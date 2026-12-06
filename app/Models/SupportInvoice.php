<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportInvoice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['period' => 'date', 'due_on' => 'date', 'amount' => 'decimal:2', 'paid_amount' => 'decimal:2'];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function subscription()
    {
        return $this->belongsTo(SupportSubscription::class, 'support_subscription_id');
    }

    public function payments()
    {
        return $this->hasMany(SupportPayment::class);
    }
}
