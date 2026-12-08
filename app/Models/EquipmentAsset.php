<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentAsset extends Model
{
    public const STATUSES = [
        'operational' => 'Operativo', 'faulty' => 'Averiado', 'maintenance' => 'En mantenimiento', 'retired' => 'Dado de baja',
    ];

    protected $fillable = [
        'code', 'work_area_id', 'responsible_user_id', 'name', 'category', 'brand', 'model', 'serial_number', 'location', 'responsible',
        'acquisition_date', 'warranty_until', 'status', 'notes', 'active',
    ];

    protected $casts = ['acquisition_date' => 'date', 'warranty_until' => 'date', 'active' => 'boolean'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(EquipmentIncident::class);
    }

    public function workArea(): BelongsTo
    {
        return $this->belongsTo(WorkArea::class);
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }
}
