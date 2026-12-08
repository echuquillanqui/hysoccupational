<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentCaseType extends Model
{
    protected $fillable = ['company_id', 'name', 'normalized_name', 'description', 'active'];

    protected $casts = ['active' => 'boolean'];
}
