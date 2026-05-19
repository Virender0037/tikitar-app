<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = [
        'target_type','team_manager_id','user_ids',
        'title','body_template',
        'send_immediately','scheduled_at',
        'send_once','recurring_daily','recurring_time',
        'status','last_sent_at','created_by',
    ];

    protected $casts = [
        'user_ids' => 'array',
        'send_immediately' => 'boolean',
        'send_once' => 'boolean',
        'recurring_daily' => 'boolean',
        'scheduled_at' => 'datetime',
        'last_sent_at' => 'datetime',
    ];

    public function logs()
    {
        return $this->hasMany(AdminNotificationLog::class);
    }
}
