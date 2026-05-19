<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Meeting extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'client_id',
        'user_id',
        'contact_person_email',
        'contact_person_mobile',
        'comments',
        'latitude',
        'longitude',
		'battery_percentage',
        'meeting_date',
        'meeting_type',
        'with_manager_id',
        'follow_up_needed',
        'follow_up_date',
        'follow_up_time',
        'notes',
        'visited',
        'visiting_card'
    ];

    public function getActivitylogOptions(): LogOptions
    {
    return LogOptions::defaults()
        ->useLogName('meeting')
        ->logOnly([
            'client_id',
            'user_id',
            'contact_person_email',
            'contact_person_mobile',
            'comments',
            'latitude',
            'longitude',
            'meeting_date',
            'meeting_type',
            'with_manager_id',
            'follow_up_needed',
            'follow_up_date',
            'follow_up_time',
            'notes',
            'visited',
            'visiting_card',
        ])
        ->logOnlyDirty()
        ->dontSubmitEmptyLogs();
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function clientcontact()
    {
        return $this->hasOne(ClientContact::class, 'client_id', 'client_id');
    }
	
	public function clientcontactify()
    {
        return $this->hasOne(ClientContact::class, 'contact_email', 'contact_person_email');
    }
} 