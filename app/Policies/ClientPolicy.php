<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ClientPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any clients.
     */
    public function viewAny(User $user)
    {
        return in_array($user->role, ['admin', 'account', 'sales', 'sales_manager']);
    }

    /**
     * Determine whether the user can view the client.
     */
    public function view(User $user, Client $client)
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'account') {
            //return $client->meetings()->where('user_id', $user->id)->exists();
            return true;
        }

        if ($user->role === 'sales') {
            //return $client->meetings()->where('user_id', $user->id)->exists();
            return true;
        }

        if ($user->role === 'sales_manager') {
            //return $client->meetings()->where('user_id', $user->id)->exists();
            return true;
        }   

        return false;
    }

    /**
     * Determine whether the user can create clients.
     */
    public function create(User $user)
    {
        return in_array($user->role, ['admin', 'account', 'sales', 'sales_manager']);
    }

    /**
     * Determine whether the user can update the client.
     */
    public function update(User $user, Client $client)
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'account') {
            //return $client->meetings()->where('user_id', $user->id)->exists();
            return true;
        }

         if ($user->role === 'sales') {
            //return $client->meetings()->where('user_id', $user->id)->exists();
            return true;
        }

         if ($user->role === 'sales_manager') {
            //return $client->meetings()->where('user_id', $user->id)->exists();
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the client.
     */
    public function delete(User $user, Client $client)
    {
        return $user->role === 'admin';
    }
} 