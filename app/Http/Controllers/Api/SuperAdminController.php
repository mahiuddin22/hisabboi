<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

    public function dashboard(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->superAdminService->dashboard((int) $request->get('per_page', 15)),
        ]);
    }

    public function toggleBusiness(Business $business)
    {
        $business = $this->superAdminService->toggleBusiness($business);
        $status = $business->is_active ? 'সক্রিয়' : 'স্থগিত';

        return response()->json([
            'success' => true,
            'message' => "দোকান অ্যাকাউন্ট {$status} করা হয়েছে।",
            'data' => $business,
        ]);
    }

    public function businessDetail(Business $business)
    {
        return response()->json([
            'success' => true,
            'data' => $this->superAdminService->businessDetail($business),
        ]);
    }

    public function extendSubscription(Request $request, Business $business)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'days' => 'required|integer|min:1|max:365',
        ]);

        $sub = $this->superAdminService->extendSubscription($business, (int) $request->plan_id, (int) $request->days);

        return response()->json([
            'success' => true,
            'message' => "সাবস্ক্রিপশন {$request->days} দিন বাড়ানো হয়েছে।",
            'data' => $sub,
        ]);
    }

    public function plans()
    {
        return response()->json([
            'success' => true,
            'data' => $this->superAdminService->plans(),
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
            'trial_days' => 'nullable|integer|min:0|max:365',
        ]);

        $plan = $this->superAdminService->storePlan(array_merge(
            $request->only('name', 'slug', 'monthly_price', 'yearly_price', 'product_limit', 'user_limit', 'invoice_limit_monthly', 'trial_days'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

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
            'trial_days' => 'nullable|integer|min:0|max:365',
        ]);

        $plan = $this->superAdminService->updatePlan($plan, array_merge(
            $request->only('name', 'monthly_price', 'yearly_price', 'product_limit', 'user_limit', 'invoice_limit_monthly', 'trial_days'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return response()->json([
            'success' => true,
            'message' => 'প্যাকেজ রেট সফলভাবে আপডেট করা হয়েছে।',
            'data' => $plan,
        ]);
    }

    public function destroyPlan(Plan $plan)
    {
        if (!$this->superAdminService->deletePlan($plan)) {
            return response()->json([
                'success' => false,
                'message' => 'এই প্যাকেজে সক্রিয় সাবস্ক্রিপশন থাকায় মুছে ফেলা যাচ্ছে না।',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'প্যাকেজ মুছে ফেলা হয়েছে।',
        ]);
    }

    public function roles()
    {
        return response()->json([
            'success' => true,
            'data' => $this->superAdminService->roles(),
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

        $role = $this->superAdminService->storeRole(array_merge(
            $request->only('name', 'slug', 'description', 'permissions'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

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

        $customRole = $this->superAdminService->updateRole($customRole, array_merge(
            $request->only('name', 'description', 'permissions'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return response()->json([
            'success' => true,
            'message' => 'রোল সফলভাবে আপডেট করা হয়েছে।',
            'data' => $customRole,
        ]);
    }

    public function destroyRole(CustomRole $customRole)
    {
        try {
            $this->superAdminService->deleteRole($customRole);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'রোল মুছে ফেলা হয়েছে।',
        ]);
    }

    public function helpline()
    {
        return response()->json([
            'success' => true,
            'data' => $this->superAdminService->helpline(),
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

        $helpline = $this->superAdminService->updateHelpline(array_merge(
            $request->only('phone', 'whatsapp', 'email', 'hours', 'note'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return response()->json([
            'success' => true,
            'message' => 'হেল্পলাইন সেটিংস সফলভাবে আপডেট করা হয়েছে।',
            'data' => $helpline,
        ]);
    }

    public function notices(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->superAdminService->notices((int) $request->get('per_page', 15)),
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

        $this->superAdminService->updateAutoExpiryNoticeSettings(array_merge(
            $request->only('days', 'warning_title', 'warning_message', 'expired_title', 'expired_message'),
            ['is_active' => $request->boolean('is_active')]
        ));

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

        $notice = $this->superAdminService->storeNotice($request->user(), array_merge(
            $request->only('title', 'message', 'type', 'target_type', 'business_id', 'starts_at', 'expires_at'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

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

        $notice = $this->superAdminService->updateNotice($notice, array_merge(
            $request->only('title', 'message', 'type', 'target_type', 'business_id', 'starts_at', 'expires_at'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return response()->json([
            'success' => true,
            'message' => 'নোটিশ সফলভাবে আপডেট করা হয়েছে।',
            'data' => $notice,
        ]);
    }

    public function toggleNotice(Notice $notice)
    {
        $notice = $this->superAdminService->toggleNotice($notice);
        $status = $notice->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়';

        return response()->json([
            'success' => true,
            'message' => "নোটিশটি {$status} করা হয়েছে।",
            'data' => $notice,
        ]);
    }

    public function destroyNotice(Notice $notice)
    {
        $this->superAdminService->deleteNotice($notice);

        return response()->json([
            'success' => true,
            'message' => 'নোটিশ সফলভাবে মুছে ফেলা হয়েছে।',
        ]);
    }

    public function languages(Request $request)
    {
        $data = $this->superAdminService->languages(
            (string) $request->get('search', ''),
            (string) $request->get('locale', 'all'),
            (int) $request->get('page', 1),
            (int) $request->get('per_page', 35)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'translations' => $data['translations'],
                'total_keys' => $data['total_keys'],
                'totals' => $data['totals'],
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

        $this->superAdminService->updateSingleLanguageKey(
            $request->key,
            $request->input('en', ''),
            $request->input('bn', ''),
            $request->has('en'),
            $request->has('bn')
        );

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
        $this->superAdminService->addLanguageKey($key, $request->input('bn'), $request->input('en'));

        return response()->json([
            'success' => true,
            'message' => "নতুন অনুবাদের কি '{$key}' সফলভাবে যুক্ত হয়েছে।",
        ], 201);
    }
}
