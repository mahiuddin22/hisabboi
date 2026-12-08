@extends('layouts.app')

@section('title', __('Role Permission Details'))
@section('header_title', __('Role Permission Details'))

@section('content')
<div x-data="rolePermissionsManager()" class="space-y-6">

    <!-- শীর্ষ হেডার ও অ্যাকশন -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h3 class="font-bold text-slate-800 text-base">{{ __('Role Permission Details') }}</h3>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    {{ $availableRoles->count() }} {{ __('Roles') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Configure and edit permissions for staff roles in your business.') }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('staff.index') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-users text-emerald-600"></i>
                <span>{{ __('Staff & Roles') }}</span>
            </a>
        </div>
    </div>

    <!-- দোকান মালিকের বিশেষ ইনফো -->
    <div class="p-4 rounded-2xl bg-amber-50/80 border border-amber-200 text-amber-900 shadow-2xs">
        <div class="flex items-center gap-2 font-bold mb-1">
            <i class="fa-solid fa-crown text-amber-600"></i>
            <span>{{ __('Store Owner') }} — {{ __('Full Access') }}</span>
        </div>
        <p class="text-xs leading-relaxed text-amber-800">
            {{ __('Store Owner has full administrative permissions across all modules. For other employee roles, customize specific View, Create, Edit, and Delete action permissions below.') }}
        </p>
    </div>

    <!-- এডিট মোড সুইচার: রোল পার্মিশন বিস্তারিত বনাম নির্দিষ্ট ইউজার ভিত্তিক -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center gap-2">
        <button type="button"
                @click="editMode = 'role'"
                class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all"
                :class="editMode === 'role' ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-700'">
            <i class="fa-solid fa-shield-halved"></i>
            <span>{{ __('Role Permission Details') }}</span>
        </button>
        <button type="button"
                @click="editMode = 'user'"
                class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all"
                :class="editMode === 'user' ? 'bg-purple-600 text-white shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-700'">
            <i class="fa-solid fa-user-shield"></i>
            <span>{{ __('Individual Staff Permissions') }}</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono"
                  :class="editMode === 'user' ? 'bg-purple-700 text-purple-100' : 'bg-slate-200 text-slate-700'">
                {{ ($staffUsers ?? collect())->count() }}
            </span>
        </button>
    </div>

    <!-- বিস্তারিত রোল পারমিশন টেবিল (শুধুমাত্র রোল পার্মিশন বিস্তারিত ট্যাবে) -->
    <div x-show="editMode === 'role'" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/60">
            <div>
                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-table-list text-emerald-600"></i>
                    <span>{{ __('Role Permission Matrix') }}</span>
                </h4>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ __('Complete comparative list of module and action permissions for all roles.') }}</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-bold text-slate-600 self-start sm:self-auto">
                {{ __('Total Permissions') }}: {{ count($availablePermissions) }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4 min-w-[240px]">{{ __('Module & Permission') }}</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">{{ __('Action') }}</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap bg-amber-50/60 text-amber-900 border-l border-slate-200/60">
                            <div class="flex flex-col items-center">
                                <span class="flex items-center gap-1"><i class="fa-solid fa-crown text-amber-600 text-[10px]"></i> {{ __('Store Owner') }}</span>
                                <span class="text-[10px] font-mono font-normal text-amber-700">owner</span>
                            </div>
                        </th>
                        @foreach($availableRoles as $role)
                            @php
                                $roleLabel = in_array($role->slug, ['owner', 'manager', 'cashier']) ? __(ucfirst($role->slug)) : __($role->name);
                            @endphp
                            <th class="py-3 px-3 text-center whitespace-nowrap border-l border-slate-200/60">
                                <button type="button" @click="editMode = 'role'; activeRole = '{{ $role->slug }}'" class="group inline-flex flex-col items-center hover:text-emerald-700 transition-colors" title="{{ __('Edit permissions for this role') }}">
                                    <span class="font-bold group-hover:underline">{{ $roleLabel }}</span>
                                    <span class="text-[10px] font-mono font-normal text-slate-400">{{ $role->slug }}</span>
                                </button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($permissionsGrouped as $groupName => $groupPerms)
                        <tr class="bg-slate-50/80">
                            <td colspan="{{ 3 + $availableRoles->count() }}" class="py-2 px-4 font-extrabold text-slate-700 text-[11px] uppercase tracking-wide">
                                <i class="fa-solid fa-layer-group text-emerald-600 mr-1.5"></i>{{ $groupName }}
                            </td>
                        </tr>
                        @foreach($groupPerms as $pSlug => $pInfo)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-2.5 px-4">
                                    <div class="font-semibold text-slate-800">{{ $pInfo['name'] }}</div>
                                    @if(!empty($pInfo['description']))
                                        <div class="text-[11px] text-slate-400">{{ $pInfo['description'] }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md {{ str_contains($pSlug, 'create') ? 'bg-emerald-50 text-emerald-700' : (str_contains($pSlug, 'edit') ? 'bg-amber-50 text-amber-700' : (str_contains($pSlug, 'delete') ? 'bg-rose-50 text-rose-700' : (str_contains($pSlug, 'payment') ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700'))) }}">
                                        {{ $pInfo['action'] }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center bg-amber-50/20 border-l border-slate-100">
                                    <i class="fa-solid fa-circle-check text-emerald-600 text-sm" title="{{ __('Full Permission') }}"></i>
                                </td>
                                @foreach($availableRoles as $role)
                                    <td class="py-2.5 px-3 text-center border-l border-slate-100">
                                        <button type="button"
                                                @click="editMode = 'role'; togglePerm('{{ $role->slug }}', '{{ $pSlug }}'); activeRole = '{{ $role->slug }}'"
                                                class="p-1 rounded-lg hover:bg-slate-100 transition-colors"
                                                :title="isPermSelected('{{ $role->slug }}', '{{ $pSlug }}') ? '{{ __('Permission granted (click to toggle)') }}' : '{{ __('No permission (click to grant)') }}'">
                                            <i x-show="isPermSelected('{{ $role->slug }}', '{{ $pSlug }}')" class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                                            <i x-show="!isPermSelected('{{ $role->slug }}', '{{ $pSlug }}')" class="fa-solid fa-circle-xmark text-slate-300 text-sm"></i>
                                        </button>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 border-t border-slate-200/80 font-bold text-slate-700">
                    <tr>
                        <td colspan="2" class="py-3 px-4 text-right text-xs">{{ __('Total Active Permissions:') }}</td>
                        <td class="py-3 px-3 text-center bg-amber-50/40 border-l border-slate-200/60 text-emerald-700">
                            {{ count($availablePermissions) }} / {{ count($availablePermissions) }}
                        </td>
                        @foreach($availableRoles as $role)
                            <td class="py-3 px-3 text-center border-l border-slate-200/60 text-emerald-700">
                                <span x-text="perms['{{ $role->slug }}'] ? perms['{{ $role->slug }}'].length : 0"></span> / {{ count($availablePermissions) }}
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- রোল নির্বাচন ট্যাব -->
    <div x-show="editMode === 'role'" class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap gap-2">
        @foreach($availableRoles as $role)
            @php
                $roleLabel = in_array($role->slug, ['owner', 'manager', 'cashier']) ? __(ucfirst($role->slug)) : __($role->name);
            @endphp
            <button type="button" 
                    @click="activeRole = '{{ $role->slug }}'"
                    class="flex items-center gap-2.5 px-4 py-2.5 rounded-xl text-xs font-bold transition-all"
                    :class="activeRole === '{{ $role->slug }}' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/60'">
                <i class="fa-solid fa-shield-halved text-xs" :class="activeRole === '{{ $role->slug }}' ? 'text-white' : 'text-emerald-600'"></i>
                <span>{{ $roleLabel }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono"
                      :class="activeRole === '{{ $role->slug }}' ? 'bg-emerald-700 text-emerald-100' : 'bg-slate-200 text-slate-700'">
                    <span x-text="perms['{{ $role->slug }}'] ? perms['{{ $role->slug }}'].length : 0"></span> {{ __('Active') }}
                </span>
            </button>
        @endforeach
    </div>

    <!-- প্রতিটি রোলের পারমিশন এডিটর -->
    @foreach($availableRoles as $role)
        @php
            $roleLabel = in_array($role->slug, ['owner', 'manager', 'cashier']) ? __(ucfirst($role->slug)) : __($role->name);
        @endphp
        <div x-show="editMode === 'role' && activeRole === '{{ $role->slug }}'" x-cloak class="space-y-4">
            <form action="{{ route('staff.roles.update', $role->id) }}" method="POST">
                @csrf
                @method('PUT')

                <!-- রোল হেডার বার ও টুলবার -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-extrabold text-slate-800 text-sm">{{ $roleLabel }}</h4>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold border border-slate-200">
                                {{ $role->slug }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $role->description ? __($role->description) : __('Configure permissions for this role.') }}</p>
                    </div>

                    <div class="flex items-center flex-wrap gap-2 shrink-0">
                        <button type="button" @click="selectAll('{{ $role->slug }}')" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 whitespace-nowrap">
                            <i class="fa-solid fa-check-double text-emerald-600"></i>
                            <span>{{ __('Select All') }}</span>
                        </button>
                        <button type="button" @click="clearAll('{{ $role->slug }}')" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 whitespace-nowrap">
                            <i class="fa-solid fa-xmark"></i>
                            <span>{{ __('Clear All') }}</span>
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5 whitespace-nowrap">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>{{ __('Save Role Permissions') }}</span>
                        </button>
                    </div>
                </div>

                <!-- মডিউল ও পারমিশন চেকবক্স গ্রিড -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    @foreach($permissionsGrouped as $groupName => $groupPerms)
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3 shadow-xs">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <span class="font-bold text-slate-800 text-xs flex items-center gap-2">
                                    <i class="fa-solid fa-layer-group text-slate-400"></i>
                                    <span>{{ $groupName }}</span>
                                </span>
                                @php
                                    $groupKeysJson = json_encode(array_keys($groupPerms));
                                @endphp
                                <button type="button" @click="toggleGroup('{{ $role->slug }}', {{ $groupKeysJson }})" class="text-[11px] font-bold text-emerald-600 hover:underline">
                                    {{ __('Toggle All') }}
                                </button>
                            </div>

                            <div class="grid grid-cols-1 gap-2">
                                @foreach($groupPerms as $pSlug => $pInfo)
                                    <label class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200/70 hover:border-emerald-300 hover:bg-emerald-50/20 cursor-pointer transition-all">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <input type="checkbox" 
                                                   name="permissions[]" 
                                                   value="{{ $pSlug }}" 
                                                   :checked="isPermSelected('{{ $role->slug }}', '{{ $pSlug }}')"
                                                   @change="togglePerm('{{ $role->slug }}', '{{ $pSlug }}')"
                                                   class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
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

                <!-- নিচের সেভ বার -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4 mt-4">
                    <p class="text-xs text-slate-500 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-info text-emerald-600"></i>
                        <span>{{ __('Changes will take effect immediately for all staff assigned to this role after saving.') }}</span>
                    </p>
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center justify-center gap-2 shrink-0">
                        <i class="fa-solid fa-check"></i>
                        <span>{{ __('Save Role Permissions') }}</span>
                    </button>
                </div>
            </form>
        </div>
    @endforeach

    <!-- নির্দিষ্ট ইউজার / স্টাফ পারমিশন এডিটর -->
    <div x-show="editMode === 'user'" x-cloak class="space-y-4">
        @if(($staffUsers ?? collect())->isEmpty())
            <div class="bg-white p-8 rounded-2xl border border-slate-200/80 text-center space-y-3">
                <i class="fa-solid fa-users-slash text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">{{ __('No staff members (Manager/Cashier) have been added yet.') }}</p>
                <a href="{{ route('staff.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-colors">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>{{ __('Add Staff') }}</span>
                </a>
            </div>
        @else
            <!-- ইউজার নির্বাচন লিস্ট -->
            <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-xs">
                <p class="text-[11px] font-bold text-slate-500 mb-2 px-1">{{ __('Select a staff member from the list below to update permissions:') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($staffUsers as $staff)
                        <button type="button"
                                @click="selectUser({{ $staff->id }})"
                                class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all border"
                                :class="selectedUserId == {{ $staff->id }} ? 'bg-purple-600 text-white border-purple-600 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200/80'">
                            <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] font-extrabold shrink-0"
                                  :class="selectedUserId == {{ $staff->id }} ? 'bg-purple-700 text-white' : 'bg-slate-200 text-slate-700'">
                                {{ mb_substr($staff->name, 0, 1) }}
                            </span>
                            <div class="text-left">
                                <div class="leading-tight">{{ $staff->name }}</div>
                                <div class="text-[10px] font-normal opacity-80">{{ $staff->role_display_name }} • {{ is_null($staff->permissions) ? __('Role Default') : __('Custom') }}</div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- নির্বাচিত ইউজারের পারমিশন ফর্ম -->
            <template x-if="currentUser">
                <form :action="'/staff/' + currentUser.id + '/permissions'" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h4 class="font-extrabold text-slate-800 text-sm" x-text="currentUser.name"></h4>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-100 text-purple-800" x-text="currentUser.role_display_name"></span>
                                <span class="text-[10px] font-mono text-slate-400" x-text="currentUser.email"></span>
                            </div>
                            <label class="inline-flex items-center gap-2 mt-2 cursor-pointer text-xs font-semibold text-slate-700">
                                <input type="checkbox"
                                       name="use_role_default"
                                       value="1"
                                       x-model="userUseDefault"
                                       @change="if (userUseDefault) resetUserToRoleDefault()"
                                       class="rounded text-purple-600 focus:ring-purple-500 w-4 h-4">
                                <span>{{ __('Use Role Default') }}</span>
                            </label>
                        </div>

                        <div class="flex items-center flex-wrap gap-2 shrink-0">
                            <button type="button" @click="selectAllUserPerms()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-check-double text-purple-600"></i>
                                <span>{{ __('Select All') }}</span>
                            </button>
                            <button type="button" @click="clearAllUserPerms()" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-xmark"></i>
                                <span>{{ __('Clear All') }}</span>
                            </button>
                            <button type="submit" class="px-4 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-floppy-disk"></i>
                                <span>{{ __('Save User Permissions') }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($permissionsGrouped as $groupName => $groupPerms)
                            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-3 shadow-xs">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                    <span class="font-bold text-slate-800 text-xs flex items-center gap-2">
                                        <i class="fa-solid fa-layer-group text-slate-400"></i>
                                        <span>{{ $groupName }}</span>
                                    </span>
                                    @php
                                        $groupKeysJson = json_encode(array_keys($groupPerms));
                                    @endphp
                                    <button type="button" @click="toggleUserGroup({{ $groupKeysJson }})" class="text-[11px] font-bold text-purple-600 hover:underline">
                                        {{ __('Toggle All') }}
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-2">
                                    @foreach($groupPerms as $pSlug => $pInfo)
                                        <label class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200/70 hover:border-purple-300 hover:bg-purple-50/20 cursor-pointer transition-all">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <input type="checkbox"
                                                       name="permissions[]"
                                                       value="{{ $pSlug }}"
                                                       :checked="userPerms.includes('{{ $pSlug }}')"
                                                       @change="toggleUserPerm('{{ $pSlug }}')"
                                                       class="rounded text-purple-600 focus:ring-purple-500 w-4 h-4">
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

                    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
                        <p class="text-xs text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-purple-600"></i>
                            <span>{{ __('Changes will take effect immediately for this selected staff member only after saving.') }}</span>
                        </p>
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center justify-center gap-2 shrink-0">
                            <i class="fa-solid fa-check"></i>
                            <span>{{ __('Save User Permissions') }}</span>
                        </button>
                    </div>
                </form>
            </template>
        @endif
    </div>

</div>

<script>
function rolePermissionsManager() {
    const allSlugs = {!! json_encode(array_keys($availablePermissions)) !!};
    const normalizePerms = (raw) => {
        let list = [];
        if (Array.isArray(raw)) {
            if (raw.includes('*')) {
                list = [...allSlugs];
            } else {
                raw.forEach(p => {
                    if (!p.includes('.')) {
                        allSlugs.forEach(ap => {
                            if (ap.startsWith(p + '.') || ap === p) list.push(ap);
                        });
                    } else {
                        list.push(p);
                    }
                });
            }
        }
        return [...new Set(list)];
    };

    const initialPerms = {
        @foreach($availableRoles as $r)
            '{{ $r->slug }}': normalizePerms({!! json_encode($r->permissions ?? []) !!}),
        @endforeach
    };

    const staffUsersList = [
        @foreach($staffUsers ?? [] as $u)
            {
                id: {{ $u->id }},
                name: @json($u->name),
                email: @json($u->email),
                role: @json($u->role),
                role_display_name: @json($u->role_display_name),
                use_role_default: {{ is_null($u->permissions) ? 'true' : 'false' }},
                permissions: normalizePerms({!! json_encode($u->getEffectivePermissions()) !!})
            },
        @endforeach
    ];

    const firstUser = staffUsersList.length > 0 ? staffUsersList[0] : null;

    return {
        editMode: '{{ request('user_id') ? 'user' : 'role' }}',
        activeRole: '{{ request('role', $availableRoles->first()->slug ?? '') }}',
        perms: initialPerms,

        users: staffUsersList,
        selectedUserId: {{ request('user_id') ? (int) request('user_id') : 'firstUser ? firstUser.id : null' }},
        userUseDefault: firstUser ? firstUser.use_role_default : true,
        userPerms: firstUser ? [...firstUser.permissions] : [],

        get currentUser() {
            return this.users.find(u => u.id === this.selectedUserId) || null;
        },

        selectUser(userId) {
            this.selectedUserId = userId;
            const u = this.currentUser;
            if (u) {
                this.userUseDefault = u.use_role_default;
                this.userPerms = [...u.permissions];
            }
        },

        resetUserToRoleDefault() {
            const u = this.currentUser;
            if (u && this.perms[u.role]) {
                this.userPerms = [...this.perms[u.role]];
            }
        },

        toggleUserPerm(pSlug) {
            this.userUseDefault = false;
            const idx = this.userPerms.indexOf(pSlug);
            if (idx > -1) {
                this.userPerms.splice(idx, 1);
            } else {
                this.userPerms.push(pSlug);
            }
        },

        toggleUserGroup(groupKeys) {
            this.userUseDefault = false;
            const allSelected = groupKeys.every(k => this.userPerms.includes(k));
            if (allSelected) {
                this.userPerms = this.userPerms.filter(k => !groupKeys.includes(k));
            } else {
                groupKeys.forEach(k => {
                    if (!this.userPerms.includes(k)) this.userPerms.push(k);
                });
            }
        },

        selectAllUserPerms() {
            this.userUseDefault = false;
            this.userPerms = [...allSlugs];
        },

        clearAllUserPerms() {
            this.userUseDefault = false;
            this.userPerms = [];
        },

        isPermSelected(roleSlug, pSlug) {
            return this.perms[roleSlug] && this.perms[roleSlug].includes(pSlug);
        },

        togglePerm(roleSlug, pSlug) {
            if (!this.perms[roleSlug]) this.perms[roleSlug] = [];
            const idx = this.perms[roleSlug].indexOf(pSlug);
            if (idx > -1) {
                this.perms[roleSlug].splice(idx, 1);
            } else {
                this.perms[roleSlug].push(pSlug);
            }
        },

        toggleGroup(roleSlug, groupKeys) {
            if (!this.perms[roleSlug]) this.perms[roleSlug] = [];
            const allSelected = groupKeys.every(k => this.perms[roleSlug].includes(k));
            if (allSelected) {
                this.perms[roleSlug] = this.perms[roleSlug].filter(k => !groupKeys.includes(k));
            } else {
                groupKeys.forEach(k => {
                    if (!this.perms[roleSlug].includes(k)) this.perms[roleSlug].push(k);
                });
            }
        },

        selectAll(roleSlug) {
            this.perms[roleSlug] = [...allSlugs];
        },

        clearAll(roleSlug) {
            this.perms[roleSlug] = [];
        }
    };
}
</script>
@endsection
