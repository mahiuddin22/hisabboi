<?php

namespace App\Http\Controllers;

use App\Services\StaffActivityService;
use Illuminate\Http\Request;

class StaffActivityController extends Controller
{
    public function __construct(private readonly StaffActivityService $staffActivityService)
    {
    }

    public function index(Request $request)
    {
        $data = $this->staffActivityService->getActivityOverview(
            auth()->user()->business_id,
            $request->only('user_id', 'date'),
            15,
            true
        );

        return view('staff.activity', [
            'staffMembers' => $data['staff_members'],
            'onlineCount' => $data['online_count'],
            'offlineCount' => $data['offline_count'],
            'totalStaff' => $data['total_staff'],
            'todayLogins' => $data['today_logins'],
            'activities' => $data['activities'],
        ]);
    }
}
