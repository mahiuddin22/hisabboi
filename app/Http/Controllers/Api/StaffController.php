<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $business = $request->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        $userLimit = $activeSub && $activeSub->plan ? $activeSub->plan->user_limit : 1;

        $query = User::where('business_id', $business->id)
            ->where('role', '!=', 'superadmin');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $users = $query->latest()->get();
        $availableRoles = CustomRole::where('is_active', true)->where('slug', '!=', 'owner')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
                'user_limit' => $userLimit,
                'available_roles' => $availableRoles,
                'available_permissions' => CustomRole::getAvailablePermissions(),
                'permissions_grouped' => CustomRole::getPermissionsGrouped(),
            ],
        ]);
    }

    public function roles()
    {
        $availableRoles = CustomRole::where('is_active', true)->where('slug', '!=', 'owner')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'available_roles' => $availableRoles,
                'available_permissions' => CustomRole::getAvailablePermissions(),
                'permissions_grouped' => CustomRole::getPermissionsGrouped(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $business = $request->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        if ($activeSub && $activeSub->plan && $activeSub->plan->user_limit > 0) {
            $currentUsers = User::where('business_id', $business->id)->count();
            if ($currentUsers >= $activeSub->plan->user_limit) {
                return response()->json([
                    'success' => false,
                    'message' => "আপনার প্যাকেজের স্টাফ লিমিট ({$activeSub->plan->user_limit} জন) পূর্ণ হয়ে গেছে।",
                ], 403);
            }
        }

        $allowedRoles = CustomRole::where('is_active', true)->where('slug', '!=', 'owner')->pluck('slug')->toArray();
        if (empty($allowedRoles)) {
            $allowedRoles = ['manager', 'cashier'];
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => 'required|min:6',
            'permissions' => 'nullable|array',
        ]);

        $permissions = null;
        if ($request->boolean('custom_permissions_enabled')) {
            $permissions = $request->permissions ?? [];
        }

        $staff = User::create([
            'business_id' => $request->user()->business_id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'permissions' => $permissions,
            'password' => Hash::make($request->password),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নতুন কর্মচারী সফলভাবে যুক্ত হয়েছে।',
            'data' => $staff,
        ], 201);
    }

    public function update(Request $request, User $user)
    {
        if ($user->business_id !== $request->user()->business_id || $user->isOwner()) {
            return response()->json(['success' => false, 'message' => 'এই অ্যাকশনটির অনুমতি নেই।'], 403);
        }

        $allowedRoles = CustomRole::where('is_active', true)->where('slug', '!=', 'owner')->pluck('slug')->toArray();
        if (empty($allowedRoles)) {
            $allowedRoles = ['manager', 'cashier'];
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => 'nullable|min:6',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
        ];

        if ($request->has('custom_permissions_enabled')) {
            $data['permissions'] = $request->boolean('custom_permissions_enabled')
                ? ($request->permissions ?? [])
                : null;
        } elseif ($request->has('permissions')) {
            $data['permissions'] = $request->permissions;
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return response()->json([
            'success' => true,
            'message' => 'কর্মচারীর তথ্য ও রোল সফলভাবে আপডেট করা হয়েছে।',
            'data' => $user->fresh(),
        ]);
    }

    public function updatePermissions(Request $request, User $user)
    {
        if ($user->business_id !== $request->user()->business_id || $user->isOwner()) {
            return response()->json(['success' => false, 'message' => 'এই অ্যাকশনটির অনুমতি নেই।'], 403);
        }

        if ($request->boolean('use_role_default')) {
            $user->update(['permissions' => null]);
            return response()->json([
                'success' => true,
                'message' => "{$user->name}-এর পারমিশন রোলের ডিফল্ট অনুযায়ী সেট করা হয়েছে।",
                'data' => $user->fresh(),
            ]);
        }

        $user->update(['permissions' => $request->permissions ?? []]);

        return response()->json([
            'success' => true,
            'message' => "{$user->name}-এর জন্য পারমিশন সফলভাবে আপডেট করা হয়েছে।",
            'data' => $user->fresh(),
        ]);
    }

    public function updateRolePermissions(Request $request, CustomRole $customRole)
    {
        if ($customRole->slug === 'owner') {
            return response()->json(['success' => false, 'message' => 'দোকান মালিকের অনুমতি পরিবর্তনযোগ্য নয়।'], 403);
        }

        $customRole->update(['permissions' => $request->permissions ?? []]);

        return response()->json([
            'success' => true,
            'message' => "'{$customRole->name}' রোলের ডিফল্ট পারমিশন সফলভাবে আপডেট করা হয়েছে।",
            'data' => $customRole->fresh(),
        ]);
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->business_id !== $request->user()->business_id || $user->isOwner()) {
            return response()->json(['success' => false, 'message' => 'এই অ্যাকশনটির অনুমতি নেই।'], 403);
        }

        $user->update(['is_active' => !$user->is_active]);
        $statusText = $user->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়';

        return response()->json([
            'success' => true,
            'message' => "কর্মচারীর অ্যাকাউন্ট {$statusText} করা হয়েছে।",
            'data' => $user->fresh(),
        ]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->business_id !== $request->user()->business_id || $user->isOwner()) {
            return response()->json(['success' => false, 'message' => 'মালিকের অ্যাকাউন্ট মোছা যাবে না।'], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'কর্মচারী মুছে ফেলা হয়েছে।',
        ]);
    }
}
