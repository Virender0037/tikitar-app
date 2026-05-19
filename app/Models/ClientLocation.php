<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ClientLocation extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'client_id',
        'user_id',
        'company_id',
        'contact_person',
        'contact_email',
        'contact_phone',
        'branch_name',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'zip',
        'country'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('client_locations')
            ->logOnly([
                'client_id',
                'user_id',
                'company_id',
                'contact_person',
                'contact_email',
                'contact_phone',
                'branch_name',
                'address_line1',
                'address_line2',
                'city',
                'state',
                'zip',
                'country'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user(){
        return $this->belongsTo(User::Class);
    }

    public function company(){
        return $this->belongsTo(Company::class);
    }

    public function contacts()
    {
    return $this->hasMany(ClientContact::class, 'location_id');
    }
} 