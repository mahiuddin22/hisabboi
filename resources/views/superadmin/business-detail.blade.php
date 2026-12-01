@extends('layouts.app')

@section('title', $business->name . ' - ' . __('Store Details'))
@section('header_title', __('Store Details & Management'))

@section('content')
<div class="space-y-6">
    <!-- শীর্ষ নেভিগেশন ও হেডার -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('superadmin.dashboard') }}" class="w-9 h-9 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-all shadow-xs">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-black text-slate-900 tracking-tight">{{ $business->name }}</h2>
                    @if($business->is_active)
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ __('Active') }}</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px]">{{ __('Suspended') }}</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-3">
                    <span><i class="fa-solid fa-calendar text-slate-400 mr-1"></i> {{ __('Registered') }}: {{ $business->created_at->format('d M, Y') }}</span>
                    <span><i class="fa-solid fa-phone text-slate-400 mr-1"></i> {{ $business->phone ?? '—' }}</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <!-- দোকান স্থগিত / সক্রিয় টগল বাটন -->
            <form id="toggle-biz-detail" action="{{ route('superadmin.business.toggle', $business->id) }}" method="POST">
                @csrf
                <button type="button"
                        data-title="{{ $business->name }}"
                        data-message="{{ $business->is_active ? __('Are you sure you want to suspend this store?') : __('Are you sure you want to activate this store?') }}"
                        data-confirm-text="{{ $business->is_active ? __('Suspend') : __('Activate') }}"
                        data-form="toggle-biz-detail"
                        class="confirm-delete px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 {{ $business->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                    <i class="fa-solid {{ $business->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                    <span>{{ $business->is_active ? __('Suspend Store') : __('Activate Store') }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- ব্যবসার মূল মেট্রিক্স -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Sales Volume') }}</span>
            <h3 class="text-2xl font-black text-slate-900 mt-1">৳ {{ number_format($stats['total_sales'], 2) }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Lifetime store sales') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Invoices') }}</span>
            <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($stats['total_invoices']) }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Orders generated') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Staff') }}</span>
            <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $stats['total_users'] }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Accounts in store') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Current Package') }}</span>
            <h3 class="text-xl font-black text-purple-600 mt-1 truncate">
                {{ $business->activeSubscription->plan->name ?? ($business->currentSubscription->plan->name ?? __('Free Trial')) }}
            </h3>
            <p class="text-[11px] text-slate-400 mt-1">
                @if($business->activeSubscription)
                    {{ __('Valid until') }}: {{ $business->activeSubscription->ends_at->format('d M, Y') }}
                @else
                    <span class="text-rose-500 font-bold">{{ __('Expired') }}</span>
                @endif
            </p>
        </div>
    </div>

    <!-- সাবস্ক্রিপশন ম্যানুয়ালি এক্সটেন্ড ও বিস্তারিত তথ্য গ্রিড -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- বামে: স্টোর পরিচিতি ও সাবস্ক্রিপশন এক্সটেন্ড ফর্ম -->
        <div class="space-y-6">
            <!-- স্টোর প্রোফাইল কার্ড -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
                <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center gap-2">
                    <i class="fa-solid fa-store text-emerald-600"></i>
                    <span>{{ __('Store Profile') }}</span>
                </h3>

                <div class="space-y-2 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <span class="text-slate-400">{{ __('Owner Name') }}:</span>
                        <span class="font-bold text-slate-800">{{ $business->users->where('role', 'owner')->first()->name ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <span class="text-slate-400">{{ __('Email') }}:</span>
                        <span class="font-mono text-slate-700">{{ $business->email ?? ($business->users->where('role', 'owner')->first()->email ?? '—') }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <span class="text-slate-400">{{ __('Phone') }}:</span>
                        <span class="font-mono text-slate-700">{{ $business->phone ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-50">
                        <span class="text-slate-400">{{ __('Address') }}:</span>
                        <span class="text-slate-700 text-right max-w-[180px]">{{ $business->address ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400">{{ __('Currency') }}:</span>
                        <span class="font-bold text-slate-800">{{ $business->currency ?? 'BDT' }}</span>
                    </div>
                </div>
            </div>

            <!-- দোকান মালিকের অনলাইন ও অ্যাক্টিভিটি অ্যানালিটিক্স কার্ড -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
                <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-user-clock text-teal-600"></i>
                        <span>দোকান মালিকের অ্যাক্টিভিটি</span>
                    </span>
                    @if($ownerStats && $ownerStats['is_online'])
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-ping"></span>
                            <span>অনলাইন</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-medium border border-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            <span>অফলাইন</span>
                        </span>
                    @endif
                </h3>

                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between items-center py-1 border-b border-slate-50">
                        <span class="text-slate-500">মালিকের নাম:</span>
                        <span class="font-bold text-slate-800">{{ $owner->name ?? 'N/A' }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-b border-slate-50">
                        <span class="text-slate-500">অনলাইন স্ট্যাটাস:</span>
                        <span class="font-bold {{ ($ownerStats && $ownerStats['is_online']) ? 'text-emerald-600' : 'text-slate-600' }}">
                            {{ ($ownerStats && $ownerStats['is_online']) ? 'বর্তমানে অনলাইন রয়েছে' : 'অফলাইন' }}
                            @if($ownerStats && $ownerStats['last_seen_at'] && !$ownerStats['is_online'])
                                <span class="text-[10px] text-slate-400 font-normal">({{ $ownerStats['last_seen_at']->diffForHumans() }})</span>
                            @endif
                        </span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-b border-slate-50">
                        <span class="text-slate-500">ইউজার হিসেবে যুক্ত আছেন:</span>
                        <span class="font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-100">
                            {{ $ownerStats['user_days'] ?? 1 }} দিন
                        </span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-b border-slate-50">
                        <span class="text-slate-500">সিস্টেমে মোট সক্রিয় দিন:</span>
                        <span class="font-bold text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md border border-purple-100">
                            {{ $ownerStats['active_days'] ?? 0 }} দিন সক্রিয়
                        </span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-b border-slate-50">
                        <span class="text-slate-500">সর্বমোট অনলাইন সময়:</span>
                        <span class="font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200">
                            {{ $ownerStats['total_duration'] ?? '০ মিনিট' }}
                        </span>
                    </div>

                    <div class="flex justify-between items-center py-1">
                        <span class="text-slate-500">দৈনিক গড় অ্যাক্টিভিটি:</span>
                        <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-100">
                            {{ $ownerStats['daily_avg_duration'] ?? '০ মিনিট' }}/দিন
                        </span>
                    </div>
                </div>
            </div>

            <!-- সাবস্ক্রিপশন মেয়াদ বৃদ্ধি বা অ্যাসাইন ফর্ম -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center gap-2 mb-4">
                    <i class="fa-solid fa-clock-rotate-left text-purple-600"></i>
                    <span>{{ __('Extend Subscription') }}</span>
                </h3>

                <form action="{{ route('superadmin.business.extend', $business->id) }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Select Package') }}</label>
                        <select name="plan_id" required class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none bg-white font-semibold">
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" {{ ($business->activeSubscription && $business->activeSubscription->plan_id == $plan->id) ? 'selected' : '' }}>
                                    {{ $plan->name }} (৳{{ number_format($plan->monthly_price) }}/মাস)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Add Duration (Days)') }}</label>
                        <div class="grid grid-cols-4 gap-1.5 mb-2">
                            <button type="button" onclick="document.getElementById('extend_days').value = 7" class="py-1 px-2 text-[11px] font-bold bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 transition-colors">7 {{ __('Days') }}</button>
                            <button type="button" onclick="document.getElementById('extend_days').value = 30" class="py-1 px-2 text-[11px] font-bold bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 transition-colors">30 {{ __('Days') }}</button>
                            <button type="button" onclick="document.getElementById('extend_days').value = 90" class="py-1 px-2 text-[11px] font-bold bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 transition-colors">90 {{ __('Days') }}</button>
                            <button type="button" onclick="document.getElementById('extend_days').value = 365" class="py-1 px-2 text-[11px] font-bold bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 transition-colors">1 {{ __('Year') }}</button>
                        </div>
                        <input type="number" id="extend_days" name="days" value="30" min="1" max="365" required class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none font-bold text-emerald-700">
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs transition-all flex items-center justify-center gap-2 mt-2">
                        <i class="fa-solid fa-plus-circle"></i>
                        <span>{{ __('Apply Extension') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- ডানে: সাবস্ক্রিপশন ইতিহাস ও কর্মচারীদের তালিকা -->
        <div class="lg:col-span-2 space-y-6">
            <!-- কর্মচারীদের তালিকা -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-users text-indigo-600"></i>
                        <span>{{ __('Store Staff & Roles') }}</span>
                    </h3>
                    <span class="text-xs text-slate-400">{{ $business->users->count() }} {{ __('users') }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/80">
                            <tr>
                                <th class="py-3 px-4">{{ __('Name') }}</th>
                                <th class="py-3 px-4">{{ __('Role') }}</th>
                                <th class="py-3 px-4">{{ __('Phone / Email') }}</th>
                                <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($business->users as $u)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-3 px-4 font-bold text-slate-900">{{ $u->name }}</td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $u->isOwner() ? 'bg-amber-50 text-amber-700' : ($u->isManager() ? 'bg-indigo-50 text-indigo-700' : 'bg-teal-50 text-teal-700') }}">
                                            {{ $u->role_display_name }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-mono text-slate-600">{{ $u->phone ?? '—' }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $u->email }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($u->is_active ?? true)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ __('Active') }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px]">{{ __('Inactive') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-6 text-slate-400">{{ __('No staff accounts found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- সাবস্ক্রিপশন ইতিহাস -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-emerald-600"></i>
                        <span>{{ __('Subscription History') }}</span>
                    </h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/80">
                            <tr>
                                <th class="py-3 px-4">{{ __('Package') }}</th>
                                <th class="py-3 px-4">{{ __('Cycle') }}</th>
                                <th class="py-3 px-4">{{ __('Amount') }}</th>
                                <th class="py-3 px-4">{{ __('Start Date') }}</th>
                                <th class="py-3 px-4">{{ __('End Date') }}</th>
                                <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($business->subscriptions as $sub)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-3 px-4 font-bold text-slate-800">{{ $sub->plan->name ?? __('Unknown') }}</td>
                                    <td class="py-3 px-4 capitalize text-slate-600">{{ $sub->billing_cycle }}</td>
                                    <td class="py-3 px-4 font-bold text-emerald-700">৳ {{ number_format($sub->price, 2) }}</td>
                                    <td class="py-3 px-4 text-slate-600">{{ $sub->starts_at ? $sub->starts_at->format('d M, Y') : '—' }}</td>
                                    <td class="py-3 px-4 text-slate-600">{{ $sub->ends_at ? $sub->ends_at->format('d M, Y') : '—' }}</td>
                                    <td class="py-3 px-4 text-center">
                                        @if($sub->status === 'active' && $sub->ends_at >= now())
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ __('Active') }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">{{ __('Expired') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-6 text-slate-400">{{ __('No subscription history found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
