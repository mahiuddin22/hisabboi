<?php

namespace App\Providers;

use App\Models\Notice;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (!View::shared('errors')) {
            View::share('errors', session()->get('errors', new \Illuminate\Support\ViewErrorBag()));
        }

        View::composer('*', function ($view) {
            try {
                $helpline = SystemSetting::getHelpline();
            } catch (\Throwable $e) {
                $helpline = [];
            }

            $emergencyNotices = collect();
            $normalNotices    = collect();

            if (auth()->check()) {
                $user = auth()->user();
                $businessId = $user->business_id;

                try {
                    $emergencyNotices = Notice::activeForBusiness($businessId)
                        ->where('type', 'emergency')
                        ->latest()
                        ->get();

                    // দোকান মালিকের জন্য প্যাকেজ মেয়াদ শেষ স্বয়ংক্রিয় জরুরি নোটিশ
                    if ($user->isOwner() && $user->business) {
                        $business = $user->business;
                        $isNoticeEnabled = SystemSetting::get('sub_expiry_notice_active', '1') === '1';

                        if ($isNoticeEnabled) {
                            $thresholdDays = (int) SystemSetting::get('sub_expiry_notice_days', '7');
                            $sub = $business->activeSubscription;

                            $shouldShow = false;
                            $daysLeft = 0;
                            $expiryFormatted = '';
                            $planName = '';

                            if ($sub && $sub->ends_at) {
                                $daysLeft = (int) ceil(now()->diffInDays($sub->ends_at, false));
                                if ($daysLeft <= $thresholdDays) {
                                    $shouldShow = true;
                                    $expiryFormatted = $sub->ends_at->format('d M, Y');
                                    $planName = $sub->plan ? $sub->plan->name : 'প্যাকেজ';
                                }
                            } else {
                                // সাবস্ক্রিপশন মেয়াদোত্তীর্ণ বা নেই
                                $lastSub = $business->currentSubscription;
                                if ($lastSub) {
                                    $shouldShow = true;
                                    $daysLeft = 0;
                                    $expiryFormatted = $lastSub->ends_at ? $lastSub->ends_at->format('d M, Y') : 'মেয়াদোত্তীর্ণ';
                                    $planName = $lastSub->plan ? $lastSub->plan->name : 'প্যাকেজ';
                                }
                            }

                            if ($shouldShow) {
                                if ($daysLeft > 0) {
                                    $customTitle = SystemSetting::get('sub_expiry_notice_title', 'প্যাকেজের মেয়াদ শেষের সতর্কবার্তা!');
                                    $customMessage = SystemSetting::get(
                                        'sub_expiry_notice_message',
                                        'আপনার দোকানের প্যাকেজের মেয়াদ {days_left} দিন পর ({expiry_date}) শেষ হয়ে যাবে। সেবা সচল রাখতে দ্রুত প্যাকেজ রিনিউ করুন।'
                                    );
                                } else {
                                    $customTitle = SystemSetting::get('sub_expired_notice_title', 'প্যাকেজের মেয়াদ শেষ হয়ে গেছে!');
                                    $customMessage = SystemSetting::get(
                                        'sub_expired_notice_message',
                                        'আপনার দোকানের প্যাকেজের মেয়াদ শেষ হয়ে গেছে ({expiry_date})। সেবা সচল রাখতে অবিলম্বে প্যাকেজ রিনিউ করুন।'
                                    );
                                }

                                $replaceFrom = ['{days_left}', '{expiry_date}', '{plan_name}', '{shop_name}'];
                                $replaceTo   = [
                                    $daysLeft > 0 ? (string)$daysLeft : '০',
                                    $expiryFormatted,
                                    $planName,
                                    $business->name ?? ''
                                ];

                                $finalMessage = str_replace($replaceFrom, $replaceTo, $customMessage);
                                $finalTitle   = str_replace($replaceFrom, $replaceTo, $customTitle);

                                $autoNotice = new Notice([
                                    'title'       => $finalTitle,
                                    'message'     => $finalMessage,
                                    'type'        => 'emergency',
                                    'target_type' => 'specific',
                                    'business_id' => $businessId,
                                    'is_active'   => true,
                                ]);
                                $autoNotice->id = 0;
                                $autoNotice->created_at = now();

                                $emergencyNotices->prepend($autoNotice);
                            }
                        }
                    }

                    $normalNotices = Notice::activeForBusiness($businessId)
                        ->where('type', 'normal')
                        ->latest()
                        ->take(10)
                        ->get();
                } catch (\Throwable $e) {
                    // Fallback
                }
            }

            $view->with([
                'systemHelpline'         => $helpline,
                'systemEmergencyNotices' => $emergencyNotices,
                'systemNormalNotices'    => $normalNotices,
            ]);
        });
    }
}
