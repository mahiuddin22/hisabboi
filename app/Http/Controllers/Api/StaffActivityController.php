<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StaffActivity;
use App\Models\User;
use Illuminate\Http\Request;

class StaffActivityController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;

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

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('logged_in_at', $request->date);
        }

        $activities = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => [
                'staff_members' => $staffMembers,
                'online_count' => $onlineCount,
                'offline_count' => $offlineCount,
                'total_staff' => $totalStaff,
                'today_logins' => $todayLogins,
                'activities' => $activities,
            ],
        ]);
    }
}
