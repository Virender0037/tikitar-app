<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'reporting_to',
        'department_id',
        'employee_id',
        'first_name',
        'last_name',
        'designation',
        'mobile',
        'password_plain',
        'role',
        'web_meeting_form',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'country',
        'zip',
        'location_interval',
        'assign_forms',
        'meeting_target',
        'calling_target',
        'target_completion',
        'bonus_metric',
        'profile_image',
        'web_access',
        'email_reports',
        'company_id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'assign_forms' => 'array',
            'email_reports' => 'array'
        ];
    }
    public function getActivitylogOptions(): LogOptions
    {
    return LogOptions::defaults()
        ->useLogName('users')
        ->logOnly([
        'name',
        'email',
        'password',
        'reporting_to',
        'department_id',
        'employee_id',
        'first_name',
        'last_name',
        'designation',
        'mobile',
        'password_plain',
        'role',
        'web_meeting_form',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'country',
        'zip',
        'location_interval',
        'assign_forms',
        'meeting_target',
        'calling_target',
        'target_completion',
        'bonus_metric',
        'profile_image',
        'web_access',
        'email_reports',
        'company_id',
        ])
        ->logOnlyDirty()
        ->dontSubmitEmptyLogs();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole($role)
    {
        if (is_string($role)) {
            return $this->roles->contains('name', $role);
        }
        return !! $role->intersect($this->roles)->count();
    }

    public function assignRole($role)
    {
        if (is_string($role)) {
            $role = Role::whereName($role)->firstOrFail();
        }
        $this->roles()->syncWithoutDetaching($role);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function reportingTo()
    {
        return $this->belongsTo(User::class, 'reporting_to');
    }

    public function subordinates()
    {
        return $this->hasMany(User::class, 'reporting_to');
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function company(){
        return $this->belongsTo(Company::class);
    }

    public function getHasTeamMembersAttribute()
    {
        return User::where('reporting_to', $this->id)->exists();
    }

    public function teamMembers()
    {
        return $this->hasMany(User::class, 'reporting_to');
    }
}
