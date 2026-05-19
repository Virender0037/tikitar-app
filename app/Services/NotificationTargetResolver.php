<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\User;

class NotificationTargetResolver
{
    public function userIds(AdminNotification $n): array
    {
        return match ($n->target_type) {
            'all' => User::query()->pluck('id')->all(),
            'team' => $this->teamUserIds($n->team_manager_id),
            'individual' => array_values(array_unique(array_filter($n->user_ids ?? []))),
            default => [],
        };
    }

    private function teamUserIds(?int $managerId): array
    {
        if (!$managerId) return [];

        $memberIds = User::query()
            ->where('reporting_to', $managerId)
            ->pluck('id')
            ->all();

        // include manager also
        $memberIds[] = $managerId;

        return array_values(array_unique($memberIds));
    }
}
