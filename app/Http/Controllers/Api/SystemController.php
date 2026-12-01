<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

class SystemController extends Controller
{
    public function helpline()
    {
        return response()->json([
            'success' => true,
            'data' => SystemSetting::getHelpline(),
        ]);
    }

    public function notices(Request $request)
    {
        $user = $request->user();
        $businessId = $user?->business_id;

        $notices = Notice::activeForBusiness($businessId)
            ->orderByRaw("FIELD(type, 'emergency', 'normal')")
            ->latest()
            ->get();

        $expiryNotice = null;
        if ($user && !$user->isSuperAdmin() && $user->business) {
            $isEnabled = SystemSetting::get('sub_expiry_notice_active', '1') === '1';
            if ($isEnabled) {
                $warningDays = (int) SystemSetting::get('sub_expiry_notice_days', '7');
                $activeSub = $user->business->activeSubscription;
                if (!$activeSub) {
                    $latestSub = $user->business->currentSubscription;
                    $expiryDate = $latestSub?->ends_at?->format('d M, Y') ?? 'N/A';
                    $expiryNotice = [
                        'status' => 'expired',
                        'title' => SystemSetting::get('sub_expired_notice_title', 'প্যাকেজের মেয়াদ শেষ হয়ে গেছে!'),
                        'message' => str_replace(
                            ['{expiry_date}'],
                            [$expiryDate],
                            SystemSetting::get('sub_expired_notice_message', 'আপনার দোকানের প্যাকেজের মেয়াদ শেষ হয়ে গেছে ({expiry_date})।')
                        ),
                    ];
                } else {
                    $daysLeft = (int) now()->diffInDays($activeSub->ends_at, false);
                    if ($daysLeft <= $warningDays) {
                        $expiryNotice = [
                            'status' => 'expiring_soon',
                            'days_left' => max(0, $daysLeft),
                            'title' => SystemSetting::get('sub_expiry_notice_title', 'প্যাকেজের মেয়াদ শেষের সতর্কবার্তা!'),
                            'message' => str_replace(
                                ['{days_left}', '{expiry_date}'],
                                [max(0, $daysLeft), $activeSub->ends_at->format('d M, Y')],
                                SystemSetting::get('sub_expiry_notice_message', 'আপনার দোকানের প্যাকেজের মেয়াদ {days_left} দিন পর ({expiry_date}) শেষ হয়ে যাবে।')
                            ),
                        ];
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'notices' => $notices,
                'subscription_notice' => $expiryNotice,
            ],
        ]);
    }

    public function translations(?string $locale = null)
    {
        $langDir = base_path('lang');

        if ($locale) {
            if (!in_array($locale, ['bn', 'en'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'অসমর্থিত ভাষা কোড।',
                ], 422);
            }
            $file = $langDir . '/' . $locale . '.json';
            $data = file_exists($file) ? json_decode(file_get_contents($file), true) : [];

            return response()->json([
                'success' => true,
                'locale' => $locale,
                'data' => is_array($data) ? $data : [],
            ]);
        }

        $files = glob($langDir . '/*.json');
        $all = [];
        foreach ($files as $file) {
            $code = pathinfo($file, PATHINFO_FILENAME);
            $data = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
            $all[$code] = is_array($data) ? $data : [];
        }

        return response()->json([
            'success' => true,
            'data' => $all,
        ]);
    }

    public function manual()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'bn_pdf_url' => file_exists(public_path('manual-bn.pdf')) ? url('/manual-bn.pdf') : null,
                'en_pdf_url' => file_exists(public_path('manual.pdf')) ? url('/manual-en.pdf') : null,
                'default_pdf_url' => url('/manual.pdf'),
            ],
        ]);
    }
}
