<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Company extends Model
{   
    use LogsActivity;
    protected $fillable = [
        'name',
        'description',
        'city',
        'state',
        'zip',
        'status',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('company')
            ->logOnly([
                'name',
                'description',
                'city',
                'state',
                'zip',
                'status',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public static $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'city' => 'required|string|max:255',
        'state' => 'required|string|max:255',
        'zip' => 'required',
        'status' => 'required|in:active,inactive',
    ];

    public function users(){
     return $this->hasMany(User::class);
    }

    public function categories(){
     return $this->hasMany(Category::class);
    }

    public function departments(){
     return $this->hasMany(Department::class);
    }
	
	protected function companyRecipients(\App\Models\User $manager): array
    {
        $company = $manager->company;
        if (!$company) return [];

        return $company->users()
            ->whereNotNull('email')
            ->where('email','!=','')
            ->pluck('email')
            ->unique()
            ->values()
            ->all();
    }
    
}
