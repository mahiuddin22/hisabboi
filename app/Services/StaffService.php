<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class StaffService
{
    public function list(Business $business, array $filters = []): array
    {
        $activeSub = $business->activeSubscription;
        $userLimit = $activeSub && $activeSub->plan ? $activeSub->plan->user_limit : 1;

        $query = User::where('business_id', $business->id)
            ->where('role', '!=', 'superadmin');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $query->where('is_active', true);
            } elseif ($filters['status'] === 'inactive') {
                $query->where('is_active', false);
            }
        }

        return array_merge([
            'users' => $query->latest()->get(),
            'user_limit' => $userLimit,
        ], $this->rolesData());
    }

    public function rolesData(): array
    {
        return [
            'available_roles' => CustomRole::where('is_active', true)->where('slug', '!=', 'owner')->get(),
            'available_permissions' => CustomRole::getAvailablePermissions(),
            'permissions_grouped' => CustomRole::getPermissionsGrouped(),
        ];
    }

    public function getAllowedRoleSlugs(): array
    {
        $allowedRoles = CustomRole::where('is_active', true)->where('slug', '!=', 'owner')->pluck('slug')->toArray();

        return !empty($allowedRoles) ? $allowedRoles : ['manager', 'cashier'];
    }

    public function getUserLimitError(Business $business): ?string
    {
        $activeSub = $business->activeSubscription;
        if ($activeSub && $activeSub->plan && $activeSub->plan->user_limit > 0) {
            $currentUsers = User::where('business_id', $business->id)->count();
            if ($currentUsers >= $activeSub->plan->user_limit) {
                return "আপনার প্যাকেজের স্টাফ লিমিট ({$activeSub->plan->user_limit} জন) পূর্ণ হয়ে গেছে। নতুন স্টাফ যোগ করতে সাবস্ক্রিপশন আপগ্রেড করুন।";
            }
        }

        return null;
    }

    public function create(User $owner, array $data): User
    {
        $permissions = null;
        if (!empty($data['custom_permissions_enabled'])) {
            $permissions = $data['permissions'] ?? [];
        }

        return User::create([
            'business_id' => $owner->business_id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'permissions' => $permissions,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
    }

    public function update(User $user, array $data): User
    {
        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
        ];

        if (array_key_exists('custom_permissions_enabled', $data)) {
            $payload['permissions'] = $data['custom_permissions_enabled']
                ? ($data['permissions'] ?? [])
                : null;
        } elseif (array_key_exists('permissions', $data)) {
            $payload['permissions'] = $data['permissions'];
        }

        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return $user->fresh();
    }

    public function updatePermissions(User $user, bool $useRoleDefault, array $permissions = []): User
    {
        $user->update([
            'permissions' => $useRoleDefault ? null : $permissions,
        ]);

        return $user->fresh();
    }

    public function updateRolePermissions(CustomRole $customRole, array $permissions = []): CustomRole
    {
        $customRole->update([
            'permissions' => $permissions,
        ]);

        return $customRole->fresh();
    }

    public function toggleStatus(User $user): User
    {
        $user->update(['is_active' => !$user->is_active]);

        return $user->fresh();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }
}
