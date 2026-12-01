<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\CustomRole;
use App\Models\Notice;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\StaffActivity;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class SuperAdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $totalBusinesses = Business::count();
        $totalUsers = User::where('role', '!=', 'superadmin')->count();
        $totalRevenue = (float) Subscription::where('status', 'active')->sum('price');
        $activeSubscriptions = Subscription::where('status', 'active')->where('ends_at', '>=', now())->count();
        $expiringSoon = Subscription::where('status', 'active')->where('ends_at', '<=', now()->addDays(7))->where('ends_at', '>=', now())->count();
        $totalSalesAllTime = (float) Sale::sum('grand_total');
        $totalCustomRoles = CustomRole::where('is_system', false)->count();

        $onlineThreshold = now()->subMinutes(15);
        $onlineOwnersCount = StaffActivity::whereHas('user', function ($q) {
            $q->where('role', 'owner');
        })
            ->whereNull('logged_out_at')
            ->where('last_seen_at', '>=', $onlineThreshold)
            ->distinct('user_id')
            ->count('user_id');

        $recentBusinesses = Business::with(['currentSubscription.plan'])
            ->latest()
            ->take(5)
            ->get();

        $businesses = Business::with(['currentSubscription.plan', 'users', 'owner.latestActivity'])
            ->latest()
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => compact(
                'totalBusinesses',
                'totalUsers',
                'totalRevenue',
                'activeSubscriptions',
                'expiringSoon',
                'totalSalesAllTime',
                'totalCustomRoles',
                'onlineOwnersCount',
                'recentBusinesses',
                'businesses'
            ),
        ]);
    }

    public function toggleBusiness(Business $business)
    {
        $business->update(['is_active' => !$business->is_active]);
        $status = $business->is_active ? 'সক্রিয়' : 'স্থগিত';

        return response()->json([
            'success' => true,
            'message' => "দোকান অ্যাকাউন্ট {$status} করা হয়েছে।",
            'data' => $business->fresh(),
        ]);
    }

    public function businessDetail(Business $business)
    {
        $business->load(['users', 'subscriptions.plan', 'owner.activities', 'owner.latestActivity']);
        $plans = Plan::where('is_active', true)->get();

        $owner = $business->owner ?? $business->users->where('role', 'owner')->first();
        $ownerStats = $owner ? $owner->getActivityStats() : null;

        $stats = [
            'total_sales' => (float) Sale::where('business_id', $business->id)->sum('grand_total'),
            'total_invoices' => Sale::where('business_id', $business->id)->count(),
            'total_users' => $business->users->count(),
            'sub_start' => optional($business->activeSubscription)->starts_at,
            'sub_end' => optional($business->activeSubscription)->ends_at,
        ];

        return response()->json([
            'success' => true,
            'data' => compact('business', 'plans', 'stats', 'owner', 'ownerStats'),
        ]);
    }

    public function extendSubscription(Request $request, Business $business)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'days' => 'required|integer|min:1|max:365',
        ]);

        $sub = $business->activeSubscription;

        if ($sub) {
            $sub->update([
                'ends_at' => $sub->ends_at->addDays($request->days),
                'status' => 'active',
            ]);
        } else {
            $sub = Subscription::create([
                'business_id' => $business->id,
                'plan_id' => $request->plan_id,
                'billing_cycle' => 'manual',
                'price' => 0,
                'starts_at' => now(),
                'ends_at' => now()->addDays($request->days),
                'status' => 'active',
                'notes' => 'সুপার অ্যাডমিন কর্তৃক ম্যানুয়ালি যুক্ত করা হয়েছে।',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "সাবস্ক্রিপশন {$request->days} দিন বাড়ানো হয়েছে।",
            'data' => $sub->fresh(),
        ]);
    }

    public function plans()
    {
        return response()->json([
            'success' => true,
            'data' => Plan::withCount('subscriptions')->get(),
        ]);
    }

    public function storePlan(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|string|regex:/^[a-z0-9_-]+$/|unique:plans,slug',
            'monthly_price' => 'required|numeric|min:0',
            'yearly_price' => 'required|numeric|min:0',
            'product_limit' => 'nullable|integer',
            'user_limit' => 'nullable|integer',
            'invoice_limit_monthly' => 'nullable|integer',
        ]);

        $plan = Plan::create([
            'name' => $request->name,
            'slug' => Str::slug($request->slug),
            'monthly_price' => $request->monthly_price,
            'yearly_price' => $request->yearly_price,
            'product_limit' => $request->product_limit ?? -1,
            'user_limit' => $request->user_limit ?? 5,
            'invoice_limit_monthly' => $request->invoice_limit_monthly ?? -1,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নতুন প্যাকেজ সফলভাবে তৈরি হয়েছে।',
            'data' => $plan,
        ], 201);
    }

    public function updatePlan(Request $request, Plan $plan)
    {
        $request->validate([
            'name' => 'required|string',
            'monthly_price' => 'required|numeric|min:0',
            'yearly_price' => 'required|numeric|min:0',
        ]);

        $plan->update([
            'name' => $request->name,
            'monthly_price' => $request->monthly_price,
            'yearly_price' => $request->yearly_price,
            'product_limit' => $request->product_limit ?? -1,
            'user_limit' => $request->user_limit ?? 1,
            'invoice_limit_monthly' => $request->invoice_limit_monthly ?? -1,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'প্যাকেজ রেট সফলভাবে আপডেট করা হয়েছে।',
            'data' => $plan->fresh(),
        ]);
    }

    public function destroyPlan(Plan $plan)
    {
        if ($plan->subscriptions()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'এই প্যাকেজে সক্রিয় সাবস্ক্রিপশন থাকায় মুছে ফেলা যাচ্ছে না।',
            ], 422);
        }

        $plan->delete();

        return response()->json([
            'success' => true,
            'message' => 'প্যাকেজ মুছে ফেলা হয়েছে।',
        ]);
    }

    public function roles()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'roles' => CustomRole::withCount('users')->orderBy('is_system', 'desc')->get(),
                'available_permissions' => CustomRole::getAvailablePermissions(),
                'permissions_grouped' => CustomRole::getPermissionsGrouped(),
            ],
        ]);
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|string|regex:/^[a-z_]+$/|unique:custom_roles,slug',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
        ]);

        $role = CustomRole::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'permissions' => $request->permissions ?? [],
            'is_system' => false,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নতুন রোল সফলভাবে তৈরি হয়েছে।',
            'data' => $role,
        ], 201);
    }

    public function updateRole(Request $request, CustomRole $customRole)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
        ]);

        $updateData = [
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($customRole->slug !== 'owner') {
            $updateData['permissions'] = $request->permissions ?? [];
        }

        $customRole->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'রোল সফলভাবে আপডেট করা হয়েছে।',
            'data' => $customRole->fresh(),
        ]);
    }

    public function destroyRole(CustomRole $customRole)
    {
        if ($customRole->is_system) {
            return response()->json([
                'success' => false,
                'message' => 'সিস্টেম রোল মুছে ফেলা যাবে না।',
            ], 422);
        }

        $usersWithRole = User::where('role', $customRole->slug)->count();
        if ($usersWithRole > 0) {
            return response()->json([
                'success' => false,
                'message' => "এই রোলে {$usersWithRole} জন স্টাফ রয়েছেন। আগে তাদের রোল পরিবর্তন করুন।",
            ], 422);
        }

        $customRole->delete();

        return response()->json([
            'success' => true,
            'message' => 'রোল মুছে ফেলা হয়েছে।',
        ]);
    }

    public function helpline()
    {
        return response()->json([
            'success' => true,
            'data' => SystemSetting::getHelpline(),
        ]);
    }

    public function updateHelpline(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'hours' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:500',
        ]);

        SystemSetting::set('helpline_phone', $request->phone);
        SystemSetting::set('helpline_whatsapp', $request->whatsapp);
        SystemSetting::set('helpline_email', $request->email);
        SystemSetting::set('helpline_hours', $request->hours);
        SystemSetting::set('helpline_note', $request->note);
        SystemSetting::set('helpline_is_active', $request->boolean('is_active', true) ? '1' : '0');

        return response()->json([
            'success' => true,
            'message' => 'হেল্পলাইন সেটিংস সফলভাবে আপডেট করা হয়েছে।',
            'data' => SystemSetting::getHelpline(),
        ]);
    }

    public function notices(Request $request)
    {
        $notices = Notice::with(['business', 'creator'])->latest()->paginate($request->get('per_page', 15));

        $autoExpirySettings = [
            'is_active' => SystemSetting::get('sub_expiry_notice_active', '1') === '1',
            'days' => (int) SystemSetting::get('sub_expiry_notice_days', '7'),
            'warning_title' => SystemSetting::get('sub_expiry_notice_title', 'প্যাকেজের মেয়াদ শেষের সতর্কবার্তা!'),
            'warning_message' => SystemSetting::get('sub_expiry_notice_message', 'আপনার দোকানের প্যাকেজের মেয়াদ {days_left} দিন পর ({expiry_date}) শেষ হয়ে যাবে। সেবা সচল রাখতে দ্রুত প্যাকেজ রিনিউ করুন।'),
            'expired_title' => SystemSetting::get('sub_expired_notice_title', 'প্যাকেজের মেয়াদ শেষ হয়ে গেছে!'),
            'expired_message' => SystemSetting::get('sub_expired_notice_message', 'আপনার দোকানের প্যাকেজের মেয়াদ শেষ হয়ে গেছে ({expiry_date})। সেবা সচল রাখতে অবিলম্বে প্যাকেজ রিনিউ করুন।'),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'notices' => $notices,
                'total_notices' => Notice::count(),
                'emergency_notices' => Notice::where('type', 'emergency')->where('is_active', true)->count(),
                'normal_notices' => Notice::where('type', 'normal')->where('is_active', true)->count(),
                'auto_expiry_settings' => $autoExpirySettings,
            ],
        ]);
    }

    public function updateAutoExpiryNoticeSettings(Request $request)
    {
        $request->validate([
            'days' => 'required|integer|min:1|max:60',
            'warning_title' => 'required|string|max:255',
            'warning_message' => 'required|string',
            'expired_title' => 'required|string|max:255',
            'expired_message' => 'required|string',
        ]);

        SystemSetting::set('sub_expiry_notice_active', $request->boolean('is_active') ? '1' : '0');
        SystemSetting::set('sub_expiry_notice_days', $request->days);
        SystemSetting::set('sub_expiry_notice_title', $request->warning_title);
        SystemSetting::set('sub_expiry_notice_message', $request->warning_message);
        SystemSetting::set('sub_expired_notice_title', $request->expired_title);
        SystemSetting::set('sub_expired_notice_message', $request->expired_message);

        return response()->json([
            'success' => true,
            'message' => 'দোকান মালিকের প্যাকেজ মেয়াদ শেষ অটো-নোটিশের বার্তা ও সেটিংস সফলভাবে আপডেট করা হয়েছে।',
        ]);
    }

    public function storeNotice(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'required|in:emergency,normal',
            'target_type' => 'required|in:all,specific',
            'business_id' => 'nullable|required_if:target_type,specific|exists:businesses,id',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
        ]);

        $notice = Notice::create([
            'title' => $request->title,
            'message' => $request->message,
            'type' => $request->type,
            'target_type' => $request->target_type,
            'business_id' => $request->target_type === 'specific' ? $request->business_id : null,
            'starts_at' => $request->starts_at ? \Carbon\Carbon::parse($request->starts_at) : now(),
            'expires_at' => $request->expires_at ? \Carbon\Carbon::parse($request->expires_at) : null,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নতুন নোটিশ সফলভাবে তৈরি ও সম্প্রচার করা হয়েছে।',
            'data' => $notice,
        ], 201);
    }

    public function updateNotice(Request $request, Notice $notice)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'required|in:emergency,normal',
            'target_type' => 'required|in:all,specific',
            'business_id' => 'nullable|required_if:target_type,specific|exists:businesses,id',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
        ]);

        $notice->update([
            'title' => $request->title,
            'message' => $request->message,
            'type' => $request->type,
            'target_type' => $request->target_type,
            'business_id' => $request->target_type === 'specific' ? $request->business_id : null,
            'starts_at' => $request->starts_at ? \Carbon\Carbon::parse($request->starts_at) : $notice->starts_at,
            'expires_at' => $request->expires_at ? \Carbon\Carbon::parse($request->expires_at) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নোটিশ সফলভাবে আপডেট করা হয়েছে।',
            'data' => $notice->fresh(),
        ]);
    }

    public function toggleNotice(Notice $notice)
    {
        $notice->update(['is_active' => !$notice->is_active]);
        $status = $notice->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়';

        return response()->json([
            'success' => true,
            'message' => "নোটিশটি {$status} করা হয়েছে।",
            'data' => $notice->fresh(),
        ]);
    }

    public function destroyNotice(Notice $notice)
    {
        $notice->delete();

        return response()->json([
            'success' => true,
            'message' => 'নোটিশ সফলভাবে মুছে ফেলা হয়েছে।',
        ]);
    }

    public function languages(Request $request)
    {
        $langDir = base_path('lang');
        $files = glob($langDir . '/*.json');
        $locales = [];
        foreach ($files as $file) {
            $locale = pathinfo($file, PATHINFO_FILENAME);
            $data = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
            $locales[$locale] = is_array($data) ? $data : [];
        }

        $allKeys = [];
        foreach ($locales as $data) {
            $allKeys = array_merge($allKeys, array_keys($data));
        }
        $allKeys = array_unique($allKeys);

        $search = trim($request->get('search', ''));
        $localeFilter = $request->get('locale', 'all');

        $translations = [];
        foreach ($allKeys as $key) {
            $row = ['key' => $key];
            $matchesSearch = $search === '';
            foreach ($locales as $locale => $data) {
                $value = $data[$key] ?? '';
                $row[$locale] = $value;
                if ($search !== '' && (stripos($key, $search) !== false || stripos($value, $search) !== false)) {
                    $matchesSearch = true;
                }
            }
            if (!$matchesSearch) {
                continue;
            }

            if ($localeFilter !== 'all' && (!isset($row[$localeFilter]) || empty(trim($row[$localeFilter])))) {
                continue;
            }

            $translations[] = $row;
        }

        $totals = [];
        foreach ($locales as $locale => $data) {
            $totals[$locale] = count(array_filter($data, fn ($v) => !empty(trim($v))));
        }

        $page = max(1, (int) $request->get('page', 1));
        $perPage = (int) $request->get('per_page', 35);
        $totalFiltered = count($translations);
        $slice = array_slice($translations, ($page - 1) * $perPage, $perPage);

        $paginator = new LengthAwarePaginator($slice, $totalFiltered, $perPage, $page);

        return response()->json([
            'success' => true,
            'data' => [
                'translations' => $paginator,
                'total_keys' => count($allKeys),
                'totals' => $totals,
            ],
        ]);
    }

    public function updateSingleLanguageKey(Request $request)
    {
        $request->validate([
            'key' => 'required|string',
            'bn' => 'nullable|string',
            'en' => 'nullable|string',
        ]);

        $key = $request->key;
        $enPath = base_path('lang/en.json');
        $bnPath = base_path('lang/bn.json');

        $en = file_exists($enPath) ? json_decode(file_get_contents($enPath), true) : [];
        $bn = file_exists($bnPath) ? json_decode(file_get_contents($bnPath), true) : [];
        if (!is_array($en)) $en = [];
        if (!is_array($bn)) $bn = [];

        if ($request->has('en')) {
            $en[$key] = $request->input('en', '');
            file_put_contents($enPath, json_encode($en, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        if ($request->has('bn')) {
            $bn[$key] = $request->input('bn', '');
            file_put_contents($bnPath, json_encode($bn, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return response()->json([
            'success' => true,
            'message' => 'অনুবাদ সফলভাবে সংরক্ষিত হয়েছে।',
        ]);
    }

    public function addLanguageKey(Request $request)
    {
        $request->validate([
            'key' => 'required|string',
            'bn' => 'required|string',
            'en' => 'nullable|string',
        ]);

        $key = trim($request->key);
        $enPath = base_path('lang/en.json');
        $bnPath = base_path('lang/bn.json');

        $en = file_exists($enPath) ? json_decode(file_get_contents($enPath), true) : [];
        $bn = file_exists($bnPath) ? json_decode(file_get_contents($bnPath), true) : [];
        if (!is_array($en)) $en = [];
        if (!is_array($bn)) $bn = [];

        $en[$key] = $request->input('en') ?: $key;
        $bn[$key] = $request->input('bn');

        file_put_contents($enPath, json_encode($en, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        file_put_contents($bnPath, json_encode($bn, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return response()->json([
            'success' => true,
            'message' => "নতুন অনুবাদের কি '{$key}' সফলভাবে যুক্ত হয়েছে।",
        ], 201);
    }
}
