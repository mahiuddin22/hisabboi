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
            <span>{{ __('Store Owner') }} — {{ __('Full Access') ?? 'পূর্ণ নিয়ন্ত্রণ' }}</span>
        </div>
        <p class="text-xs leading-relaxed text-amber-800">
            {{ __('Store Owner has full administrative permissions across all modules. For other employee roles, customize specific View, Create, Edit, and Delete action permissions below.') ?? 'দোকান মালিকের সকল মডিউলে পূর্ণ প্রবেশাধিকার থাকে। মালিক ছাড়া অন্যান্য কর্মচারীদের প্রতিটি রোলের জন্য আলাদা করে দেখার, তৈরি করার, এডিট করার এবং ডিলিট করার অনুমতি প্রযোজ্য হয়।' }}
        </p>
    </div>

    <!-- রোল নির্বাচন ট্যাব -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap gap-2">
        @foreach($availableRoles as $role)
            <button type="button" 
                    @click="activeRole = '{{ $role->slug }}'"
                    class="flex items-center gap-2.5 px-4 py-2.5 rounded-xl text-xs font-bold transition-all"
                    :class="activeRole === '{{ $role->slug }}' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/60'">
                <i class="fa-solid fa-shield-halved text-xs" :class="activeRole === '{{ $role->slug }}' ? 'text-white' : 'text-emerald-600'"></i>
                <span>{{ $role->name }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono"
                      :class="activeRole === '{{ $role->slug }}' ? 'bg-emerald-700 text-emerald-100' : 'bg-slate-200 text-slate-700'">
                    <span x-text="perms['{{ $role->slug }}'] ? perms['{{ $role->slug }}'].length : 0"></span> {{ __('Active') }}
                </span>
            </button>
        @endforeach
    </div>

    <!-- প্রতিটি রোলের পারমিশন এডিটর -->
    @foreach($availableRoles as $role)
        <div x-show="activeRole === '{{ $role->slug }}'" x-cloak class="space-y-4">
            <form action="{{ route('staff.roles.update', $role->id) }}" method="POST">
                @csrf
                @method('PUT')

                <!-- রোল হেডার বার ও টুলবার -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-extrabold text-slate-800 text-sm">{{ $role->name }}</h4>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold border border-slate-200">
                                {{ $role->slug }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $role->description ?? 'এই রোলের জন্য অনুমতিসমূহ নির্ধারণ করুন।' }}</p>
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
                        <span>পারমিশন সেভ করার পর এই রোলে নিয়োজিত সকল কর্মচারীদের ক্ষেত্রে তা অবিলম্বে কার্যকর হবে।</span>
                    </p>
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center justify-center gap-2 shrink-0">
                        <i class="fa-solid fa-check"></i>
                        <span>{{ __('Save Role Permissions') }}</span>
                    </button>
                </div>
            </form>
        </div>
    @endforeach

</div>

<script>
function rolePermissionsManager() {
    const allSlugs = {!! json_encode(array_keys($availablePermissions)) !!};
    const initialPerms = {
        @foreach($availableRoles as $r)
            '{{ $r->slug }}': {!! json_encode($r->permissions ?? []) !!},
        @endforeach
    };

    // Flatten any '*' or module-level slugs to full slug list
    Object.keys(initialPerms).forEach(slug => {
        let list = [];
        let raw = initialPerms[slug] || [];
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
        initialPerms[slug] = [...new Set(list)];
    });

    return {
        activeRole: '{{ request('role', $availableRoles->first()->slug ?? '') }}',
        perms: initialPerms,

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
