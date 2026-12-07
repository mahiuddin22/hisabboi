<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StaffActivityService;
use Illuminate\Http\Request;

class StaffActivityController extends Controller
{
    public function __construct(private readonly StaffActivityService $staffActivityService)
    {
    }

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->staffActivityService->getActivityOverview(
                $request->user()->business_id,
                $request->only('user_id', 'date'),
                (int) $request->get('per_page', 15)
            ),
        ]);
    }
}
