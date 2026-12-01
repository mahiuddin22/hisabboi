@extends('layouts.app')

@section('title', __('Staff Activity'))
@section('header_title', __('Staff Activity'))

@section('content')
<div class="space-y-6">

    <!-- হেডার ও রিলোড বাটন -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h3 class="font-bold text-slate-800 text-lg">{{ __('Staff Activity') }}</h3>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="relative inline-flex shrink-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping absolute inline-flex opacity-75"></span>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 inline-flex relative"></span>
                    </span>
                    {{ __('Live Tracking') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Real-time staff online status, login, logout and session history') }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('staff.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors flex items-center gap-2">
                <i class="fa-solid fa-users-gear"></i>{{ __('Staff & Roles') }}
            </a>
            <a href="{{ route('staff.activity') }}" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-colors flex items-center gap-2 shadow-xs">
                <i class="fa-solid fa-rotate-right"></i>{{ __('Refresh') }}
            </a>
        </div>
    </div>

    <!-- স্ট্যাটিস্টিক্স কার্ডসমূহ -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- মোট স্টাফ -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 text-xl">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="truncate">
                <p class="text-xs text-slate-500 font-medium truncate">{{ __('Total Staff') }}</p>
                <h4 class="text-xl sm:text-2xl font-black text-slate-800 mt-0.5">{{ $totalStaff }}</h4>
            </div>
        </div>

        <!-- বর্তমানে অনলাইন -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 text-xl relative">
                <i class="fa-solid fa-signal"></i>
                <span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white animate-pulse"></span>
            </div>
            <div class="truncate">
                <p class="text-xs text-slate-500 font-medium truncate">{{ __('Currently Online') }}</p>
                <h4 class="text-xl sm:text-2xl font-black text-emerald-600 mt-0.5">{{ $onlineCount }}</h4>
            </div>
        </div>

        <!-- বর্তমানে অফলাইন -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center shrink-0 text-xl">
                <i class="fa-solid fa-power-off"></i>
            </div>
            <div class="truncate">
                <p class="text-xs text-slate-500 font-medium truncate">{{ __('Currently Offline') }}</p>
                <h4 class="text-xl sm:text-2xl font-black text-slate-700 mt-0.5">{{ $offlineCount }}</h4>
            </div>
        </div>

        <!-- আজকের মোট সেশন -->
        <div class="bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 text-xl">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div class="truncate">
                <p class="text-xs text-slate-500 font-medium truncate">{{ __('Today Logins') }}</p>
                <h4 class="text-xl sm:text-2xl font-black text-amber-600 mt-0.5">{{ $todayLogins }}</h4>
            </div>
        </div>
    </div>

    <!-- স্টাফদের বর্তমান লাইভ স্ট্যাটাস কার্ড গ্রিড -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-user-check text-emerald-600"></i>
                {{ __('Staff Live Status') }}
            </h4>
            <span class="text-xs text-slate-400">{{ __('Last 15 minutes active considered online') }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($staffMembers as $member)
                @php
                    $latest = $member->latestActivity;
                    $isOnline = $member->is_online;
                @endphp
                <div class="bg-white p-5 rounded-3xl border {{ $isOnline ? 'border-emerald-300 ring-2 ring-emerald-100' : 'border-slate-200/80' }} shadow-xs transition-all hover:shadow-md">
                    <!-- টপ রো: নাম, রোল ও অনলাইন ডট -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl {{ $isOnline ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-600' }} font-bold text-base flex items-center justify-center shrink-0 shadow-xs">
                                {{ mb_substr($member->name, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <h5 class="font-bold text-slate-900 text-sm truncate" title="{{ $member->name }}">{{ $member->name }}</h5>
                                <p class="text-xs text-slate-400 truncate">{{ $member->email }}</p>
                            </div>
                        </div>

                        <!-- স্ট্যাটাস ব্যাজ -->
                        @if($isOnline)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 shrink-0">
                                <span class="relative inline-flex shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping absolute inline-flex opacity-75"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-flex relative"></span>
                                </span>
                                {{ __('Online') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                {{ __('Offline') }}
                            </span>
                        @endif
                    </div>

                    <!-- রোল ও ইনফো -->
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">{{ __('Role') }}:</span>
                        <span class="font-semibold px-2 py-0.5 rounded-md text-[11px] {{ $member->isOwner() ? 'bg-amber-50 text-amber-700' : ($member->isManager() ? 'bg-indigo-50 text-indigo-700' : 'bg-teal-50 text-teal-700') }}">
                            {{ $member->role_display_name }}
                        </span>
                    </div>

                    <!-- লগইন ও লগআউট টাইম -->
                    <div class="mt-2 space-y-1.5 text-xs text-slate-600">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 flex items-center gap-1">
                                <i class="fa-solid fa-arrow-right-to-bracket text-[10px] text-emerald-600"></i>
                                {{ __('Login Time') }}:
                            </span>
                            <span class="font-medium text-slate-800">
                                {{ $latest && $latest->logged_in_at ? $latest->logged_in_at->format('h:i A, d M') : __('Never') }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 flex items-center gap-1">
                                <i class="fa-solid fa-arrow-right-from-bracket text-[10px] text-rose-500"></i>
                                {{ __('Logout Time') }}:
                            </span>
                            <span class="font-medium text-slate-800">
                                @if($isOnline)
                                    <span class="text-emerald-600 font-bold">{{ __('Active Now') }}</span>
                                @elseif($latest && $latest->logged_out_at)
                                    {{ $latest->logged_out_at->format('h:i A, d M') }}
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 flex items-center gap-1">
                                <i class="fa-solid fa-stopwatch text-[10px] text-cyan-600"></i>
                                {{ __('Session Duration') }}:
                            </span>
                            <span class="font-medium text-slate-800">
                                {{ $latest ? ($latest->duration ?? '—') : '—' }}
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- এক্টিভিটি ইতিহাস টেবিল ও ফিল্টার -->
    <div class="space-y-4 pt-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-list-check text-indigo-600"></i>
                {{ __('Activity Log History') }}
            </h4>
        </div>

        <!-- ফিল্টার বার -->
        <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs">
            <form action="{{ route('staff.activity') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <!-- স্টাফ ফিল্টার -->
                <div class="flex-1 min-w-[180px]">
                    <select name="user_id" class="w-full py-2 px-3 border border-slate-200 rounded-xl text-xs outline-none bg-white">
                        <option value="">{{ __('All Staff') }}</option>
                        @foreach($staffMembers as $member)
                            <option value="{{ $member->id }}" {{ request('user_id') == $member->id ? 'selected' : '' }}>
                                {{ $member->name }} ({{ $member->role_display_name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- তারিখ ফিল্টার -->
                <div class="min-w-[150px]">
                    <input type="date" name="date" value="{{ request('date') }}" 
                           class="w-full py-2 px-3 border border-slate-200 rounded-xl text-xs outline-none bg-white">
                </div>

                <button type="submit" class="py-2 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-xs">
                    {{ __('Filter') }}
                </button>

                @if(request()->hasAny(['user_id', 'date']))
                    <a href="{{ route('staff.activity') }}" class="py-2 px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors" title="{{ __('Reset') }}">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </form>
        </div>

        <!-- লগ টেবিল -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-600 font-bold border-b border-slate-100">
                            <th class="py-3 px-4">{{ __('Staff Name') }}</th>
                            <th class="py-3 px-4">{{ __('Role') }}</th>
                            <th class="py-3 px-4">{{ __('Login Time') }}</th>
                            <th class="py-3 px-4">{{ __('Logout Time') }}</th>
                            <th class="py-3 px-4">{{ __('Session Duration') }}</th>
                            <th class="py-3 px-4">{{ __('Status') }}</th>
                            <th class="py-3 px-4">{{ __('IP Address') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($activities as $activity)
                            @php
                                $actOnline = is_null($activity->logged_out_at) 
                                    && $activity->last_seen_at 
                                    && $activity->last_seen_at->diffInMinutes(now()) < 15;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 font-bold flex items-center justify-center text-xs">
                                            {{ mb_substr($activity->user->name ?? 'U', 0, 1) }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800">{{ $activity->user->name ?? __('Deleted User') }}</p>
                                            <p class="text-[11px] text-slate-400">{{ $activity->user->email ?? '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold px-2 py-0.5 rounded-md text-[11px] {{ ($activity->user && $activity->user->isOwner()) ? 'bg-amber-50 text-amber-700' : 'bg-indigo-50 text-indigo-700' }}">
                                        {{ $activity->user->role_display_name ?? '—' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-medium text-slate-800">
                                        {{ $activity->logged_in_at ? $activity->logged_in_at->format('h:i:s A, d M Y') : '—' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if($actOnline)
                                        <span class="text-emerald-600 font-bold flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                            {{ __('Active Now') }}
                                        </span>
                                    @elseif($activity->logged_out_at)
                                        <span class="font-medium text-slate-700">
                                            {{ $activity->logged_out_at->format('h:i:s A, d M Y') }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">{{ __('Session Timed Out') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-medium text-slate-800">
                                        {{ $activity->duration ?? '—' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if($actOnline)
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ __('Online') }}
                                        </span>
                                    @elseif($activity->logged_out_at)
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">
                                            {{ __('Logged Out') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700">
                                            {{ __('Expired') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-mono text-slate-500 text-[11px]">
                                        {{ $activity->ip_address ?? '—' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 text-2xl">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                    </div>
                                    <p class="font-semibold text-sm text-slate-600">{{ __('No activity logs found') }}</p>
                                    <p class="text-xs text-slate-400 mt-1">{{ __('Activity will be recorded when staff log in and out') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($activities->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $activities->links() }}
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
