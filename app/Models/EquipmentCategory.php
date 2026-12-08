<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentCategory extends Model
{
    protected $fillable = ['company_id', 'name', 'normalized_name', 'active'];

    protected $casts = ['active' => 'boolean'];
}
