<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use App\Services\GoogleAuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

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

        $identifier = (string) ($request->input('login') ?? $request->input('email') ?? $request->input('phone'));
        $user = $this->authService->attemptCredentialsLogin($identifier, $request->password);

        if (!$user) {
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

        $this->authService->recordLoginActivity($user, $request->ip(), $request->userAgent());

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

        $result = $this->authService->registerBusinessOwner(
            $request->only('shop_name', 'name', 'phone', 'email', 'password', 'address')
        );

        $deviceName = $request->device_name ?? 'API Client';
        $token = $result['user']->createToken($deviceName)->plainTextToken;
        $trialDays = $result['trial_days'] ?? 14;

        return response()->json([
            'success' => true,
            'message' => "অভিনন্দন! আপনার দোকান অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে এবং {$trialDays} দিনের ফ্রি ট্রায়াল শুরু হয়েছে।",
            'token' => $token,
            'has_pro_plan' => false,
            'trial_days' => $trialDays,
            'user' => $result['user'],
            'business' => $result['business'],
        ], 201);
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $reset = $this->authService->sendPasswordResetLink($request->email);
        if (!$reset) {
            return response()->json([
                'success' => false,
                'message' => 'এই ইমেইল ঠিকানায় কোনো অ্যাকাউন্ট খুঁজে পাওয়া যায়নি।',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'আপনার ইমেইলে পাসওয়ার্ড রিসেট লিংক পাঠানো হয়েছে।',
            'reset_token' => app()->environment('local') ? $reset['raw_token'] : null,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        try {
            $this->authService->resetPassword($request->email, $request->token, $request->password);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() ?: 422);
        }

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
        $this->authService->recordLogoutActivity($user);
        $user->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'সফলভাবে লগআউট সম্পন্ন হয়েছে।',
        ]);
    }
}
