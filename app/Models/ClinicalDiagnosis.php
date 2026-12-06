<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalDiagnosis extends Model
{
    public $timestamps = false;

    protected $fillable = ['cie10_code_id', 'clinical_description', 'treatment'];

    public function code(): BelongsTo
    {
        return $this->belongsTo(Cie10Code::class, 'cie10_code_id');
    }
}
