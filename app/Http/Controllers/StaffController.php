<?php

namespace App\Http\Controllers;

use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $business = auth()->user()->business;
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
        $availablePermissions = CustomRole::getAvailablePermissions();
        $permissionsGrouped = CustomRole::getPermissionsGrouped();

        return view('staff.index', compact('users', 'userLimit', 'availableRoles', 'availablePermissions', 'permissionsGrouped'));
    }

    public function roles(Request $request)
    {
        $availableRoles = CustomRole::where('is_active', true)->where('slug', '!=', 'owner')->get();
        $availablePermissions = CustomRole::getAvailablePermissions();
        $permissionsGrouped = CustomRole::getPermissionsGrouped();

        return view('staff.roles', compact('availableRoles', 'availablePermissions', 'permissionsGrouped'));
    }

    public function store(Request $request)
    {
        // প্ল্যানের ইউজার লিমিট চেক
        $business = auth()->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        if ($activeSub && $activeSub->plan && $activeSub->plan->user_limit > 0) {
            $currentUsers = User::where('business_id', $business->id)->count();
            if ($currentUsers >= $activeSub->plan->user_limit) {
                return back()->with('error', "আপনার প্যাকেজের স্টাফ লিমিট ({$activeSub->plan->user_limit} জন) পূর্ণ হয়ে গেছে। নতুন স্টাফ যোগ করতে সাবস্ক্রিপশন আপগ্রেড করুন।");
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
        ], [
            'name.required' => 'কর্মচারীর নাম দিন।',
            'email.required' => 'ইমেইল দিন।',
            'email.unique' => 'এই ইমেইল দিয়ে ইতোমধ্যে অন্য একাউন্ট রয়েছে।',
            'password.required' => 'পাসওয়ার্ড দিন।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
        ]);

        $permissions = null;
        if ($request->boolean('custom_permissions_enabled')) {
            $permissions = $request->permissions ?? [];
        }

        User::create([
            'business_id' => auth()->user()->business_id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'permissions' => $permissions,
            'password' => Hash::make($request->password),
            'is_active' => true,
        ]);

        return back()->with('success', 'নতুন কর্মচারী সফলভাবে যুক্ত হয়েছে।');
    }

    public function update(Request $request, User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'এই অ্যাকশনটির অনুমতি নেই।');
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
        ], [
            'name.required' => 'কর্মচারীর নাম দেওয়া আবশ্যক।',
            'email.required' => 'ইমেইল দেওয়া আবশ্যক।',
            'email.unique' => 'এই ইমেইল দিয়ে ইতোমধ্যে অন্য একাউন্ট রয়েছে।',
            'password.min' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
        ];

        if ($request->has('custom_permissions_enabled')) {
            if ($request->boolean('custom_permissions_enabled')) {
                $data['permissions'] = $request->permissions ?? [];
            } else {
                $data['permissions'] = null; // রোলের ডিফল্ট ব্যবহার করবে
            }
        } elseif ($request->has('permissions')) {
            $data['permissions'] = $request->permissions;
        }

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return back()->with('success', 'কর্মচারীর তথ্য ও রোল সফলভাবে আপডেট করা হয়েছে।');
    }

    public function updatePermissions(Request $request, User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'এই অ্যাকশনটির অনুমতি নেই।');
        }

        if ($request->boolean('use_role_default')) {
            $user->update(['permissions' => null]);
            return back()->with('success', "{$user->name}-এর পারমিশন রোলের ডিফল্ট অনুযায়ী সেট করা হয়েছে।");
        }

        $user->update([
            'permissions' => $request->permissions ?? [],
        ]);

        return back()->with('success', "{$user->name}-এর জন্য পারমিশন সফলভাবে আপডেট করা হয়েছে।");
    }

    public function updateRolePermissions(Request $request, CustomRole $customRole)
    {
        if ($customRole->slug === 'owner') {
            return back()->with('error', 'দোকান মালিকের অনুমতি পরিবর্তনযোগ্য নয়।');
        }

        $customRole->update([
            'permissions' => $request->permissions ?? [],
        ]);

        return redirect()->route('staff.roles', ['role' => $customRole->slug])
            ->with('success', "'{$customRole->name}' রোলের ডিফল্ট পারমিশন সফলভাবে আপডেট করা হয়েছে।");
    }

    public function toggleStatus(User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'এই অ্যাকশনটির অনুমতি নেই।');
        }

        $user->update(['is_active' => !$user->is_active]);

        $statusText = $user->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়';
        return back()->with('success', "কর্মচারীর অ্যাকাউন্ট {$statusText} করা হয়েছে।");
    }

    public function destroy(User $user)
    {
        if ($user->business_id !== auth()->user()->business_id || $user->isOwner()) {
            return back()->with('error', 'মালিকের অ্যাকাউন্ট মোছা যাবে না।');
        }

        $user->delete();
        return back()->with('success', 'কর্মচারী মুছে ফেলা হয়েছে।');
    }
}
