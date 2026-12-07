<?php

namespace App\Services;

use App\Models\StaffActivity;
use App\Models\User;

class StaffActivityService
{
    public function getActivityOverview(
        int $businessId,
        array $filters = [],
        int $perPage = 15,
        bool $withQueryString = false
    ): array {
        $staffMembers = User::where('business_id', $businessId)
            ->where('role', '!=', 'superadmin')
            ->with(['latestActivity'])
            ->orderBy('name')
            ->get();

        $onlineThreshold = now()->subMinutes(15);
        $onlineCount = 0;

        foreach ($staffMembers as $member) {
            $latest = $member->latestActivity;
            $member->is_online = $latest
                && is_null($latest->logged_out_at)
                && $latest->last_seen_at
                && $latest->last_seen_at >= $onlineThreshold;

            if ($member->is_online) {
                $onlineCount++;
            }
        }

        $totalStaff = $staffMembers->count();
        $offlineCount = $totalStaff - $onlineCount;
        $todayLogins = StaffActivity::where('business_id', $businessId)
            ->whereDate('logged_in_at', today())
            ->count();

        $query = StaffActivity::where('business_id', $businessId)
            ->with('user')
            ->latest('logged_in_at');

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['date'])) {
            $query->whereDate('logged_in_at', $filters['date']);
        }

        $activities = $query->paginate($perPage);
        if ($withQueryString) {
            $activities->withQueryString();
        }

        return [
            'staff_members' => $staffMembers,
            'online_count' => $onlineCount,
            'offline_count' => $offlineCount,
            'total_staff' => $totalStaff,
            'today_logins' => $todayLogins,
            'activities' => $activities,
        ];
    }
}
