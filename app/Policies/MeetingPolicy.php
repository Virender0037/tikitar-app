<?php

namespace App\Policies;

use App\Models\Meeting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MeetingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any meetings.
     */
    public function viewAny(User $user)
    {
        return in_array($user->role, ['admin', 'account']);
    }

    /**
     * Determine whether the user can view the meeting.
     */
    public function view(User $user, Meeting $meeting)
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->id === $meeting->user_id;
    }

    /**
     * Determine whether the user can create meetings.
     */
    public function create(User $user)
    {
        return in_array($user->role, ['admin', 'account']);
    }

    /**
     * Determine whether the user can update the meeting.
     */
    public function update(User $user, Meeting $meeting)
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->id === $meeting->user_id;
    }

    /**
     * Determine whether the user can delete the meeting.
     */
    public function delete(User $user, Meeting $meeting)
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->id === $meeting->user_id;
    }
} 