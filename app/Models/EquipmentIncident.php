<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentIncident extends Model
{
    public const PRIORITIES = ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta', 'urgent' => 'Urgente'];

    public const STATUSES = [
        'open' => 'Abierta', 'assigned' => 'Asignada', 'in_progress' => 'En progreso',
        'waiting' => 'En espera', 'resolved' => 'Resuelta', 'closed' => 'Cerrada', 'cancelled' => 'Anulada',
    ];

    protected $fillable = [
        'equipment_case_type_id', 'assigned_to', 'subject', 'description', 'priority', 'status', 'cost', 'resolution',
    ];

    protected $casts = ['reported_at' => 'datetime', 'resolved_at' => 'datetime', 'cost' => 'decimal:2'];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }

    public function caseType(): BelongsTo
    {
        return $this->belongsTo(EquipmentCaseType::class, 'equipment_case_type_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(EquipmentIncidentComment::class)->oldest();
    }
}
