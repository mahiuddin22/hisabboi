<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Plan;
use App\Models\StaffActivity;
use App\Models\Subscription;
use App\Models\User;
use App\Services\GoogleAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $identifier = trim((string) ($request->input('login') ?? $request->input('email') ?? $request->input('phone') ?? ''));
        $request->merge(['login_identifier' => $identifier]);

        $request->validate([
            'login_identifier' => 'required|string',
            'password' => 'required|string',
        ], [
            'login_identifier.required' => 'ইমেইল অথবা মোবাইল নম্বর দেওয়া আবশ্যক।',
            'password.required' => 'পাসওয়ার্ড দেওয়া আবশ্যক।',
        ]);

        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->orWhere('email', $identifier)->first();

        if ($user && $user->password && Hash::check($request->password, $user->password)) {
            return $this->completeWebLogin($user, $request, $request->boolean('remember'));
        }

        return back()->withErrors([
            'login' => 'ইমেইল/মোবাইল নম্বর অথবা পাসওয়ার্ড সঠিক নয়।',
        ])->withInput($request->only('login', 'email', 'phone'));
    }

    public function redirectToGoogle(GoogleAuthService $googleAuth)
    {
        if (!$googleAuth->isConfigured()) {
            return redirect()->route('login')->with('error', 'গুগল লগইন কনফিগার করা হয়নি। অনুগ্রহ করে অ্যাডমিনের সাথে যোগাযোগ করুন।');
        }

        $state = Str::random(40);
        session(['google_oauth_state' => $state]);

        return redirect()->away($googleAuth->getAuthorizationUrl($state));
    }

    public function handleGoogleCallback(Request $request, GoogleAuthService $googleAuth)
    {
        $expectedState = session()->pull('google_oauth_state');

        if ($request->filled('error') || !$request->filled('code') || !$expectedState || !hash_equals($expectedState, (string) $request->query('state'))) {
            return redirect()->route('login')->with('error', 'গুগল লগইন বাতিল বা ব্যর্থ হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।');
        }

        $googleUser = $googleAuth->getUserFromCode((string) $request->query('code'));
        if (!$googleUser) {
            return redirect()->route('login')->with('error', 'গুগল অ্যাকাউন্ট যাচাই করা যায়নি। অনুগ্রহ করে আবার চেষ্টা করুন।');
        }

        $user = $googleAuth->findOrCreateUser($googleUser);

        return $this->completeWebLogin($user, $request, true);
    }

    private function completeWebLogin(User $user, Request $request, bool $remember = false)
    {
        if (!$user->is_active) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় রয়েছে। অ্যাডমিনের সাথে যোগাযোগ করুন।');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        // লগইন এক্টিভিটি রেকর্ড করো (superadmin ছাড়া)
        if (!$user->isSuperAdmin() && $user->business_id) {
            StaffActivity::create([
                'user_id'      => $user->id,
                'business_id'  => $user->business_id,
                'logged_in_at' => now(),
                'last_seen_at' => now(),
                'ip_address'   => $request->ip(),
                'user_agent'   => $request->userAgent(),
            ]);
        }

        if ($user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        $plans = Plan::where('is_active', true)->get();
        return view('auth.register', compact('plans'));
    }

    public function register(Request $request)
    {
        $request->validate([
            'shop_name' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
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

        // ১. বিজনেস তৈরি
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

        // ২. ১৪ দিনের ফ্রি ট্রায়াল সাবস্ক্রিপশন বরাদ্দ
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

        // ৩. শপ ওনার ইউজার তৈরি
        $user = User::create([
            'business_id' => $business->id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'owner',
            'is_active' => true,
        ]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'অভিনন্দন! আপনার দোকান অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে এবং ১৪ দিনের ফ্রি ট্রায়াল শুরু হয়েছে।');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();

        // লগআউট টাইম রেকর্ড করো
        if ($user && !$user->isSuperAdmin() && $user->business_id) {
            $activity = StaffActivity::where('user_id', $user->id)
                ->whereNull('logged_out_at')
                ->latest('logged_in_at')
                ->first();

            if ($activity) {
                $activity->update([
                    'logged_out_at' => now(),
                    'last_seen_at'  => now(),
                ]);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'আপনি সফলভাবে লগআউট হয়েছেন।');
    }

    // ============================================================
    // পাসওয়ার্ড পুনরুদ্ধার (Forgot & Reset Password)
    // ============================================================

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'ইমেইল দেওয়া আবশ্যক।',
            'email.email'    => 'সঠিক ইমেইল ঠিকানা দিন।',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->with('error', 'এই ইমেইল ঠিকানায় কোনো অ্যাকাউন্ট খুঁজে পাওয়া যায়নি।')->withInput();
        }

        // সিকিউর রেন্ডম টোকেন
        $rawToken = Str::random(64);

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        DB::table('password_reset_tokens')->insert([
            'email'      => $user->email,
            'token'      => Hash::make($rawToken),
            'created_at' => now(),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $rawToken,
            'email' => $user->email,
        ]);

        // ইমেইল প্রেরণ
        try {
            Mail::send('emails.password-reset', [
                'user'     => $user,
                'resetUrl' => $resetUrl,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject('পাসওয়ার্ড রিসেট লিংক - HisabBoi (হিসাববই)');
            });
        } catch (\Throwable $e) {
            Log::warning('Password reset mail failed: ' . $e->getMessage());
        }

        return back()->with('status', 'আপনার ইমেইলে পাসওয়ার্ড রিসেট করার একটি নিরাপদ লিংক পাঠানো হয়েছে। ইনবক্স ও স্প্যাম ফোল্ডার চেক করুন।')
            ->with('dev_reset_link', $resetUrl);
    }

    public function showResetPassword(Request $request, $token)
    {
        $email = $request->query('email');
        return view('auth.reset-password', compact('token', 'email'));
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|min:6|confirmed',
        ], [
            'email.required'     => 'ইমেইল দেওয়া আবশ্যক।',
            'password.required'  => 'নতুন পাসওয়ার্ড দিন।',
            'password.min'       => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
            'password.confirmed' => 'পাসওয়ার্ড নিশ্চিতকরণ মিলছে না।',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (!$record) {
            return back()->with('error', 'পাসওয়ার্ড রিসেটের অনুরোধটি খুঁজে পাওয়া যায়নি অথবা ইতোমধ্যে ব্যবহৃত হয়েছে।')->withInput();
        }

        // মেয়াদ ৬০ মিনিট চেক
        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()->with('error', 'রিসেট লিংকের মেয়াদ শেষ হয়ে গেছে। দয়া করে পুনরায় চেষ্টা করুন।')->withInput();
        }

        // টোকেন হ্যাশ যাচাই
        if (!Hash::check($request->token, $record->token)) {
            return back()->with('error', 'অবৈধ বা অকার্যকর পাসওয়ার্ড রিসেট লিংক।')->withInput();
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()->with('error', 'কোনো ব্যবহারকারী খুঁজে পাওয়া যায়নি।');
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // ব্যবহৃত টোকেন মুছে ফেলা
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('login')->with('success', 'আপনার পাসওয়ার্ড সফলভাবে রিসেট করা হয়েছে! অনুগ্রহ করে নতুন পাসওয়ার্ড দিয়ে লগইন করুন।');
    }
}
