<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomRole;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staffService)
    {
    }

    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $this->staffService->list(
                $request->user()->business,
                $request->only('search', 'role', 'status')
            ),
        ]);
    }

    public function roles(Request $request)
    {
        $data = $this->staffService->rolesData();
        $data['users'] = User::where('business_id', $request->user()->business_id)
            ->whereNotIn('role', ['superadmin', 'owner'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        if ($limitError = $this->staffService->getUserLimitError($request->user()->business)) {
            return response()->json([
                'success' => false,
                'message' => $limitError,
            ], 403);
        }

        $allowedRoles = $this->staffService->getAllowedRoleSlugs();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => 'required|min:6',
            'permissions' => 'nullable|array',
        ]);

        $staff = $this->staffService->create($request->user(), [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'password' => $request->password,
            'custom_permissions_enabled' => $request->boolean('custom_permissions_enabled'),
            'permissions' => $request->permissions ?? [],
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

        $allowedRoles = $this->staffService->getAllowedRoleSlugs();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => 'nullable|min:6',
        ]);

        $payload = $request->only('name', 'email', 'phone', 'role', 'password');
        if ($request->has('custom_permissions_enabled')) {
            $payload['custom_permissions_enabled'] = $request->boolean('custom_permissions_enabled');
            $payload['permissions'] = $request->permissions ?? [];
        } elseif ($request->has('permissions')) {
            $payload['permissions'] = $request->permissions;
        }

        $user = $this->staffService->update($user, $payload);

        return response()->json([
            'success' => true,
            'message' => 'কর্মচারীর তথ্য ও রোল সফলভাবে আপডেট করা হয়েছে।',
            'data' => $user,
        ]);
    }

    public function updatePermissions(Request $request, User $user)
    {
        if ($user->business_id !== $request->user()->business_id || $user->isOwner()) {
            return response()->json(['success' => false, 'message' => 'এই অ্যাকশনটির অনুমতি নেই।'], 403);
        }

        $useDefault = $request->boolean('use_role_default');
        $user = $this->staffService->updatePermissions($user, $useDefault, $request->permissions ?? []);

        $message = $useDefault
            ? "{$user->name}-এর পারমিশন রোলের ডিফল্ট অনুযায়ী সেট করা হয়েছে।"
            : "{$user->name}-এর জন্য পারমিশন সফলভাবে আপডেট করা হয়েছে।";

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $user,
        ]);
    }

    public function updateRolePermissions(Request $request, CustomRole $customRole)
    {
        if ($customRole->slug === 'owner') {
            return response()->json(['success' => false, 'message' => 'দোকান মালিকের অনুমতি পরিবর্তনযোগ্য নয়।'], 403);
        }

        $customRole = $this->staffService->updateRolePermissions($customRole, $request->permissions ?? []);

        return response()->json([
            'success' => true,
            'message' => "'{$customRole->name}' রোলের ডিফল্ট পারমিশন সফলভাবে আপডেট করা হয়েছে।",
            'data' => $customRole,
        ]);
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->business_id !== $request->user()->business_id || $user->isOwner()) {
            return response()->json(['success' => false, 'message' => 'এই অ্যাকশনটির অনুমতি নেই।'], 403);
        }

        $user = $this->staffService->toggleStatus($user);
        $statusText = $user->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়';

        return response()->json([
            'success' => true,
            'message' => "কর্মচারীর অ্যাকাউন্ট {$statusText} করা হয়েছে।",
            'data' => $user,
        ]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->business_id !== $request->user()->business_id || $user->isOwner()) {
            return response()->json(['success' => false, 'message' => 'মালিকের অ্যাকাউন্ট মোছা যাবে না।'], 403);
        }

        $this->staffService->delete($user);

        return response()->json([
            'success' => true,
            'message' => 'কর্মচারী মুছে ফেলা হয়েছে।',
        ]);
    }
}
