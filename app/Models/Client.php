<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Client extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;


    protected $fillable = [
        'user_id',
        'company_id',
        'category_id',
        'name',
    ];

    public function getActivitylogOptions(): LogOptions
    {
    return LogOptions::defaults()
        ->useLogName('client')
        ->logOnly(['user_id', 'company_id', 'category_id', 'name'])
        ->logOnlyDirty() // Only log changed fields
        ->dontSubmitEmptyLogs(); // Skip logs if no actual changes
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function locations()
    {
        return $this->hasMany(ClientLocation::class);
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function company(){
        return $this->belongsTo(Company::class);
    }
} 