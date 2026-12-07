<?php

namespace App\Http\Controllers;

use App\Services\SettingService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settingService)
    {
    }

    public function index()
    {
        $business = auth()->user()->business;
        return view('settings.index', compact('business'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'phone'    => 'nullable|string|max:20',
            'currency' => 'required|string|max:10',
            'logo'     => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
        ]);

        $this->settingService->updateBusiness(
            auth()->user()->business,
            $request->only('name', 'phone', 'email', 'address', 'currency', 'invoice_footer'),
            $request->file('logo')
        );

        return back()->with('success', 'দোকানের সেটিংস ও ছবি সফলভাবে আপডেট করা হয়েছে।');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:6|confirmed',
        ], [
            'current_password.required'         => 'বর্তমান পাসওয়ার্ড দেওয়া আবশ্যক।',
            'current_password.current_password' => 'বর্তমান পাসওয়ার্ডটি সঠিক নয়।',
            'password.required'                 => 'নতুন পাসওয়ার্ড দিন।',
            'password.min'                      => 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
            'password.confirmed'                => 'নতুন পাসওয়ার্ড নিশ্চিতকরণ মিলছে না।',
        ]);

        $this->settingService->updatePassword(auth()->user(), $request->password);

        return back()->with('success_password', 'আপনার পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে।');
    }
}
