<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Department extends Model
{
    use LogsActivity, SoftDeletes;
    protected $fillable = [
        'name',
        'description',
        'status',
        'company_id'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('department')
            ->logOnly([
                'name',
                'description',
                'status',
                'company_id',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public static $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'status' => 'required|in:active,inactive',
        'company_id' => 'required',
    ];

    public function company(){
        return $this->belongsTo(Company::class);
    }
} 