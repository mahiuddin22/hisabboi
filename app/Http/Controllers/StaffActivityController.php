<?php

namespace App\Http\Controllers;

use App\Models\StaffActivity;
use App\Models\User;
use Illuminate\Http\Request;

class StaffActivityController extends Controller
{
    public function index(Request $request)
    {
        $businessId = auth()->user()->business_id;

        // সব স্টাফ (মালিকসহ) এবং তাদের সর্বশেষ এক্টিভিটি
        $staffMembers = User::where('business_id', $businessId)
            ->where('role', '!=', 'superadmin')
            ->with(['latestActivity'])
            ->orderBy('name')
            ->get();

        // অনলাইন ও অফলাইন হিসাব (১৫ মিনিটের মধ্যে সক্রিয় এবং লগআউট হয়নি)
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

        // বিস্তারিত এক্টিভিটি লগ কুয়েরি
        $query = StaffActivity::where('business_id', $businessId)
            ->with('user')
            ->latest('logged_in_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('logged_in_at', $request->date);
        }

        $activities = $query->paginate(15)->withQueryString();

        return view('staff.activity', compact(
            'staffMembers',
            'onlineCount',
            'offlineCount',
            'totalStaff',
            'todayLogins',
            'activities'
        ));
    }
}
