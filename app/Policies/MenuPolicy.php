<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MenuPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can access the dashboard menu.
     */
    public function viewDashboard(User $user)
    {
        return in_array($user->role, ['admin', 'account', 'sales', 'sales_manager']);
    }

    /**
     * Determine if the user can access the employees menu.
     */
    public function viewEmployees(User $user)
    {
        return $user->role === 'admin';
    }

    /**
     * Determine if the user can access the clients menu.
     */
    public function viewClients(User $user)
    {
        return in_array($user->role, ['admin', 'account', 'sales', 'sales_manager']);
    }

    /**
     * Determine if the user can access the departments menu.
     */
    public function viewDepartments(User $user)
    {
        return $user->role === 'admin';
    }

    /**
     * Determine if the user can access the categories menu.
     */
    public function viewCategories(User $user)
    {
        return $user->role === 'admin';
    }

    /**
     * Determine if the user can access the meetings menu.
     */
    public function viewMeetings(User $user)
    {
        return in_array($user->role, ['admin', 'account', 'sales', 'sales_manager']);
    }

    /**
     * Determine if the user can access the profile menu.
     */
    public function viewProfile(User $user)
    {
        return true; // All users can view their profile
    }
} 