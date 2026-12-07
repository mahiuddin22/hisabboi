<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\CustomRole;
use App\Models\Notice;
use App\Models\Plan;
use App\Services\SuperAdminService;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function __construct(private readonly SuperAdminService $superAdminService)
    {
    }

    public function dashboard()
    {
        $data = $this->superAdminService->dashboard(15);

        return view('superadmin.dashboard', $data);
    }

    public function toggleBusiness(Business $business)
    {
        $business = $this->superAdminService->toggleBusiness($business);
        $status = $business->is_active ? 'সক্রিয়' : 'স্থগিত';
        return back()->with('success', "দোকান অ্যাকাউন্ট {$status} করা হয়েছে।");
    }

    public function businessDetail(Business $business)
    {
        $data = $this->superAdminService->businessDetail($business);

        return view('superadmin.business-detail', $data);
    }

    public function extendSubscription(Request $request, Business $business)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'days'    => 'required|integer|min:1|max:365',
        ]);

        $this->superAdminService->extendSubscription($business, (int) $request->plan_id, (int) $request->days);

        return back()->with('success', "সাবস্ক্রিপশন {$request->days} দিন বাড়ানো হয়েছে।");
    }

    public function plans()
    {
        $plans = $this->superAdminService->plans();
        return view('superadmin.plans', compact('plans'));
    }

    public function storePlan(Request $request)
    {
        $request->validate([
            'name'                   => 'required|string|max:100',
            'slug'                   => 'required|string|regex:/^[a-z0-9_-]+$/|unique:plans,slug',
            'monthly_price'          => 'required|numeric|min:0',
            'yearly_price'           => 'required|numeric|min:0',
            'product_limit'          => 'nullable|integer',
            'user_limit'             => 'nullable|integer',
            'invoice_limit_monthly'  => 'nullable|integer',
            'trial_days'             => 'nullable|integer|min:0|max:365',
        ]);

        $this->superAdminService->storePlan(array_merge(
            $request->only('name', 'slug', 'monthly_price', 'yearly_price', 'product_limit', 'user_limit', 'invoice_limit_monthly', 'trial_days'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return back()->with('success', 'নতুন প্যাকেজ সফলভাবে তৈরি হয়েছে।');
    }

    public function updatePlan(Request $request, Plan $plan)
    {
        $request->validate([
            'name'          => 'required|string',
            'monthly_price' => 'required|numeric|min:0',
            'yearly_price'  => 'required|numeric|min:0',
            'trial_days'    => 'nullable|integer|min:0|max:365',
        ]);

        $this->superAdminService->updatePlan($plan, array_merge(
            $request->only('name', 'monthly_price', 'yearly_price', 'product_limit', 'user_limit', 'invoice_limit_monthly', 'trial_days'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return back()->with('success', 'প্যাকেজ রেট সফলভাবে আপডেট করা হয়েছে।');
    }

    public function destroyPlan(Plan $plan)
    {
        if (!$this->superAdminService->deletePlan($plan)) {
            return back()->with('error', 'এই প্যাকেজে সক্রিয় সাবস্ক্রিপশন থাকায় মুছে ফেলা যাচ্ছে না।');
        }

        return back()->with('success', 'প্যাকেজ মুছে ফেলা হয়েছে।');
    }

    public function roles()
    {
        $data = $this->superAdminService->roles();

        return view('superadmin.roles', [
            'roles' => $data['roles'],
            'availablePermissions' => $data['available_permissions'],
            'permissionsGrouped' => $data['permissions_grouped'],
        ]);
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'slug'        => 'required|string|regex:/^[a-z_]+$/|unique:custom_roles,slug',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
        ]);

        $this->superAdminService->storeRole(array_merge(
            $request->only('name', 'slug', 'description', 'permissions'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return back()->with('success', 'নতুন রোল সফলভাবে তৈরি হয়েছে।');
    }

    public function updateRole(Request $request, CustomRole $customRole)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
        ]);

        $this->superAdminService->updateRole($customRole, array_merge(
            $request->only('name', 'description', 'permissions'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return back()->with('success', 'রোল সফলভাবে আপডেট করা হয়েছে।');
    }

    public function destroyRole(CustomRole $customRole)
    {
        try {
            $this->superAdminService->deleteRole($customRole);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'রোল মুছে ফেলা হয়েছে।');
    }

    public function helpline()
    {
        $helpline = $this->superAdminService->helpline();
        return view('superadmin.helpline', compact('helpline'));
    }

    public function updateHelpline(Request $request)
    {
        $request->validate([
            'phone'    => 'required|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email'    => 'nullable|email|max:100',
            'hours'    => 'nullable|string|max:100',
            'note'     => 'nullable|string|max:500',
        ]);

        $this->superAdminService->updateHelpline(array_merge(
            $request->only('phone', 'whatsapp', 'email', 'hours', 'note'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return back()->with('success', 'হেল্পলাইন সেটিংস সফলভাবে আপডেট করা হয়েছে।');
    }

    public function notices()
    {
        $data = $this->superAdminService->notices(15);
        $businesses = Business::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']);

        return view('superadmin.notices', [
            'notices' => $data['notices'],
            'businesses' => $businesses,
            'totalNotices' => $data['total_notices'],
            'emergencyNotices' => $data['emergency_notices'],
            'normalNotices' => $data['normal_notices'],
            'autoExpirySettings' => $data['auto_expiry_settings'],
        ]);
    }

    public function updateAutoExpiryNoticeSettings(Request $request)
    {
        $request->validate([
            'days'            => 'required|integer|min:1|max:60',
            'warning_title'   => 'required|string|max:255',
            'warning_message' => 'required|string',
            'expired_title'   => 'required|string|max:255',
            'expired_message' => 'required|string',
        ], [
            'days.required'            => 'মেয়াদ শেষের কতদিন আগে থেকে নোটিশ শুরু হবে তা নির্ধারণ করুন।',
            'warning_title.required'   => 'মেয়াদ শেষের সতর্কবার্তা শিরোনাম দিন।',
            'warning_message.required' => 'মেয়াদ শেষের সতর্কবার্তা লিখুন।',
            'expired_title.required'   => 'মেয়াদ শেষ হওয়ার পর শিরোনাম দিন।',
            'expired_message.required' => 'মেয়াদ শেষ হওয়ার পর বার্তা লিখুন।',
        ]);

        $this->superAdminService->updateAutoExpiryNoticeSettings(array_merge(
            $request->only('days', 'warning_title', 'warning_message', 'expired_title', 'expired_message'),
            ['is_active' => $request->boolean('is_active')]
        ));

        return back()->with('success', 'দোকান মালিকের প্যাকেজ মেয়াদ শেষ অটো-নোটিশের বার্তা ও সেটিংস সফলভাবে আপডেট করা হয়েছে।');
    }

    public function storeNotice(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'message'     => 'required|string',
            'type'        => 'required|in:emergency,normal',
            'target_type' => 'required|in:all,specific',
            'business_id' => 'nullable|required_if:target_type,specific|exists:businesses,id',
            'starts_at'   => 'nullable|date',
            'expires_at'  => 'nullable|date|after_or_equal:starts_at',
        ], [
            'title.required'            => 'নোটিশের শিরোনাম দিন।',
            'message.required'          => 'নোটিশের বিস্তারিত বিবরণ দিন।',
            'business_id.required_if'   => 'নির্দিষ্ট দোকান নির্বাচন করুন।',
            'expires_at.after_or_equal' => 'মেয়াদ শেষের তারিখ শুরুর তারিখের পরে হতে হবে।',
        ]);

        $this->superAdminService->storeNotice(auth()->user(), array_merge(
            $request->only('title', 'message', 'type', 'target_type', 'business_id', 'starts_at', 'expires_at'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return back()->with('success', 'নতুন নোটিশ সফলভাবে তৈরি ও সম্প্রচার করা হয়েছে।');
    }

    public function updateNotice(Request $request, Notice $notice)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'message'     => 'required|string',
            'type'        => 'required|in:emergency,normal',
            'target_type' => 'required|in:all,specific',
            'business_id' => 'nullable|required_if:target_type,specific|exists:businesses,id',
            'starts_at'   => 'nullable|date',
            'expires_at'  => 'nullable|date|after_or_equal:starts_at',
        ]);

        $this->superAdminService->updateNotice($notice, array_merge(
            $request->only('title', 'message', 'type', 'target_type', 'business_id', 'starts_at', 'expires_at'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return back()->with('success', 'নোটিশ সফলভাবে আপডেট করা হয়েছে।');
    }

    public function toggleNotice(Notice $notice)
    {
        $notice = $this->superAdminService->toggleNotice($notice);
        $status = $notice->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়';
        return back()->with('success', "নোটিশটি {$status} করা হয়েছে।");
    }

    public function destroyNotice(Notice $notice)
    {
        $this->superAdminService->deleteNotice($notice);
        return back()->with('success', 'নোটিশ সফলভাবে মুছে ফেলা হয়েছে।');
    }

    public function languages(Request $request)
    {
        $data = $this->superAdminService->languages(
            (string) $request->get('search', ''),
            (string) $request->get('locale', 'all'),
            (int) $request->get('page', 1),
            35,
            route('superadmin.languages'),
            $request->query()
        );

        return view('superadmin.languages', [
            'translations' => $data['translations'],
            'totalKeys'    => $data['total_keys'],
            'totals'       => $data['totals'],
            'totalBn'      => $data['totals']['bn'] ?? 0,
            'totalEn'      => $data['totals']['en'] ?? 0,
            'search'       => $data['search'],
            'localeFilter' => $data['locale_filter'],
        ]);
    }

    public function updateSingleLanguageKey(Request $request)
    {
        $request->validate([
            'key' => 'required|string',
            'bn'  => 'nullable|string',
            'en'  => 'nullable|string',
        ]);

        $key = $request->key;
        $this->superAdminService->updateSingleLanguageKey(
            $key,
            $request->input('en', ''),
            $request->input('bn', ''),
            $request->has('en'),
            $request->has('bn')
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'অনুবাদ সফলভাবে সংরক্ষিত হয়েছে।']);
        }

        return back()->with('success', "'{$key}' এর অনুবাদ সফলভাবে আপডেট করা হয়েছে।");
    }

    public function addLanguageKey(Request $request)
    {
        $request->validate([
            'key' => 'required|string',
            'bn'  => 'required|string',
            'en'  => 'nullable|string',
        ]);

        $key = trim($request->key);
        $this->superAdminService->addLanguageKey($key, $request->input('bn'), $request->input('en'));

        return back()->with('success', "নতুন অনুবাদের কি '{$key}' সফলভাবে যুক্ত হয়েছে।");
    }

    public function appSettings()
    {
        $appSettings = $this->superAdminService->mobileAppSettings();

        return view('superadmin.app-settings', compact('appSettings'));
    }

    public function updateAppSettings(Request $request)
    {
        $request->validate([
            'app_name'      => 'required|string|max:100',
            'version'       => 'required|string|max:30',
            'min_android'   => 'nullable|string|max:50',
            'release_notes' => 'nullable|string|max:1000',
            'apk_file'      => [
                'nullable',
                'file',
                'max:153600', // 150 MB
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (strtolower($value->getClientOriginalExtension()) !== 'apk') {
                        $fail('শুধুমাত্র .apk ফরম্যাটের মোবাইল অ্যাপ ফাইল আপলোড করা যাবে।');
                    }
                },
            ],
        ], [
            'app_name.required' => 'অ্যাপের নাম দিন।',
            'version.required'  => 'অ্যাপের ভার্সন দিন।',
            'apk_file.max'      => 'এপিকে ফাইলের সাইজ সর্বোচ্চ ১৫০ মেগাবাইট হতে পারবে।',
        ]);

        try {
            $this->superAdminService->updateMobileAppSettings(
                [
                    'app_name'      => $request->input('app_name'),
                    'version'       => $request->input('version'),
                    'min_android'   => $request->input('min_android'),
                    'release_notes' => $request->input('release_notes'),
                    'is_active'     => $request->boolean('is_active'),
                ],
                $request->file('apk_file')
            );
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['apk_file' => $e->getMessage()]);
        }

        return back()->with('success', 'মোবাইল অ্যাপের তথ্য ও এপিকে ফাইল সফলভাবে আপডেট করা হয়েছে।');
    }

    public function deleteAppApk()
    {
        $this->superAdminService->deleteMobileAppApk();

        return back()->with('success', 'আপলোড করা এপিকে ফাইলটি মুছে ফেলা হয়েছে।');
    }
}
