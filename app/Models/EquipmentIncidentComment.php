<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentIncidentComment extends Model
{
    protected $fillable = [
        'user_id', 'message', 'is_internal', 'attachment_path', 'attachment_name', 'attachment_mime',
    ];

    protected $casts = ['is_internal' => 'boolean'];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(EquipmentIncident::class, 'equipment_incident_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
