<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckProPlan
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && $user->isSuperAdmin()) {
            return $next($request);
        }

        $business = $user?->business;

        if (!$business || !$business->hasProPlan()) {
            $message = 'এই সুবিধাটি শুধুমাত্র প্রো / আনলিমিটেড প্যাকেজের জন্য প্রযোজ্য। ব্যবহার করতে অনুগ্রহ করে প্যাকেজ আপগ্রেড করুন।';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'requires_upgrade' => true,
                ], 403);
            }

            return redirect()->route('subscription.index')->with('error', $message);
        }

        return $next($request);
    }
}
