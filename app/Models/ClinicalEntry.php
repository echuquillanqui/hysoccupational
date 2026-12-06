<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicalEntry extends Model
{
    use SoftDeletes;

    public const MEASUREMENTS = [
        'systolic' => ['Presión sistólica (mmHg)', 999, false],
        'diastolic' => ['Presión diastólica (mmHg)', 999, false],
        'heart_rate' => ['Frecuencia cardíaca (lpm)', 999, false],
        'temperature' => ['Temperatura (°C)', 999, true],
        'respiratory_rate' => ['Frecuencia respiratoria (rpm)', 999, false],
        'oxygen_saturation' => ['Saturación SpO₂ (%)', 100, true],
        'weight' => ['Peso (kg)', 99999, true],
        'height' => ['Talla (cm)', 99999, true],
    ];

    protected $fillable = [
        'occurred_at', 'medical_history', 'allergy_status', 'allergies', 'illness_duration', 'onset',
        'symptoms', 'physical_exam', 'systolic', 'diastolic', 'heart_rate', 'temperature', 'respiratory_rate',
        'oxygen_saturation', 'weight', 'height', 'diagnosis', 'treatment',
    ];

    protected $casts = ['occurred_at' => 'datetime', 'is_draft' => 'boolean'];

    public function diagnoses(): HasMany
    {
        return $this->hasMany(ClinicalDiagnosis::class)->orderBy('id');
    }

    public function bodyMassIndex(): ?float
    {
        if ($this->weight <= 0 || $this->height <= 0) {
            return null;
        }

        return round((float) $this->weight / (((float) $this->height / 100) ** 2), 2);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function stampPath(): ?string
    {
        return $this->medical_stamp_path ?? $this->author?->medical_stamp_path;
    }
}
