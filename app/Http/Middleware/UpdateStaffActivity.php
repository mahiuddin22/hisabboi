<?php

namespace App\Http\Middleware;

use App\Models\StaffActivity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UpdateStaffActivity
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (!$user->isSuperAdmin() && $user->business_id) {
                // Find latest open session (logged_out_at is null)
                $activity = StaffActivity::where('user_id', $user->id)
                    ->whereNull('logged_out_at')
                    ->latest('logged_in_at')
                    ->first();

                if (!$activity) {
                    // Create an activity session if none exists
                    StaffActivity::create([
                        'user_id'      => $user->id,
                        'business_id'  => $user->business_id,
                        'logged_in_at' => now(),
                        'last_seen_at' => now(),
                        'ip_address'   => $request->ip(),
                        'user_agent'   => $request->userAgent(),
                    ]);
                } elseif (!$activity->last_seen_at || $activity->last_seen_at->diffInMinutes(now()) >= 1) {
                    // Update last_seen_at if at least 1 minute has passed
                    $activity->update([
                        'last_seen_at' => now(),
                        'ip_address'   => $request->ip(),
                    ]);
                }
            }
        }

        return $next($request);
    }
}
