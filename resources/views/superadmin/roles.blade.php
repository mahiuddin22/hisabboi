@extends('layouts.app')

@section('title', __('Role Management'))
@section('header_title', __('Role & Permission Management'))

@section('content')
<div class="space-y-6" x-data="roleManager()">
    <!-- শীর্ষ হেডার ও অ্যাকশন -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-800 tracking-tight">{{ __('Dynamic Staff Roles') }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Configure granular permissions (View, Create, Edit, Delete) for roles other than Store Owner.') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('Back to Dashboard') }}</span>
            </a>
            <button @click="openCreateModal()" type="button" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>{{ __('Create New Role') }}</span>
            </button>
        </div>
    </div>

    <!-- স্ট্যাটাস মেট্রিক্স -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Roles') }}</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-slate-800 mt-2">{{ $roles->count() }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Available in system') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Core Roles') }}</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-lock"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-blue-600 mt-2">{{ $roles->where('is_system', true)->count() }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Owner, Manager, Cashier') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Custom Roles') }}</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-purple-600 mt-2">{{ $roles->where('is_system', false)->count() }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('SuperAdmin created') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Assigned Staff') }}</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-amber-600 mt-2">{{ $roles->sum('users_count') }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Total across shops') }}</p>
        </div>
    </div>

    <!-- রোলস তালিকা টেবিল -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                <h3 class="font-bold text-slate-800 text-sm">{{ __('Role List & Action Permissions') }}</h3>
            </div>
            <span class="text-xs text-slate-400 font-medium">{{ __('Showing') }} {{ $roles->count() }} {{ __('roles') }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">{{ __('Role Name') }}</th>
                        <th class="py-3 px-4">{{ __('Type') }}</th>
                        <th class="py-3 px-4">{{ __('Slug') }}</th>
                        <th class="py-3 px-4">{{ __('Granted Actions / Permissions') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Users') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($roles as $role)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 text-sm">{{ $role->name }}</div>
                                @if($role->description)
                                    <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1">{{ $role->description }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($role->slug === 'owner')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px] border border-amber-200">
                                        <i class="fa-solid fa-crown text-[9px]"></i> {{ __('Store Owner') }}
                                    </span>
                                @elseif($role->is_system)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] border border-slate-200">
                                        <i class="fa-solid fa-lock text-[9px]"></i> {{ __('Core') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[10px] border border-purple-100">
                                        <i class="fa-solid fa-wand-magic-sparkles text-[9px]"></i> {{ __('Custom') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-mono text-xs bg-slate-100 px-2 py-0.5 rounded text-slate-700 border border-slate-200/60 font-semibold">
                                    {{ $role->slug }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($role->slug === 'owner')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 text-emerald-800 font-bold text-xs border border-emerald-200">
                                        <i class="fa-solid fa-check-double text-emerald-600"></i>
                                        <span>{{ __('Full Shop Access (*)') }} — {{ __('All CRUD Permissions') }}</span>
                                    </span>
                                @elseif(empty($role->permissions))
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 font-medium text-[10px]">
                                        {{ __('No Permissions Assigned') }}
                                    </span>
                                @else
                                    <div class="flex flex-wrap gap-1 max-w-lg">
                                        @php
                                            $rolePerms = $role->permissions ?? [];
                                        @endphp
                                        <span class="px-2 py-0.5 rounded-md bg-slate-800 text-white font-bold text-[10px]">
                                            {{ count($rolePerms) }} {{ __('actions allowed') }}
                                        </span>
                                        @foreach(array_slice($rolePerms, 0, 6) as $pKey)
                                            @if(isset($availablePermissions[$pKey]))
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold border {{ str_contains($pKey, 'create') ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (str_contains($pKey, 'edit') ? 'bg-amber-50 text-amber-700 border-amber-200' : (str_contains($pKey, 'delete') ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-blue-50 text-blue-700 border-blue-200')) }}">
                                                    {{ $availablePermissions[$pKey]['name'] }}
                                                </span>
                                            @endif
                                        @endforeach
                                        @if(count($rolePerms) > 6)
                                            <span class="text-[10px] text-slate-400 self-center font-bold">+{{ count($rolePerms) - 6 }} {{ __('more') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full font-bold text-[11px] {{ $role->users_count > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $role->users_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($role->is_active)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ __('Active') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px]">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button @click="openEditModal({{ json_encode($role) }})" type="button" class="p-1.5 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-indigo-50 transition-colors" title="{{ __('Edit Permissions') }}">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>

                                    @if(!$role->is_system)
                                        <form id="del-role-{{ $role->id }}" action="{{ route('superadmin.roles.destroy', $role->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    data-title="{{ $role->name }}"
                                                    data-message="{{ __('Are you sure you want to delete this role?') }}"
                                                    data-confirm-text="{{ __('Delete') }}"
                                                    data-form="del-role-{{ $role->id }}"
                                                    class="confirm-delete p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                    title="{{ __('Delete') }}">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-shield-slash text-3xl mb-2 text-slate-300"></i>
                                <p>{{ __('No roles found.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- রোল তৈরি ও পারমিশন কনফিগারেশন মডাল (Alpine.js) -->
    <div x-show="showModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-4xl overflow-hidden my-6 flex flex-col max-h-[90vh]"
             @click.away="showModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <!-- মডাল হেডার -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i :class="editMode ? 'fa-solid fa-user-gear' : 'fa-solid fa-plus'"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-base" x-text="editMode ? '{{ __('Configure Role Permissions') }}: ' + formData.name : '{{ __('Create New Role') }}'"></h3>
                        <p class="text-[11px] text-slate-500">{{ __('Define what staff with this role can View, Create, Edit, or Delete.') }}</p>
                    </div>
                </div>
                <button @click="showModal = false" type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- মডাল বডি (স্ক্রলেবল) -->
            <form :action="formUrl" method="POST" class="p-6 space-y-5 text-xs overflow-y-auto flex-1">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <!-- রোল নাম ও স্লাগ -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('Role Name') }} (বাংলা বা ইংরেজি) *</label>
                        <input type="text" name="name" x-model="formData.name" @input="generateSlug()" required placeholder="উদাঃ সেলসম্যান, ডেলিভারি ম্যান" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('Role Slug') }} (কোড) *</label>
                        <input type="text" name="slug" x-model="formData.slug" :readonly="editMode" required placeholder="উদাঃ salesman, delivery_man" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none font-mono focus:border-emerald-500" :class="editMode ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : ''">
                    </div>
                </div>

                <!-- বিবরণ -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Role Description') }}</label>
                    <input type="text" name="description" x-model="formData.description" placeholder="এই রোলের দায়িত্ব বা কাজের সংক্ষিপ্ত বিবরণ..." class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                </div>

                <!-- দোকান মালিকের জন্য বার্তা -->
                <template x-if="isOwnerRole">
                    <div class="p-4 bg-amber-50 rounded-2xl border border-amber-200 text-amber-800 text-xs">
                        <div class="flex items-center gap-2 font-bold mb-1">
                            <i class="fa-solid fa-crown text-amber-600"></i>
                            <span>{{ __('Store Owner Role') }}</span>
                        </div>
                        <p class="leading-relaxed">{{ __('Store Owner has full administrative authority over the entire shop (All modules, creating, editing, and deleting). Permissions for Owner cannot be restricted.') }}</p>
                    </div>
                </template>

                <!-- পারমিশন কনফিগারেশন চেকবক্স গ্রিড (মালিক ছাড়া অন্যান্য রোলের জন্য) -->
                <div x-show="!isOwnerRole" class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 pb-2">
                        <div>
                            <label class="font-bold text-slate-800 text-sm flex items-center gap-1.5">
                                <i class="fa-solid fa-key text-emerald-600"></i>
                                <span>{{ __('Action Permissions (View, Create, Edit, Delete)') }}</span>
                            </label>
                            <span class="text-[11px] text-slate-400">{{ __('Check the specific actions allowed for this staff role:') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="selectAllPermissions()" class="px-3 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg text-xs font-bold transition-colors">
                                <i class="fa-solid fa-check-double mr-1"></i>{{ __('Select All') }}
                            </button>
                            <button type="button" @click="clearAllPermissions()" class="px-3 py-1 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded-lg text-xs font-bold transition-colors">
                                <i class="fa-solid fa-xmark mr-1"></i>{{ __('Clear All') }}
                            </button>
                        </div>
                    </div>

                    <!-- মডিউলভিত্তিক গ্রুপিং কার্ডসমূহ -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($permissionsGrouped as $groupName => $groupPerms)
                            <div class="bg-slate-50/80 rounded-2xl border border-slate-200/80 p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between border-b border-slate-200/60 pb-2">
                                    <span class="font-bold text-slate-800 text-xs flex items-center gap-1.5">
                                        <i class="fa-solid fa-layer-group text-slate-400"></i>
                                        <span>{{ $groupName }}</span>
                                    </span>
                                    @php
                                        $groupKeysJson = json_encode(array_keys($groupPerms));
                                    @endphp
                                    <button type="button" @click="toggleGroup({{ $groupKeysJson }})" class="text-[10px] font-bold text-emerald-600 hover:underline">
                                        {{ __('Toggle All') }}
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-2">
                                    @foreach($groupPerms as $pSlug => $pInfo)
                                        <label class="flex items-center justify-between p-2 rounded-xl bg-white border border-slate-200 hover:border-emerald-300 cursor-pointer transition-colors shadow-2xs">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" 
                                                       name="permissions[]" 
                                                       value="{{ $pSlug }}" 
                                                       :checked="formData.permissions.includes('{{ $pSlug }}') || formData.permissions.includes('*')"
                                                       @change="togglePermission('{{ $pSlug }}')"
                                                       class="rounded text-emerald-600 focus:ring-emerald-500">
                                                <span class="font-semibold text-slate-800 text-xs truncate">{{ $pInfo['name'] }}</span>
                                            </div>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md shrink-0 {{ str_contains($pSlug, 'create') ? 'bg-emerald-50 text-emerald-700' : (str_contains($pSlug, 'edit') ? 'bg-amber-50 text-amber-700' : (str_contains($pSlug, 'delete') ? 'bg-rose-50 text-rose-700' : 'bg-blue-50 text-blue-700')) }}">
                                                {{ $pInfo['action'] }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- সক্রিয় স্ট্যাটাস -->
                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" x-model="formData.is_active" class="rounded text-emerald-600 focus:ring-emerald-500">
                        <span>{{ __('Keep this role active (Available for shop owners)') }}</span>
                    </label>
                </div>

                <!-- মডাল ফুটার বাটন -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                    <button type="button" @click="showModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-slate-700 font-bold hover:bg-slate-50 transition-colors">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-sm transition-all flex items-center gap-2">
                        <i class="fa-solid fa-check"></i>
                        <span x-text="editMode ? '{{ __('Update Role & Permissions') }}' : '{{ __('Save Role') }}'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function roleManager() {
    const allPermissionSlugs = {!! json_encode(array_keys($availablePermissions)) !!};

    return {
        showModal: false,
        editMode: false,
        isOwnerRole: false,
        formUrl: '{{ route('superadmin.roles.store') }}',
        formData: {
            id: null,
            name: '',
            slug: '',
            description: '',
            permissions: [],
            is_active: true
        },

        openCreateModal() {
            this.editMode = false;
            this.isOwnerRole = false;
            this.formUrl = '{{ route('superadmin.roles.store') }}';
            this.formData = {
                id: null,
                name: '',
                slug: '',
                description: '',
                permissions: ['pos.create', 'sales.view', 'products.view', 'customers.view'],
                is_active: true
            };
            this.showModal = true;
        },

        openEditModal(role) {
            this.editMode = true;
            this.isOwnerRole = (role.slug === 'owner');
            this.formUrl = '/superadmin/roles/' + role.id;
            
            let perms = [];
            if (Array.isArray(role.permissions)) {
                // লেগ্যাসি পারমিশন এক্সপ্যান্ড করো (যেমন 'products' থাকলে products.view, products.create, etc.)
                role.permissions.forEach(p => {
                    if (p === '*') {
                        perms = [...allPermissionSlugs];
                    } else if (!p.includes('.')) {
                        allPermissionSlugs.forEach(ap => {
                            if (ap.startsWith(p + '.') || ap === p) {
                                perms.push(ap);
                            }
                        });
                        perms.push(p);
                    } else {
                        perms.push(p);
                    }
                });
            }

            this.formData = {
                id: role.id,
                name: role.name,
                slug: role.slug,
                description: role.description || '',
                permissions: [...new Set(perms)],
                is_active: Boolean(role.is_active)
            };
            this.showModal = true;
        },

        generateSlug() {
            if (this.editMode) return;
            let s = this.formData.name.toLowerCase().trim()
                .replace(/[^a-z0-9_]/g, '_')
                .replace(/_+/g, '_')
                .replace(/^_+|_+$/g, '');
            if (s) {
                this.formData.slug = s;
            }
        },

        togglePermission(slug) {
            if (this.isOwnerRole) return;
            const idx = this.formData.permissions.indexOf(slug);
            if (idx > -1) {
                this.formData.permissions.splice(idx, 1);
            } else {
                this.formData.permissions.push(slug);
            }
        },

        toggleGroup(groupKeys) {
            if (this.isOwnerRole) return;
            const allSelected = groupKeys.every(k => this.formData.permissions.includes(k));
            if (allSelected) {
                // আনচেক অল
                this.formData.permissions = this.formData.permissions.filter(k => !groupKeys.includes(k));
            } else {
                // চেক অল
                groupKeys.forEach(k => {
                    if (!this.formData.permissions.includes(k)) {
                        this.formData.permissions.push(k);
                    }
                });
            }
        },

        selectAllPermissions() {
            this.formData.permissions = [...allPermissionSlugs];
        },

        clearAllPermissions() {
            this.formData.permissions = [];
        }
    };
}
</script>
@endsection
