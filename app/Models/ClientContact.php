<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ClientContact extends Model
{   
    use HasFactory, LogsActivity;
    
    protected $fillable = [
        'user_id',
        'client_id',
        'company_id',
        'location_id',
        'contact_person',
        'job_title',
        'whatsapp',
        'contact_email',
        'contact_phone',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('client_contacts')
            ->logOnly([
                'user_id',
                'client_id',
                'company_id',
                'location_id',
                'contact_person',
                'job_title',
                'whatsapp',
                'contact_email',
                'contact_phone',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function location()
    {
    return $this->belongsTo(ClientLocation::class, 'location_id');
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class, 'client_id', 'id');
    }
}
