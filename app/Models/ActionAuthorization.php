<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActionAuthorization extends Model
{
    public const ORDER_CANCEL = 'attention_order_cancel';
    public const PRESCRIPTION_REVERSE = 'prescription_reverse';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'code_expires_at' => 'datetime',
            'approved_at' => 'datetime',
            'executed_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function requester() { return $this->belongsTo(User::class, 'requested_by')->withTrashed(); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by')->withTrashed(); }
    public function executor() { return $this->belongsTo(User::class, 'executed_by')->withTrashed(); }
    public function messages() { return $this->hasMany(ActionAuthorizationMessage::class)->oldest('id'); }
}
