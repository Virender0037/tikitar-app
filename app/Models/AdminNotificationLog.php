<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotificationLog extends Model
{
    protected $fillable = [
        'admin_notification_id','user_id','token','result','error','sent_at'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];
}
