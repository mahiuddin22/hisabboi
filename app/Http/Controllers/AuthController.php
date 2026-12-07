<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\User;
use App\Services\AuthService;
use App\Services\GoogleAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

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

        $user = $this->authService->attemptCredentialsLogin($identifier, $request->password);
        if ($user) {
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

        $this->authService->recordLoginActivity($user, $request->ip(), $request->userAgent());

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

        $result = $this->authService->registerBusinessOwner(
            $request->only('shop_name', 'name', 'phone', 'email', 'password', 'address')
        );

        Auth::login($result['user']);
        $trialDays = $result['trial_days'] ?? 14;

        return redirect()->route('dashboard')->with('success', "অভিনন্দন! আপনার দোকান অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে এবং {$trialDays} দিনের ফ্রি ট্রায়াল শুরু হয়েছে।");
    }

    public function logout(Request $request)
    {
        $this->authService->recordLogoutActivity(Auth::user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'আপনি সফলভাবে লগআউট হয়েছেন।');
    }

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

        $reset = $this->authService->sendPasswordResetLink($request->email);
        if (!$reset) {
            return back()->with('error', 'এই ইমেইল ঠিকানায় কোনো অ্যাকাউন্ট খুঁজে পাওয়া যায়নি।')->withInput();
        }

        return back()->with('status', 'আপনার ইমেইলে পাসওয়ার্ড রিসেট করার একটি নিরাপদ লিংক পাঠানো হয়েছে। ইনবক্স ও স্প্যাম ফোল্ডার চেক করুন।')
            ->with('dev_reset_link', $reset['reset_url']);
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

        try {
            $this->authService->resetPassword($request->email, $request->token, $request->password);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('login')->with('success', 'আপনার পাসওয়ার্ড সফলভাবে রিসেট করা হয়েছে! অনুগ্রহ করে নতুন পাসওয়ার্ড দিয়ে লগইন করুন।');
    }
}
