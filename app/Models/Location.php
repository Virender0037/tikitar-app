<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Location extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'client_id',
        'name',
        'address',
        'contact_person',
        'contact_email',
        'contact_phone',
        'latitude',
        'longitude'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('location')
            ->logOnly([
                'client_id',
                'name',
                'address',
                'contact_person',
                'contact_email',
                'contact_phone',
                'latitude',
                'longitude',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
} 