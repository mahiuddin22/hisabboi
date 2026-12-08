@extends('layouts.app')

@section('title', __('Staff & Roles Permission'))
@section('header_title', __('Staff & Roles Permission'))

@section('content')
<div x-data="staffManager()" class="space-y-6">

    <!-- শীর্ষ হেডার ও অ্যাকশন -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h3 class="font-bold text-slate-800 text-base">{{ __('Staff & Roles') }}</h3>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ ($userLimit > 0 && $users->count() >= $userLimit) ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                    {{ __('Limit') ?? 'Limit' }}: {{ $users->count() }} / {{ $userLimit > 0 ? $userLimit : __('All') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Staff & Roles Permission') }}</p>
        </div>

        <div class="flex items-center gap-2">
            @if($userLimit > 0 && $users->count() >= $userLimit)
                <span class="text-xs text-rose-600 font-bold bg-rose-50 px-3 py-1.5 rounded-xl border border-rose-200">
                    <i class="fa-solid fa-lock mr-1"></i>{{ __('Limit Exceeded') ?? 'Limit Exceeded' }}
                </span>
                <a href="{{ route('subscription.index') }}" class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition-colors">
                    {{ __('Upgrade Package') }}
                </a>
            @else
                <button @click="addModal = true" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-user-plus"></i>{{ __('Add Staff') }}
                </button>
            @endif
        </div>
    </div>

    <!-- ফিল্টার ও সার্চ বার -->
    <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs">
        <form action="{{ route('staff.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search...') }}" 
                       class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-slate-400 text-xs"></i>
            </div>

            <select name="role" class="py-2 px-3 border border-slate-200 rounded-xl text-xs outline-none bg-white">
                <option value="">{{ __('Role') }}</option>
                @foreach($availableRoles ?? [] as $r)
                    <option value="{{ $r->slug }}" {{ request('role') === $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                @endforeach
            </select>

            <select name="status" class="py-2 px-3 border border-slate-200 rounded-xl text-xs outline-none bg-white">
                <option value="">{{ __('All Status') }}</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
            </select>

            <button type="submit" class="py-2 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-xs">
                {{ __('Filter') }}
            </button>
            @if(request()->hasAny(['search', 'role', 'status']))
                <a href="{{ route('staff.index') }}" class="py-2 px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors" title="{{ __('Reset') }}">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- স্টাফ টেবিল -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/60">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Staff Name') }}</th>
                        <th class="py-3.5 px-4">{{ __('Email (Login)') }}</th>
                        <th class="py-3.5 px-4">{{ __('Phone') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('Role') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('Status') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-bold text-slate-900 flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 font-extrabold flex items-center justify-center text-xs shrink-0">
                                    {{ mb_substr($user->name, 0, 1) }}
                                </span>
                                <div>
                                    <span class="font-bold text-slate-800">{{ $user->name }}</span>
                                    <span class="text-xs text-slate-500 font-medium">({{ $user->role_display_name }})</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">{{ $user->email }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-600">
                                @if($user->phone && $user->phone !== 'N/A')
                                    <a href="tel:{{ $user->phone }}" class="text-emerald-700 hover:underline">
                                        <i class="fa-solid fa-phone text-[10px] mr-1"></i>{{ $user->phone }}
                                    </a>
                                @else
                                    <span class="text-slate-400">N/A</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full font-bold text-[11px] {{ $user->isOwner() ? 'bg-emerald-100 text-emerald-800' : ($user->isManager() ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800') }}">
                                    {{ $user->role_display_name }}
                                </span>
                                @if(!is_null($user->permissions) && !$user->isOwner())
                                    <span class="block mt-1 text-[10px] font-bold text-purple-700">
                                        <i class="fa-solid fa-user-gear mr-0.5"></i>{{ __('Custom Permission') }} ({{ count($user->permissions) }})
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($user->is_active)
                                    <span class="inline-flex items-center gap-1 text-emerald-600 font-bold"><i class="fa-solid fa-circle-check"></i>{{ __('Active') }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-rose-600 font-bold"><i class="fa-solid fa-circle-xmark"></i>{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if(!$user->isOwner())
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- কর্মচারীর পারমিশন কাস্টমাইজ বাটন -->
                                        <button type="button" 
                                                @click="openPermissionsModal({{ json_encode([
                                                    'id' => $user->id, 
                                                    'name' => $user->name, 
                                                    'role' => $user->role, 
                                                    'role_name' => $user->role_display_name,
                                                    'is_custom' => !is_null($user->permissions),
                                                    'permissions' => $user->getEffectivePermissions()
                                                ]) }})"
                                                class="p-1.5 text-purple-600 hover:text-purple-700 hover:bg-purple-50 rounded-lg transition-colors" 
                                                title="{{ __('Customize permissions for this staff') }}">
                                            <i class="fa-solid fa-key"></i>
                                        </button>

                                        <!-- এডিট বাটন -->
                                        <button type="button" 
                                                @click="openEdit({{ json_encode(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone ?? '', 'role' => $user->role]) }})"
                                                class="p-1.5 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" 
                                                title="{{ __('Edit') }}">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>

                                        <!-- একটিভ/ইনএকটিভ টগল বাটন -->
                                        <form action="{{ route('staff.toggle', $user->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 rounded-lg text-[10px] font-bold text-slate-700 transition-colors">
                                                {{ $user->is_active ? __('Inactive') : __('Active') }}
                                            </button>
                                        </form>
                                        
                                        <!-- ডিলিট বাটন -->
                                        <form id="del-staff-{{ $user->id }}" action="{{ route('staff.destroy', $user->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                            data-title="{{ __('Do you want to delete?') }}"
                                            data-message="{{ $user->name }} ({{ $user->email }}) {{ __('This data will be permanently deleted.') }}"
                                            data-form="del-staff-{{ $user->id }}"
                                                    class="confirm-delete p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" 
                                                    title="{{ __('Delete') }}">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-[10px] italic">{{ __('Owner') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-400">{{ __('No records found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- নতুন কর্মচারী যোগ মডাল (Add Staff Modal) -->
    <div x-show="addModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100" 
             @click.away="addModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fa-solid fa-user-plus text-sm"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-base">{{ __('New Staff') }}</h3>
                </div>
                <button @click="addModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <form action="{{ route('staff.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Staff Name') }} *</label>
                    <input type="text" name="name" required placeholder="{{ __('Staff Name') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Email (Login)') }} *</label>
                    <input type="email" name="email" required placeholder="staff@store.com" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Phone') }}</label>
                    <input type="text" name="phone" placeholder="017xxxxxxxx" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Role') }} *</label>
                    <select name="role" x-model="selectedAddRole" required class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none bg-white font-medium">
                        @foreach($availableRoles ?? [] as $r)
                            <option value="{{ $r->slug }}">{{ in_array($r->slug, ['owner', 'manager', 'cashier']) ? __(ucfirst($r->slug)) : __($r->name) }}</option>
                        @endforeach
                    </select>
                    <template x-if="rolesData[selectedAddRole]">
                        <div class="mt-2 p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[11px] space-y-1">
                            <p class="text-slate-600 font-medium" x-text="rolesData[selectedAddRole].description || @json(__('Default permissions of this role will apply.'))"></p>
                            <div class="flex items-center gap-1.5 text-emerald-700 font-bold">
                                <i class="fa-solid fa-shield-halved text-[10px]"></i>
                                <span x-text="(rolesData[selectedAddRole].permissions ? rolesData[selectedAddRole].permissions.length : 0) + ' ' + @json(__('permissions assigned'))"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Password') }} *</label>
                    <input type="password" name="password" required placeholder="******" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md transition-all text-sm">
                    {{ __('Save') }}
                </button>
            </form>
        </div>
    </div>

    <!-- কর্মচারী ও রোল এডিট মডাল (Edit Staff & Role Modal) -->
    <div x-show="editModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100" 
             @click.away="editModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i class="fa-solid fa-user-pen text-sm"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-base">{{ __('Edit Staff & Role') }}</h3>
                </div>
                <button @click="editModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <form :action="'{{ url('/staff') }}/' + editUser.id" method="POST" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Staff Name') }} *</label>
                    <input type="text" name="name" x-model="editUser.name" required placeholder="{{ __('Staff Name') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Email (Login)') }} *</label>
                    <input type="email" name="email" x-model="editUser.email" required placeholder="staff@store.com" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Phone') }}</label>
                    <input type="text" name="phone" x-model="editUser.phone" placeholder="017xxxxxxxx" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Role') }} *</label>
                    <select name="role" x-model="editUser.role" required class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none bg-white font-medium">
                        @foreach($availableRoles ?? [] as $r)
                            <option value="{{ $r->slug }}">{{ in_array($r->slug, ['owner', 'manager', 'cashier']) ? __(ucfirst($r->slug)) : __($r->name) }}</option>
                        @endforeach
                    </select>
                    <template x-if="rolesData[editUser.role]">
                        <div class="mt-2 p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[11px] space-y-1">
                            <p class="text-slate-600 font-medium" x-text="rolesData[editUser.role].description || @json(__('Default permissions of this role will apply.'))"></p>
                            <div class="flex items-center gap-1.5 text-blue-700 font-bold">
                                <i class="fa-solid fa-shield-halved text-[10px]"></i>
                                <span x-text="(rolesData[editUser.role].permissions ? rolesData[editUser.role].permissions.length : 0) + ' ' + @json(__('permissions assigned'))"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('New Password (leave blank to keep current)') }}</label>
                    <input type="password" name="password" placeholder="{{ __('Enter new password if you want to change...') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="w-1/3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-all text-xs">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="w-2/3 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-md transition-all text-xs">
                        {{ __('Update') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- নির্দিষ্ট কর্মচারীর পারমিশন পরিবর্তন মডাল (Custom Permissions for Specific Staff) -->
    <div x-show="userPermModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-3xl w-full p-6 shadow-2xl border border-slate-100 flex flex-col max-h-[90vh]" 
             @click.away="userPermModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                        <i class="fa-solid fa-key text-base"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-base">
                            <span>{{ __('Change Staff Permissions') }}: </span>
                            <span class="text-purple-600 font-extrabold" x-text="userPermData.name"></span>
                        </h3>
                        <p class="text-xs text-slate-500">
                            {{ __('Primary Role') }}: <strong class="text-slate-700 font-bold" x-text="userPermData.role_name"></strong> | {{ __('Customize View, Create, Edit, Delete permissions as needed for this staff member') }}
                        </p>
                    </div>
                </div>
                <button @click="userPermModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- পারমিশন কনফিগারেশন ফর্ম -->
            <form :action="'{{ url('/staff') }}/' + userPermData.id + '/permissions'" method="POST" class="overflow-y-auto flex-1 space-y-4 pr-1 text-xs">
                @csrf
                @method('PUT')

                <!-- পারমিশন মোড সিলেকশন (ডিফল্ট রোল নাকি কাস্টম) -->
                <div class="p-4 rounded-2xl border transition-colors bg-purple-50/70 border-purple-200">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-purple-600 animate-pulse"></span>
                            <span class="font-bold text-slate-800 text-xs">{{ __('Custom Permissions') }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 font-extrabold text-[10px]">
                                {{ __('Customized Active') }}
                            </span>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-600 hover:text-slate-900 text-xs">
                            <input type="checkbox" name="use_role_default" value="1" x-model="userPermData.use_role_default" @change="if(userPermData.use_role_default) resetToRoleDefault()" class="rounded text-purple-600 focus:ring-purple-500">
                            <span>{{ __('Use role default permissions for this staff') }}</span>
                        </label>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1 pl-4">{{ __('Enable or disable any actions (View, Create, Edit, Delete) from the checkboxes below and save permissions.') }}</p>
                </div>

                <!-- পারমিশন চেকবক্স প্যানেল -->
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <span class="font-bold text-slate-800 text-xs flex items-center gap-1.5">
                            <i class="fa-solid fa-sliders text-emerald-600"></i>
                            {{ __('Permission List (View, Create, Edit, Delete)') }}:
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="resetToRoleDefault()" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[10px] font-bold transition-colors">
                                <i class="fa-solid fa-rotate-left mr-1"></i>{{ __('Reset to Role Default') }}
                            </button>
                            <button type="button" @click="selectAllUserPerms()" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-[10px] font-bold transition-colors">
                                <i class="fa-solid fa-check-double mr-1"></i>{{ __('Select All') }}
                            </button>
                            <button type="button" @click="clearAllUserPerms()" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[10px] font-bold transition-colors">
                                <i class="fa-solid fa-xmark mr-1"></i>{{ __('Clear All') }}
                            </button>
                        </div>
                    </div>

                    <!-- মডিউল কার্ডসমূহ -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach($permissionsGrouped as $groupName => $groupPerms)
                            <div class="bg-slate-50/90 rounded-2xl border border-slate-200/80 p-3.5 space-y-2">
                                <div class="flex items-center justify-between border-b border-slate-200/60 pb-1.5">
                                    <span class="font-bold text-slate-800 text-xs flex items-center gap-1.5">
                                        <i class="fa-solid fa-layer-group text-slate-400"></i>
                                        <span>{{ $groupName }}</span>
                                    </span>
                                    @php
                                        $groupKeysJson = json_encode(array_keys($groupPerms));
                                    @endphp
                                    <button type="button" @click="toggleUserGroup({{ $groupKeysJson }})" class="text-[10px] font-bold text-purple-600 hover:underline">
                                        {{ __('Toggle All') }}
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-1.5">
                                    @foreach($groupPerms as $pSlug => $pInfo)
                                        <label class="flex items-center justify-between p-2 rounded-xl bg-white border border-slate-200 hover:border-purple-300 cursor-pointer transition-colors shadow-2xs">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" 
                                                       name="permissions[]" 
                                                       value="{{ $pSlug }}" 
                                                       :checked="userPermData.permissions.includes('{{ $pSlug }}')"
                                                       @change="toggleUserPermission('{{ $pSlug }}')"
                                                       class="rounded text-purple-600 focus:ring-purple-500">
                                                <span class="font-semibold text-slate-800 text-xs truncate">{{ $pInfo['name'] }}</span>
                                            </div>
                                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-md shrink-0 {{ str_contains($pSlug, 'create') ? 'bg-emerald-50 text-emerald-700' : (str_contains($pSlug, 'edit') ? 'bg-amber-50 text-amber-700' : (str_contains($pSlug, 'delete') ? 'bg-rose-50 text-rose-700' : (str_contains($pSlug, 'payment') ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700'))) }}">
                                                {{ $pInfo['action'] }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5 shrink-0">
                    <button type="button" @click="userPermModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-slate-700 font-bold hover:bg-slate-50 transition-colors">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl font-bold shadow-md transition-all flex items-center gap-2">
                        <i class="fa-solid fa-check"></i>
                        <span>{{ __('Save Permissions') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
function staffManager() {
    const allPermissionSlugs = {!! json_encode(array_keys($availablePermissions)) !!};
    const rolesData = {!! json_encode($availableRoles->mapWithKeys(function($r) use ($availablePermissions) {
        $pList = [];
        if (is_array($r->permissions)) {
            foreach ($r->permissions as $p) {
                if ($p === '*') {
                    $pList = array_keys($availablePermissions);
                    break;
                } elseif (!str_contains($p, '.')) {
                    foreach (array_keys($availablePermissions) as $ap) {
                        if (str_starts_with($ap, $p . '.') || $ap === $p) {
                            $pList[] = $ap;
                        }
                    }
                } else {
                    $pList[] = $p;
                }
            }
        }
        return [$r->slug => [
            'id' => $r->id,
            'name' => in_array($r->slug, ['owner', 'manager', 'cashier']) ? __(ucfirst($r->slug)) : __($r->name),
            'slug' => $r->slug,
            'description' => $r->description ? __($r->description) : null,
            'permissions' => array_values(array_unique($pList)),
        ]];
    })) !!};

    return {
        addModal: false,
        editModal: false,
        userPermModal: false,

        selectedAddRole: '{{ $availableRoles->first()->slug ?? 'cashier' }}',
        editUser: { id: '', name: '', email: '', phone: '', role: 'cashier' },

        // নির্দিষ্ট কর্মচারীর পারমিশন ডেটা
        userPermData: {
            id: null,
            name: '',
            role: '',
            role_name: '',
            use_role_default: false,
            permissions: []
        },

        rolesData: rolesData,

        openEdit(user) {
            this.editUser = {
                id: user.id,
                name: user.name,
                email: user.email,
                phone: user.phone === 'N/A' ? '' : (user.phone || ''),
                role: user.role
            };
            this.editModal = true;
        },

        openPermissionsModal(user) {
            let userPerms = [];
            if (Array.isArray(user.permissions)) {
                user.permissions.forEach(p => {
                    if (p === '*') {
                        userPerms = [...allPermissionSlugs];
                    } else if (!p.includes('.')) {
                        allPermissionSlugs.forEach(ap => {
                            if (ap.startsWith(p + '.') || ap === p) userPerms.push(ap);
                        });
                    } else {
                        userPerms.push(p);
                    }
                });
            } else if (rolesData[user.role] && rolesData[user.role].permissions) {
                userPerms = [...rolesData[user.role].permissions];
            }

            this.userPermData = {
                id: user.id,
                name: user.name,
                role: user.role,
                role_name: user.role_name,
                use_role_default: false,
                permissions: [...new Set(userPerms)]
            };
            this.userPermModal = true;
        },

        resetToRoleDefault() {
            if (this.rolesData[this.userPermData.role]) {
                this.userPermData.permissions = [...this.rolesData[this.userPermData.role].permissions];
            }
        },

        toggleUserPermission(slug) {
            this.userPermData.use_role_default = false;
            const idx = this.userPermData.permissions.indexOf(slug);
            if (idx > -1) {
                this.userPermData.permissions.splice(idx, 1);
            } else {
                this.userPermData.permissions.push(slug);
            }
        },

        toggleUserGroup(groupKeys) {
            this.userPermData.use_role_default = false;
            const allSelected = groupKeys.every(k => this.userPermData.permissions.includes(k));
            if (allSelected) {
                this.userPermData.permissions = this.userPermData.permissions.filter(k => !groupKeys.includes(k));
            } else {
                groupKeys.forEach(k => {
                    if (!this.userPermData.permissions.includes(k)) this.userPermData.permissions.push(k);
                });
            }
        },

        selectAllUserPerms() {
            this.userPermData.use_role_default = false;
            this.userPermData.permissions = [...allPermissionSlugs];
        },

        clearAllUserPerms() {
            this.userPermData.use_role_default = false;
            this.userPermData.permissions = [];
        }
    };
}
</script>
@endsection
