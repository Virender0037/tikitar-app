<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppVersion extends Model
{
    use HasFactory;

    // Optional (only if your table name is not the plural of the model)
    protected $table = 'app_versions';

    // Allow mass assignment for these fields
    protected $fillable = [
        'min_version',
        'latest_version',
        'force',
        'android_store',
        'ios_store',
    ];

    // Cast 'force' to boolean automatically
    protected $casts = [
        'force' => 'boolean',
    ];
}
