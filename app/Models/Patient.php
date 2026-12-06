<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Patient extends Model
{
    public const DOCUMENT_TYPES = ['dni' => 'DNI', 'ce' => 'Carné de extranjería', 'passport' => 'Pasaporte', 'other' => 'Otro documento'];
    public const SEX_OPTIONS = ['female' => 'Femenino', 'male' => 'Masculino', 'unspecified' => 'Sin especificar'];
    public const PATIENT_TYPES = ['employee' => 'Personal propio', 'contractor' => 'Contrata', 'visitor' => 'Visitante', 'other' => 'Otro'];
    public const ALLERGY_OPTIONS = ['unknown' => 'Sin información', 'denies' => 'Niega alergias', 'reported' => 'Alergias reportadas'];

    protected $fillable = [
        'site_id', 'document_type', 'document_number', 'first_names', 'last_names', 'birth_date', 'sex',
        'phone', 'email', 'address', 'patient_type', 'contractor', 'work_area', 'job_title', 'employee_code',
        'emergency_name', 'emergency_relationship', 'emergency_phone', 'allergy_status', 'allergies', 'medical_history',
    ];

    protected $casts = ['birth_date' => 'date', 'active' => 'boolean'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
