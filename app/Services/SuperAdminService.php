<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CustomRole;
use App\Models\Notice;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\StaffActivity;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuperAdminService
{
    public function dashboard(int $perPage = 15): array
    {
        $totalBusinesses = Business::count();
        $totalUsers = User::where('role', '!=', 'superadmin')->count();
        $totalRevenue = (float) Subscription::where('status', 'active')->sum('price');
        $activeSubscriptions = Subscription::where('status', 'active')->where('ends_at', '>=', now())->count();
        $expiringSoon = Subscription::where('status', 'active')
            ->where('ends_at', '<=', now()->addDays(7))
            ->where('ends_at', '>=', now())
            ->count();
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

        $businesses = Business::with(['currentSubscription.plan', 'users', 'owner.activities', 'owner.latestActivity'])
            ->latest()
            ->paginate($perPage);

        return compact(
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
        );
    }

    public function toggleBusiness(Business $business): Business
    {
        $business->update(['is_active' => !$business->is_active]);

        return $business->fresh();
    }

    public function businessDetail(Business $business): array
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

        return compact('business', 'plans', 'stats', 'owner', 'ownerStats');
    }

    public function extendSubscription(Business $business, int $planId, int $days): Subscription
    {
        $sub = $business->activeSubscription;

        if ($sub) {
            $sub->update([
                'ends_at' => $sub->ends_at->addDays($days),
                'status' => 'active',
            ]);

            return $sub->fresh();
        }

        return Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $planId,
            'billing_cycle' => 'manual',
            'price' => 0,
            'starts_at' => now(),
            'ends_at' => now()->addDays($days),
            'status' => 'active',
            'notes' => 'সুপার অ্যাডমিন কর্তৃক ম্যানুয়ালি যুক্ত করা হয়েছে।',
        ]);
    }

    public function plans(): Collection
    {
        return Plan::withCount('subscriptions')->get();
    }

    public function storePlan(array $data): Plan
    {
        return Plan::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['slug']),
            'monthly_price' => $data['monthly_price'],
            'yearly_price' => $data['yearly_price'],
            'product_limit' => $data['product_limit'] ?? -1,
            'user_limit' => $data['user_limit'] ?? 5,
            'invoice_limit_monthly' => $data['invoice_limit_monthly'] ?? -1,
            'trial_days' => $data['trial_days'] ?? 14,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function updatePlan(Plan $plan, array $data): Plan
    {
        $plan->update([
            'name' => $data['name'],
            'monthly_price' => $data['monthly_price'],
            'yearly_price' => $data['yearly_price'],
            'product_limit' => $data['product_limit'] ?? -1,
            'user_limit' => $data['user_limit'] ?? 1,
            'invoice_limit_monthly' => $data['invoice_limit_monthly'] ?? -1,
            'trial_days' => $data['trial_days'] ?? $plan->trial_days ?? 14,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return $plan->fresh();
    }

    public function deletePlan(Plan $plan): bool
    {
        if ($plan->subscriptions()->count() > 0) {
            return false;
        }

        $plan->delete();

        return true;
    }

    public function roles(): array
    {
        return [
            'roles' => CustomRole::withCount('users')->orderBy('is_system', 'desc')->get(),
            'available_permissions' => CustomRole::getAvailablePermissions(),
            'permissions_grouped' => CustomRole::getPermissionsGrouped(),
        ];
    }

    public function storeRole(array $data): CustomRole
    {
        return CustomRole::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'permissions' => $data['permissions'] ?? [],
            'is_system' => false,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function updateRole(CustomRole $customRole, array $data): CustomRole
    {
        $updateData = [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        if ($customRole->slug !== 'owner') {
            $updateData['permissions'] = $data['permissions'] ?? [];
        }

        $customRole->update($updateData);

        return $customRole->fresh();
    }

    public function deleteRole(CustomRole $customRole): void
    {
        if ($customRole->is_system) {
            throw new \RuntimeException('সিস্টেম রোল মুছে ফেলা যাবে না।');
        }

        $usersWithRole = User::where('role', $customRole->slug)->count();
        if ($usersWithRole > 0) {
            throw new \RuntimeException("এই রোলে {$usersWithRole} জন স্টাফ রয়েছেন। আগে তাদের রোল পরিবর্তন করুন।");
        }

        $customRole->delete();
    }

    public function helpline(): array
    {
        return SystemSetting::getHelpline();
    }

    public function updateHelpline(array $data): array
    {
        SystemSetting::set('helpline_phone', $data['phone']);
        SystemSetting::set('helpline_whatsapp', $data['whatsapp'] ?? null);
        SystemSetting::set('helpline_email', $data['email'] ?? null);
        SystemSetting::set('helpline_hours', $data['hours'] ?? null);
        SystemSetting::set('helpline_note', $data['note'] ?? null);
        SystemSetting::set('helpline_is_active', ($data['is_active'] ?? true) ? '1' : '0');

        return SystemSetting::getHelpline();
    }

    public function notices(int $perPage = 15): array
    {
        $notices = Notice::with(['business', 'creator'])->latest()->paginate($perPage);

        $autoExpirySettings = [
            'is_active' => SystemSetting::get('sub_expiry_notice_active', '1') === '1',
            'days' => (int) SystemSetting::get('sub_expiry_notice_days', '7'),
            'warning_title' => SystemSetting::get('sub_expiry_notice_title', 'প্যাকেজের মেয়াদ শেষের সতর্কবার্তা!'),
            'warning_message' => SystemSetting::get('sub_expiry_notice_message', 'আপনার দোকানের প্যাকেজের মেয়াদ {days_left} দিন পর ({expiry_date}) শেষ হয়ে যাবে। সেবা সচল রাখতে দ্রুত প্যাকেজ রিনিউ করুন।'),
            'expired_title' => SystemSetting::get('sub_expired_notice_title', 'প্যাকেজের মেয়াদ শেষ হয়ে গেছে!'),
            'expired_message' => SystemSetting::get('sub_expired_notice_message', 'আপনার দোকানের প্যাকেজের মেয়াদ শেষ হয়ে গেছে ({expiry_date})। সেবা সচল রাখতে অবিলম্বে প্যাকেজ রিনিউ করুন।'),
        ];

        return [
            'notices' => $notices,
            'total_notices' => Notice::count(),
            'emergency_notices' => Notice::where('type', 'emergency')->where('is_active', true)->count(),
            'normal_notices' => Notice::where('type', 'normal')->where('is_active', true)->count(),
            'auto_expiry_settings' => $autoExpirySettings,
        ];
    }

    public function updateAutoExpiryNoticeSettings(array $data): void
    {
        SystemSetting::set('sub_expiry_notice_active', !empty($data['is_active']) ? '1' : '0');
        SystemSetting::set('sub_expiry_notice_days', $data['days']);
        SystemSetting::set('sub_expiry_notice_title', $data['warning_title']);
        SystemSetting::set('sub_expiry_notice_message', $data['warning_message']);
        SystemSetting::set('sub_expired_notice_title', $data['expired_title']);
        SystemSetting::set('sub_expired_notice_message', $data['expired_message']);
    }

    public function storeNotice(User $user, array $data): Notice
    {
        return Notice::create([
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'],
            'target_type' => $data['target_type'],
            'business_id' => $data['target_type'] === 'specific' ? ($data['business_id'] ?? null) : null,
            'starts_at' => !empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : now(),
            'expires_at' => !empty($data['expires_at']) ? Carbon::parse($data['expires_at']) : null,
            'is_active' => $data['is_active'] ?? true,
            'created_by' => $user->id,
        ]);
    }

    public function updateNotice(Notice $notice, array $data): Notice
    {
        $notice->update([
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'],
            'target_type' => $data['target_type'],
            'business_id' => $data['target_type'] === 'specific' ? ($data['business_id'] ?? null) : null,
            'starts_at' => !empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : $notice->starts_at,
            'expires_at' => !empty($data['expires_at']) ? Carbon::parse($data['expires_at']) : null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return $notice->fresh();
    }

    public function toggleNotice(Notice $notice): Notice
    {
        $notice->update(['is_active' => !$notice->is_active]);

        return $notice->fresh();
    }

    public function deleteNotice(Notice $notice): void
    {
        $notice->delete();
    }

    public function languages(
        string $search = '',
        string $localeFilter = 'all',
        int $page = 1,
        int $perPage = 35,
        ?string $path = null,
        array $query = []
    ): array {
        $langDir = base_path('lang');
        $files = glob($langDir . '/*.json') ?: [];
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

        $search = trim($search);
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
            $totals[$locale] = count(array_filter($data, fn ($v) => !empty(trim((string) $v))));
        }

        $page = max(1, $page);
        $totalFiltered = count($translations);
        $slice = array_slice($translations, ($page - 1) * $perPage, $perPage);

        $options = $path ? ['path' => $path, 'query' => $query] : [];
        $paginator = new LengthAwarePaginator($slice, $totalFiltered, $perPage, $page, $options);

        return [
            'translations' => $paginator,
            'total_keys' => count($allKeys),
            'totals' => $totals,
            'search' => $search,
            'locale_filter' => $localeFilter,
        ];
    }

    public function updateSingleLanguageKey(string $key, ?string $en, ?string $bn, bool $hasEn, bool $hasBn): void
    {
        $enPath = base_path('lang/en.json');
        $bnPath = base_path('lang/bn.json');

        $enData = file_exists($enPath) ? json_decode(file_get_contents($enPath), true) : [];
        $bnData = file_exists($bnPath) ? json_decode(file_get_contents($bnPath), true) : [];
        if (!is_array($enData)) {
            $enData = [];
        }
        if (!is_array($bnData)) {
            $bnData = [];
        }

        if ($hasEn) {
            $enData[$key] = $en ?? '';
            file_put_contents($enPath, json_encode($enData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        if ($hasBn) {
            $bnData[$key] = $bn ?? '';
            file_put_contents($bnPath, json_encode($bnData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }

    public function addLanguageKey(string $key, string $bn, ?string $en = null): void
    {
        $key = trim($key);
        $enPath = base_path('lang/en.json');
        $bnPath = base_path('lang/bn.json');

        $enData = file_exists($enPath) ? json_decode(file_get_contents($enPath), true) : [];
        $bnData = file_exists($bnPath) ? json_decode(file_get_contents($bnPath), true) : [];
        if (!is_array($enData)) {
            $enData = [];
        }
        if (!is_array($bnData)) {
            $bnData = [];
        }

        $enData[$key] = $en ?: $key;
        $bnData[$key] = $bn;

        file_put_contents($enPath, json_encode($enData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        file_put_contents($bnPath, json_encode($bnData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function mobileAppSettings(): array
    {
        return SystemSetting::getMobileApp();
    }

    public function updateMobileAppSettings(array $data, ?UploadedFile $apkFile = null): array
    {
        SystemSetting::set('mobile_app_name', $data['app_name']);
        SystemSetting::set('mobile_app_version', $data['version']);
        SystemSetting::set('mobile_app_min_android', $data['min_android'] ?? 'Android 7.0+');
        SystemSetting::set('mobile_app_release_notes', $data['release_notes'] ?? '');
        SystemSetting::set('mobile_app_is_active', ($data['is_active'] ?? true) ? '1' : '0');

        if ($apkFile !== null) {
            if (!$apkFile->isValid()) {
                throw new \RuntimeException('ফাইল আপলোড ব্যর্থ হয়েছে: ' . $apkFile->getErrorMessage());
            }

            $oldPath = SystemSetting::get('mobile_app_apk_path');
            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }

            $originalName = $apkFile->getClientOriginalName();
            $fileSize = (int) $apkFile->getSize();
            $storedName = 'hisabboi-' . Str::slug($data['version'] ?: 'latest', '-') . '-' . time() . '.apk';

            Storage::disk('local')->makeDirectory('mobile-app');
            $apkFile->move(Storage::disk('local')->path('mobile-app'), $storedName);
            $storedPath = 'mobile-app/' . $storedName;

            SystemSetting::set('mobile_app_apk_path', $storedPath);
            SystemSetting::set('mobile_app_apk_filename', $originalName);
            SystemSetting::set('mobile_app_apk_size', (string) $fileSize);
            SystemSetting::set('mobile_app_apk_updated_at', now()->toDateTimeString());
        }

        return SystemSetting::getMobileApp();
    }

    public function deleteMobileAppApk(): void
    {
        $oldPath = SystemSetting::get('mobile_app_apk_path');
        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        SystemSetting::whereIn('key', [
            'mobile_app_apk_path',
            'mobile_app_apk_filename',
            'mobile_app_apk_size',
            'mobile_app_apk_updated_at',
        ])->delete();
    }
}
