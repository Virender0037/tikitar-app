<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class SuperAdmin extends Authenticatable
{   
    use Notifiable, LogsActivity;
    protected $table = 'administration';
    protected $fillable = [
        'name',
        'email',
        'password',
        'latitude',
        'longitude',
        'last_login_at',
        'last_logout_at',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
        'last_logout_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function getActivitylogOptions(): LogOptions
    {
    return LogOptions::defaults()
        ->useLogName('superadmin')
        ->logOnly([
            'name',
            'email',
            'password',
            'latitude',
            'longitude',
            'last_login_at',
            'last_logout_at',
        ])
        ->logOnlyDirty()
        ->dontSubmitEmptyLogs();
    }
}
