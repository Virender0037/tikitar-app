<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Meeting;
use App\Models\User;
use App\Policies\ClientPolicy;
use App\Policies\MenuPolicy;
use App\Policies\MeetingPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => MenuPolicy::class,
        Client::class => ClientPolicy::class,
        Meeting::class => MeetingPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Define gates for menu access
        Gate::define('view-dashboard', [MenuPolicy::class, 'viewDashboard']);
        Gate::define('view-employees', [MenuPolicy::class, 'viewEmployees']);
        Gate::define('view-clients', [MenuPolicy::class, 'viewClients']);
        Gate::define('view-departments', [MenuPolicy::class, 'viewDepartments']);
        Gate::define('view-categories', [MenuPolicy::class, 'viewCategories']);
        Gate::define('view-meetings', [MenuPolicy::class, 'viewMeetings']);
        Gate::define('view-profile', [MenuPolicy::class, 'viewProfile']);

        // Client permissions
        Gate::define('create-client', function ($user) {
            return in_array($user->role, ['admin', 'account']);
        });

        Gate::define('view-client', function ($user, $client) {
            if ($user->role === 'admin') {
                return true;
            }
            return $user->role === 'account' && $client->meetings()->where('user_id', $user->id)->exists();
        });

        Gate::define('update-client', function ($user, $client) {
            return $user->role === 'admin';
        });

        Gate::define('delete-client', function ($user, $client) {
            return $user->role === 'admin';
        });
    }
} 