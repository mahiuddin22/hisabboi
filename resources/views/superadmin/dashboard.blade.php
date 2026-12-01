@extends('layouts.app')

@section('title', __('Super Admin Panel'))
@section('header_title', __('Super Admin Panel') . ' - ' . __('System Overview'))

@section('content')
<div class="space-y-6">

    <!-- কুইক অ্যাকশন নেভিগেশন বার -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 rounded-3xl p-6 text-white shadow-md">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-xs mb-2">
                    <i class="fa-solid fa-crown text-[10px]"></i> {{ __('Super Admin Control Center') }}
                </span>
                <h2 class="text-xl md:text-2xl font-black text-white tracking-tight">{{ __('Welcome to System Administration') }}</h2>
                <p class="text-xs text-slate-300 mt-1">{{ __('Manage dynamic roles, shop subscriptions, billing plans, and overall system operations.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('superadmin.roles.index') }}" class="px-3.5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center gap-2">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>{{ __('Manage Dynamic Roles') }}</span>
                </a>
                <a href="{{ route('superadmin.notices.index') }}" class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-bold transition-all border border-white/15 flex items-center gap-2">
                    <i class="fa-solid fa-bullhorn"></i>
                    <span>{{ __('Notice Board') }}</span>
                </a>
                <a href="{{ route('superadmin.helpline') }}" class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-bold transition-all border border-white/15 flex items-center gap-2">
                    <i class="fa-solid fa-headset"></i>
                    <span>{{ __('Helpline') }}</span>
                </a>
                <a href="{{ route('superadmin.plans') }}" class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-bold transition-all border border-white/15 flex items-center gap-2">
                    <i class="fa-solid fa-gem"></i>
                    <span>{{ __('Packages & Billing') }}</span>
                </a>
                <a href="{{ route('superadmin.languages') }}" class="px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-bold transition-all border border-white/15 flex items-center gap-2">
                    <i class="fa-solid fa-language"></i>
                    <span>{{ __('Language Settings') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- সিস্টেম মেট্রিক্স গ্রিড (৭টি কার্ড) -->
    <div class="grid grid-cols-2 md:grid-cols-4 2xl:grid-cols-7 gap-3.5">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase">{{ __('Total Stores') }}</span>
            <h3 class="text-2xl font-black text-slate-900 mt-1">{{ $totalBusinesses }}</h3>
            <span class="text-[10px] text-emerald-600 font-bold mt-1 block">
                {{ $businesses->where('is_active', true)->count() }} {{ __('Active') }}
            </span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-emerald-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-emerald-700 uppercase flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                <span>{{ __('Online Owners') }}</span>
            </span>
            <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $onlineOwnersCount }}</h3>
            <span class="text-[10px] text-emerald-700 font-bold mt-1 block">দোকান মালিক অনলাইন</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase">{{ __('Active Subscriptions') }}</span>
            <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $activeSubscriptions }}</h3>
            <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Paid & Trial') }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase">{{ __('Expiring Soon') }}</span>
            <h3 class="text-2xl font-black {{ $expiringSoon > 0 ? 'text-amber-600' : 'text-slate-800' }} mt-1">{{ $expiringSoon }}</h3>
            <span class="text-[10px] text-amber-600 font-semibold mt-1 block">{{ __('Within 7 Days') }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase">{{ __('Total Staff Users') }}</span>
            <h3 class="text-2xl font-black text-blue-600 mt-1">{{ $totalUsers }}</h3>
            <span class="text-[10px] text-slate-400 mt-1 block">{{ __('Across all shops') }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold text-slate-500 uppercase">{{ __('Custom Roles') }}</span>
            <h3 class="text-2xl font-black text-purple-600 mt-1">{{ $totalCustomRoles }}</h3>
            <span class="text-[10px] text-purple-600 font-semibold mt-1 block">{{ __('Dynamic Created') }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs col-span-2 sm:col-span-1">
            <span class="text-[11px] font-bold text-slate-500 uppercase">{{ __('Total Revenue') }}</span>
            <h3 class="text-xl font-black text-teal-700 mt-1 truncate">৳ {{ number_format($totalRevenue) }}</h3>
            <span class="text-[10px] text-slate-400 mt-1 block">{{ __('From Subscriptions') }}</span>
        </div>
    </div>

    <!-- সাম্প্রতিক নিবন্ধিত দোকান (Recent 5) -->
    @if($recentBusinesses->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
            <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2">
                <h3 class="font-bold text-slate-800 text-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-bolt text-amber-500"></i>
                    <span>{{ __('Recently Registered Stores') }}</span>
                </h3>
                <span class="text-[11px] text-slate-400">{{ __('Last 5 registrations') }}</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach($recentBusinesses as $rb)
                    <a href="{{ route('superadmin.business.show', $rb->id) }}" class="p-3 rounded-xl border border-slate-100 hover:border-emerald-300 hover:bg-emerald-50/30 transition-all block">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-slate-900 truncate max-w-[130px]">{{ $rb->name }}</span>
                            @if($rb->is_active)
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            @else
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $rb->phone ?? '—' }}</p>
                        <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-100/60 text-[10px]">
                            <span class="font-semibold text-emerald-700">{{ $rb->currentSubscription->plan->name ?? __('Free Trial') }}</span>
                            <span class="text-slate-400">{{ $rb->created_at->diffForHumans() }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- সকল দোকানের তালিকা -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-store text-emerald-600"></i>
                <h3 class="font-bold text-slate-800 text-sm">{{ __('All Registered Stores') }}</h3>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('superadmin.plans') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 flex items-center gap-1">
                    <span>{{ __('Manage Packages') }}</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">{{ __('Store Name') }}</th>
                        <th class="py-3 px-4">{{ __('Owner & Online Status') ?? 'মালিক ও অনলাইন স্ট্যাটাস' }}</th>
                        <th class="py-3 px-4">{{ __('User & Active Days') ?? 'ইউজার ও সক্রিয় দিন' }}</th>
                        <th class="py-3 px-4">{{ __('Total & Daily Avg Online') ?? 'মোট ও দৈনিক গড় অনলাইন' }}</th>
                        <th class="py-3 px-4">{{ __('Current Package') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($businesses as $b)
                        @php
                            $owner = $b->owner ?? $b->users->where('role', 'owner')->first();
                            $ownerStats = $owner ? $owner->getActivityStats() : null;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('superadmin.business.show', $b->id) }}" class="font-bold text-slate-900 hover:text-emerald-600 transition-colors block">
                                    {{ $b->name }}
                                </a>
                                <span class="text-[11px] text-slate-400">{{ $b->address ?? '—' }}</span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-bold text-slate-800">{{ $owner->name ?? 'N/A' }}</p>
                                <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                    @if($ownerStats && $ownerStats['is_online'])
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold border border-emerald-200 shadow-2xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-ping"></span>
                                            <span>{{ __('Online') }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-medium border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            <span>{{ __('Offline') }}</span>
                                            @if($ownerStats && $ownerStats['last_seen_at'])
                                                <span class="text-[9px] text-slate-400">({{ $ownerStats['last_seen_at']->diffForHumans() }})</span>
                                            @endif
                                        </span>
                                    @endif
                                    <span class="font-mono text-slate-500 text-[11px]">{{ $b->phone ?? '—' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="text-xs font-bold text-slate-800">
                                    <span class="text-slate-400 font-normal">ইউজার: </span>{{ $ownerStats['user_days'] ?? 1 }} দিন
                                </div>
                                <div class="text-[11px] font-semibold text-indigo-700 mt-0.5">
                                    <span class="text-slate-400 font-normal">অ্যাক্টিভ: </span>{{ $ownerStats['active_days'] ?? 0 }} দিন
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="text-xs font-bold text-slate-800 flex items-center gap-1">
                                    <i class="fa-solid fa-clock text-slate-400 text-[10px]"></i>
                                    <span>{{ $ownerStats['total_duration'] ?? '০ মিনিট' }}</span>
                                </div>
                                <div class="text-[11px] font-semibold text-emerald-700 mt-0.5 flex items-center gap-1">
                                    <i class="fa-solid fa-chart-line text-[10px]"></i>
                                    <span>গড় {{ $ownerStats['daily_avg_duration'] ?? '০ মিনিট' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-100">
                                    {{ $b->currentSubscription->plan->name ?? __('Free Trial') }}
                                </span>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $b->currentSubscription ? $b->currentSubscription->ends_at->format('d M, Y') : 'N/A' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($b->is_active)
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ __('Active') }}</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px]">{{ __('Suspended') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- বিস্তারিত দেখুন বাটন -->
                                    <a href="{{ route('superadmin.business.show', $b->id) }}" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition-colors flex items-center gap-1">
                                        <i class="fa-solid fa-eye text-[9px]"></i>
                                        <span>{{ __('Details') }}</span>
                                    </a>

                                    <!-- স্থগিত / সক্রিয় টগল বাটন -->
                                    <form id="toggle-biz-{{ $b->id }}" action="{{ route('superadmin.business.toggle', $b->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="button"
                                                data-title="{{ $b->name }}"
                                                data-message="{{ $b->is_active ? __('Suspend') : __('Activate') }}?"
                                                data-confirm-text="{{ __('Confirm') }}"
                                                data-form="toggle-biz-{{ $b->id }}"
                                                class="confirm-delete px-2.5 py-1 rounded-lg text-[10px] font-bold transition-colors {{ $b->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $b->is_active ? __('Suspend') : __('Activate') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">{{ __('No records found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($businesses->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $businesses->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
