<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriveSetting extends Model
{
    protected $fillable = [
        'enabled', 'root_folder_id', 'credentials_path', 'service_account_email',
        'last_tested_at', 'last_test_succeeded', 'last_test_message',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'last_tested_at' => 'datetime',
            'last_test_succeeded' => 'boolean',
        ];
    }
}
