<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserLocation extends Model
{   
    protected $table = 'users_location';
    protected $fillable = [
    'user_id', 
    'latitude', 
    'longitude',
    'time',
	'battery_percentage',
    ];

}
