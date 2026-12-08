<?php

namespace App\Http\Controllers;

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
        $data = $this->staffService->list(
            auth()->user()->business,
            $request->only('search', 'role', 'status')
        );

        return view('staff.index', [
            'users' => $data['users'],
            'userLimit' => $data['user_limit'],
            'availableRoles' => $data['available_roles'],
            'availablePermissions' => $data['available_permissions'],
            'permissionsGrouped' => $data['permissions_grouped'],
        ]);
    }

    public function roles(Request $request)
    {
        $rolesData = $this->staffService->rolesData();
        $staffUsers = User::where('business_id', auth()->user()->business_id)
            ->whereNotIn('role', ['superadmin', 'owner'])
            ->latest()
            ->get();

        return view('staff.roles', [
            'availableRoles' => $rolesData['available_roles'],
            'availablePermissions' => $rolesData['available_permissions'],
            'permissionsGrouped' => $rolesData['permissions_grouped'],
            'staffUsers' => $staffUsers,
        ]);
    }

    public function store(Request $request)
    {
        if ($limitError = $this->staffService->getUserLimitError(auth()->user()->business)) {
            return back()->with('error', $limitError);
        }

        $allowedRoles = $this->staffService->getAllowedRoleSlugs();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => 'required|min:6',
        ], [
            'name.required' => 'কর্মচারীর নাম দিন।',
            'email.required' => 'ইমেইল দিন।',
            'email.unique' => 'এই ইমেইল দিয়ে ইতোমধ্যে অন্য একাউন্ট রয়েছে।',
            'password.required' => 'পাসওয়ার্ড দিন।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
        ]);

        $this->staffService->create(auth()->user(), [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'password' => $request->password,
            'custom_permissions_enabled' => $request->boolean('custom_permissions_enabled'),
            'permissions' => $request->permissions ?? [],
        ]);

        return back()->with('success', 'নতুন কর্মচারী সফলভাবে যুক্ত হয়েছে।');
    }

    public function update(Request $request, User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'এই অ্যাকশনটির অনুমতি নেই।');
        }

        $allowedRoles = $this->staffService->getAllowedRoleSlugs();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => 'nullable|min:6',
        ], [
            'name.required' => 'কর্মচারীর নাম দেওয়া আবশ্যক।',
            'email.required' => 'ইমেইল দেওয়া আবশ্যক।',
            'email.unique' => 'এই ইমেইল দিয়ে ইতোমধ্যে অন্য একাউন্ট রয়েছে।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
        ]);

        $payload = $request->only('name', 'email', 'phone', 'role', 'password');
        if ($request->has('custom_permissions_enabled')) {
            $payload['custom_permissions_enabled'] = $request->boolean('custom_permissions_enabled');
            $payload['permissions'] = $request->permissions ?? [];
        } elseif ($request->has('permissions')) {
            $payload['permissions'] = $request->permissions;
        }

        $this->staffService->update($user, $payload);

        return back()->with('success', 'কর্মচারীর তথ্য ও রোল সফলভাবে আপডেট করা হয়েছে।');
    }

    public function updatePermissions(Request $request, User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'এই অ্যাকশনটির অনুমতি নেই।');
        }

        $useDefault = $request->boolean('use_role_default');
        $this->staffService->updatePermissions($user, $useDefault, $request->permissions ?? []);

        if ($useDefault) {
            return back()->with('success', "{$user->name}-এর পারমিশন রোলের ডিফল্ট অনুযায়ী সেট করা হয়েছে।");
        }

        return back()->with('success', "{$user->name}-এর জন্য পারমিশন সফলভাবে আপডেট করা হয়েছে।");
    }

    public function updateRolePermissions(Request $request, CustomRole $customRole)
    {
        if ($customRole->slug === 'owner') {
            return back()->with('error', 'দোকান মালিকের অনুমতি পরিবর্তনযোগ্য নয়।');
        }

        $this->staffService->updateRolePermissions($customRole, $request->permissions ?? []);

        return redirect()->route('staff.roles', ['role' => $customRole->slug])
            ->with('success', "'{$customRole->name}' রোলের ডিফল্ট পারমিশন সফলভাবে আপডেট করা হয়েছে।");
    }

    public function toggleStatus(User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'এই অ্যাকশনটির অনুমতি নেই।');
        }

        $user = $this->staffService->toggleStatus($user);
        $statusText = $user->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়';
        return back()->with('success', "কর্মচারীর অ্যাকাউন্ট {$statusText} করা হয়েছে।");
    }

    public function destroy(User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'মালিকের অ্যাকাউন্ট মোছা যাবে না।');
        }

        $this->staffService->delete($user);
        return back()->with('success', 'কর্মচারী মুছে ফেলা হয়েছে।');
    }
}
