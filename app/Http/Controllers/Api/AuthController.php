<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Plan;
use App\Models\StaffActivity;
use App\Models\Subscription;
use App\Models\User;
use App\Services\GoogleAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required_without_all:email,phone|nullable|string',
            'email' => 'required_without_all:login,phone|nullable|string',
            'phone' => 'required_without_all:login,email|nullable|string',
            'password' => 'required|string',
            'device_name' => 'nullable|string',
        ], [
            'login.required_without_all' => 'ইমেইল অথবা মোবাইল নম্বর দেওয়া আবশ্যক।',
            'email.required_without_all' => 'ইমেইল অথবা মোবাইল নম্বর দেওয়া আবশ্যক।',
            'phone.required_without_all' => 'ইমেইল অথবা মোবাইল নম্বর দেওয়া আবশ্যক।',
            'password.required' => 'পাসওয়ার্ড দেওয়া আবশ্যক।',
        ]);

        $identifier = trim((string) ($request->input('login') ?? $request->input('email') ?? $request->input('phone')));

        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->orWhere('email', $identifier)->first();

        if (!$user || !$user->password || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'ইমেইল/মোবাইল নম্বর অথবা পাসওয়ার্ড সঠিক নয়।',
            ], 401);
        }

        return $this->issueAuthResponse($user, $request, 'লগিন সফল হয়েছে।');
    }

    public function googleLogin(Request $request, GoogleAuthService $googleAuth)
    {
        $request->validate([
            'id_token' => 'required_without:access_token|nullable|string',
            'access_token' => 'required_without:id_token|nullable|string',
            'device_name' => 'nullable|string',
            'shop_name' => 'nullable|string|max:255',
        ], [
            'id_token.required_without' => 'গুগল id_token অথবা access_token দেওয়া আবশ্যক।',
            'access_token.required_without' => 'গুগল id_token অথবা access_token দেওয়া আবশ্যক।',
        ]);

        $googleUser = $request->filled('id_token')
            ? $googleAuth->getUserFromIdToken((string) $request->input('id_token'))
            : $googleAuth->getUserFromAccessToken((string) $request->input('access_token'));

        if (!$googleUser) {
            return response()->json([
                'success' => false,
                'message' => 'গুগল টোকেন যাচাই করা যায়নি অথবা মেয়াদ শেষ হয়েছে।',
            ], 401);
        }

        $user = $googleAuth->findOrCreateUser($googleUser, $request->input('shop_name'));

        return $this->issueAuthResponse($user, $request, 'গুগল লগিন সফল হয়েছে।');
    }

    private function issueAuthResponse(User $user, Request $request, string $message)
    {
        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় রয়েছে। অ্যাডমিনের সাথে যোগাযোগ করুন।',
            ], 403);
        }

        $business = $user->business;
        if (!$user->isSuperAdmin() && $business && !$business->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'আপনার দোকান অ্যাকাউন্টটি সাময়িকভাবে স্থগিত রাখা হয়েছে। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।',
                'is_business_inactive' => true,
            ], 403);
        }

        if (!$user->isSuperAdmin() && $business && !$business->hasActiveSubscription()) {
            return response()->json([
                'success' => false,
                'message' => 'আপনার দোকানের সাবস্ক্রিপশন মেয়াদ শেষ হয়ে গেছে। দয়া করে রিনিউ করুন।',
                'is_subscription_expired' => true,
            ], 403);
        }

        // লগইন এক্টিভিটি রেকর্ড (superadmin ছাড়া)
        if (!$user->isSuperAdmin() && $user->business_id) {
            StaffActivity::create([
                'user_id' => $user->id,
                'business_id' => $user->business_id,
                'logged_in_at' => now(),
                'last_seen_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        $deviceName = $request->device_name ?? 'API Client';
        $token = $user->createToken($deviceName)->plainTextToken;
        $activeSub = $business ? $business->activeSubscription()->with('plan')->first() : null;
        $hasProPlan = $user->isSuperAdmin() || ($business ? $business->hasProPlan() : false);

        return response()->json([
            'success' => true,
            'message' => $message,
            'token' => $token,
            'has_pro_plan' => $hasProPlan,
            'active_subscription' => $activeSub,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => $user->avatar,
                'role' => $user->role,
                'role_display_name' => $user->role_display_name,
                'is_superadmin' => $user->isSuperAdmin(),
                'permissions' => $user->getEffectivePermissions(),
            ],
            'business' => $business ? [
                'id' => $business->id,
                'name' => $business->name,
                'phone' => $business->phone,
                'email' => $business->email,
                'currency' => $business->currency,
                'address' => $business->address,
                'logo' => $business->logo,
                'invoice_footer' => $business->invoice_footer,
                'has_pro_plan' => $hasProPlan,
            ] : null,
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'shop_name' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'address' => 'nullable|string|max:500',
            'device_name' => 'nullable|string',
        ], [
            'shop_name.required' => 'দোকানের নাম দেওয়া আবশ্যক।',
            'name.required' => 'আপনার নাম দিন।',
            'phone.required' => 'মোবাইল নম্বর দিন।',
            'email.required' => 'ইমেইল ঠিকানা দিন।',
            'email.unique' => 'এই ইমেইল দিয়ে ইতোমধ্যে একটি অ্যাকাউন্ট রয়েছে।',
            'password.required' => 'পাসওয়ার্ড দিন।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
            'password.confirmed' => 'পাসওয়ার্ড নিশ্চিতকরণ মিলছে না।',
        ]);

        $result = DB::transaction(function () use ($request) {
            $business = Business::create([
                'name' => $request->shop_name,
                'slug' => Str::slug($request->shop_name) . '-' . rand(100, 999),
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address ?? 'বাংলাদেশ',
                'currency' => '৳',
                'invoice_footer' => 'আমাদের সাথে কেনাকাটা করার জন্য ধন্যবাদ!',
                'is_active' => true,
            ]);

            $trialPlan = Plan::where('slug', 'trial')->first() ?? Plan::first();
            if ($trialPlan) {
                Subscription::create([
                    'business_id' => $business->id,
                    'plan_id' => $trialPlan->id,
                    'billing_cycle' => 'trial',
                    'price' => 0,
                    'starts_at' => now(),
                    'ends_at' => now()->addDays(14),
                    'status' => 'active',
                    'notes' => '১৪ দিনের বিনামূল্যে ট্রায়াল প্যাকেজ',
                ]);
            }

            $user = User::create([
                'business_id' => $business->id,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => 'owner',
                'is_active' => true,
            ]);

            return compact('business', 'user');
        });

        $deviceName = $request->device_name ?? 'API Client';
        $token = $result['user']->createToken($deviceName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'অভিনন্দন! আপনার দোকান অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে এবং ১৪ দিনের ফ্রি ট্রায়াল শুরু হয়েছে।',
            'token' => $token,
            'has_pro_plan' => false,
            'user' => $result['user'],
            'business' => $result['business'],
        ], 201);
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'এই ইমেইল ঠিকানায় কোনো অ্যাকাউন্ট খুঁজে পাওয়া যায়নি।',
            ], 404);
        }

        $rawToken = Str::random(64);
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($rawToken),
            'created_at' => now(),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $rawToken,
            'email' => $user->email,
        ]);

        try {
            Mail::send('emails.password-reset', [
                'user' => $user,
                'resetUrl' => $resetUrl,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject('পাসওয়ার্ড রিসেট লিংক - HisabBoi (হিসাববই)');
            });
        } catch (\Throwable $e) {
            Log::warning('API password reset mail failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'আপনার ইমেইলে পাসওয়ার্ড রিসেট লিংক পাঠানো হয়েছে।',
            'reset_token' => app()->environment('local') ? $rawToken : null,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'পাসওয়ার্ড রিসেটের অনুরোধটি খুঁজে পাওয়া যায়নি অথবা ইতোমধ্যে ব্যবহৃত হয়েছে।',
            ], 422);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return response()->json([
                'success' => false,
                'message' => 'রিসেট টোকেনের মেয়াদ শেষ হয়ে গেছে। দয়া করে পুনরায় চেষ্টা করুন।',
            ], 422);
        }

        if (!Hash::check($request->token, $record->token)) {
            return response()->json([
                'success' => false,
                'message' => 'অবৈধ বা অকার্যকর পাসওয়ার্ড রিসেট টোকেন।',
            ], 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'কোনো ব্যবহারকারী খুঁজে পাওয়া যায়নি।',
            ], 404);
        }

        $user->update(['password' => Hash::make($request->password)]);
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json([
            'success' => true,
            'message' => 'আপনার পাসওয়ার্ড সফলভাবে রিসেট করা হয়েছে।',
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $business = $user->business;
        $activeSub = $business ? $business->activeSubscription()->with('plan')->first() : null;
        $daysLeft = $activeSub ? max(0, (int) now()->diffInDays($activeSub->ends_at, false)) : 0;
        $hasProPlan = $user->isSuperAdmin() || ($business ? $business->hasProPlan() : false);

        return response()->json([
            'success' => true,
            'user' => $user,
            'permissions' => $user->getEffectivePermissions(),
            'business' => $business,
            'active_subscription' => $activeSub,
            'has_pro_plan' => $hasProPlan,
            'days_left' => $daysLeft,
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user && !$user->isSuperAdmin() && $user->business_id) {
            $activity = StaffActivity::where('user_id', $user->id)
                ->whereNull('logged_out_at')
                ->latest('logged_in_at')
                ->first();

            if ($activity) {
                $activity->update([
                    'logged_out_at' => now(),
                    'last_seen_at' => now(),
                ]);
            }
        }

        $user->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'সফলভাবে লগআউট সম্পন্ন হয়েছে।',
        ]);
    }
}
