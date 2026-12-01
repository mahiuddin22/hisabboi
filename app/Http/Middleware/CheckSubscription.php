<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // সুপার অ্যাডমিনের জন্য সাবস্ক্রিপশন চেক করার দরকার নেই
        if (!$user || $user->isSuperAdmin()) {
            return $next($request);
        }

        $business = $user->business;

        $isApi = $request->expectsJson() || $request->is('api/*');

        if (!$business) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'আপনার কোনো ব্যবসার অ্যাকাউন্ট পাওয়া যায়নি।',
                ], 403);
            }
            auth()->logout();
            return redirect()->route('login')->with('error', 'আপনার কোনো ব্যবসার অ্যাকাউন্ট পাওয়া যায়নি।');
        }

        // দোকান যদি ব্লক/ইনঅ্যাক্টিভ করা থাকে
        if (!$business->is_active) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'আপনার দোকান অ্যাকাউন্টটি সাময়িকভাবে স্থগিত রাখা হয়েছে। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।',
                    'is_business_inactive' => true,
                ], 403);
            }
            auth()->logout();
            return redirect()->route('login')->with('error', 'আপনার দোকান অ্যাকাউন্টটি সাময়িকভাবে স্থগিত রাখা হয়েছে। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।');
        }

        // সাবস্ক্রিপশন চেক
        if (!$business->hasActiveSubscription()) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'আপনার দোকানের সাবস্ক্রিপশন মেয়াদ শেষ হয়ে গেছে। দয়া করে রিনিউ করুন।',
                    'is_subscription_expired' => true,
                ], 403);
            }
            // সাবস্ক্রিপশন পেজে রিডাইরেক্ট করা কিন্তু সাবস্ক্রিপশন ও লগআউট রুট এলাউ করা
            if (!$request->routeIs('subscription.*') && !$request->routeIs('logout')) {
                return redirect()->route('subscription.notice');
            }
        }

        return $next($request);
    }
}
