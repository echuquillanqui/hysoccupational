<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cie10Code extends Model
{
    public $timestamps = false;

    protected $table = 'cie10_codes';

    protected $fillable = ['code', 'description'];

    public function diagnoses(): HasMany
    {
        return $this->hasMany(ClinicalDiagnosis::class, 'cie10_code_id');
    }
}
