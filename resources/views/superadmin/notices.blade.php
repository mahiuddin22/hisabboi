@extends('layouts.app')

@section('title', __('Notice Management'))
@section('header_title', __('System Notice & Broadcast Center'))

@section('content')
<div class="space-y-6" x-data="noticeManager()">

    <!-- শীর্ষ হেডার ও অ্যাকশন -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-800 tracking-tight">{{ __('System Notices & Broadcast') }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Broadcast emergency ticker banners and notifications to all or specific shop owners.') }}</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <a href="{{ route('superadmin.dashboard') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 whitespace-nowrap">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('Back to Dashboard') }}</span>
            </a>
            <button @click="showExpiryModal = true" type="button" class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center gap-1.5 whitespace-nowrap">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>মেয়াদ শেষ নোটিশ কনফিগার</span>
            </button>
            <button @click="openCreateModal()" type="button" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-bullhorn"></i>
                <span>{{ __('Create New Notice') }}</span>
            </button>
        </div>
    </div>

    <!-- স্ট্যাটাস মেট্রিক্স -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Notices') }}</span>
                <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-bell"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-slate-800 mt-2">{{ $totalNotices }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('All broadcasted messages') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-rose-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-rose-600 uppercase">{{ __('Emergency Alerts') }}</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-rose-600 mt-2">{{ $emergencyNotices }}</h3>
            <p class="text-[11px] text-rose-500 mt-1">{{ __('Active ticker strip on shops') }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-blue-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-blue-600 uppercase">{{ __('Normal Notifications') }}</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-comment-dots"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-blue-600 mt-2">{{ $normalNotices }}</h3>
            <p class="text-[11px] text-blue-500 mt-1">{{ __('In notification bar') }}</p>
        </div>
    </div>

    <!-- দোকান মালিকের প্যাকেজ মেয়াদ শেষ স্বয়ংক্রিয় নোটিশ স্ট্যাটাস ও দ্রুত কনফিগারেশন বার -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-clock-rotate-left text-xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-extrabold text-slate-800 text-sm">দোকান মালিকের প্যাকেজ মেয়াদ শেষ অটো-নোটিশ</h3>
                    @if($autoExpirySettings['is_active'])
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px] border border-emerald-200">
                            <i class="fa-solid fa-circle-check text-[9px] mr-0.5"></i>সক্রিয়
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px] border border-slate-200">
                            <i class="fa-solid fa-circle-xmark text-[9px] mr-0.5"></i>নিষ্ক্রিয়
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    প্যাকেজের মেয়াদ শেষের <strong class="text-slate-800 font-bold">{{ $autoExpirySettings['days'] }} দিন</strong> আগে থেকে দোকান মালিকের স্ক্রিনের শীর্ষে টাইপস্ক্রিপ্ট আকারে স্বয়ংক্রিয়ভাবে জরুরি নোটিশ চালু হবে।
                </p>
                <div class="mt-2 text-[11px] text-slate-600 bg-amber-50/70 px-3 py-1.5 rounded-xl border border-amber-200/70 inline-block">
                    <span class="font-bold text-amber-800">বর্তমান মেসেজ:</span> "{{ $autoExpirySettings['warning_message'] }}"
                </div>
            </div>
        </div>

        <button @click="showExpiryModal = true" type="button" class="px-4 py-2.5 bg-slate-100 hover:bg-amber-500 hover:text-white text-slate-700 rounded-xl text-xs font-bold transition-all border border-slate-200 flex items-center gap-2 shrink-0 shadow-2xs">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>মেসেজ ও সেটিংস পরিবর্তন করুন</span>
        </button>
    </div>

    <!-- নোটিশ তালিকা টেবিল -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-newspaper text-emerald-600"></i>
                <h3 class="font-bold text-slate-800 text-sm">{{ __('Notice List & Target Audience') }}</h3>
            </div>
            <span class="text-xs text-slate-400">{{ __('Showing') }} {{ $notices->count() }} {{ __('notices') }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">{{ __('Notice Title & Message') }}</th>
                        <th class="py-3 px-4">{{ __('Type') }}</th>
                        <th class="py-3 px-4">{{ __('Target Shops') }}</th>
                        <th class="py-3 px-4">{{ __('Date / Expiry') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($notices as $notice)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4 max-w-xs sm:max-w-md">
                                <p class="font-bold text-slate-900 text-sm">{{ $notice->title }}</p>
                                <p class="text-slate-500 text-[11px] mt-0.5 line-clamp-2 leading-relaxed">{{ $notice->message }}</p>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($notice->isEmergency())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px] border border-rose-200">
                                        <i class="fa-solid fa-bolt text-[9px] text-rose-600"></i>
                                        <span>{{ __('Emergency Ticker') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 font-bold text-[10px] border border-blue-200">
                                        <i class="fa-solid fa-bell text-[9px] text-blue-600"></i>
                                        <span>{{ __('Normal Notice') }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($notice->target_type === 'all')
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 font-bold text-[11px] border border-emerald-100 flex items-center gap-1 w-max">
                                        <i class="fa-solid fa-globe text-[10px]"></i>
                                        <span>{{ __('All Shop Owners') }}</span>
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-800 font-bold text-[11px] border border-purple-100 flex items-center gap-1 w-max" title="{{ $notice->business->name ?? '' }}">
                                        <i class="fa-solid fa-store text-[10px]"></i>
                                        <span class="truncate max-w-[140px]">{{ $notice->business->name ?? __('Unknown Shop') }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-600 text-[11px]">
                                <div><i class="fa-regular fa-clock text-slate-400 mr-1"></i>{{ $notice->created_at->format('d M, Y') }}</div>
                                @if($notice->expires_at)
                                    <div class="text-[10px] text-amber-600 font-semibold mt-0.5 flex items-center gap-1">
                                        <i class="fa-solid fa-hourglass-end text-[9px]"></i>
                                        <span>{{ __('Expires') }}: {{ $notice->expires_at->format('d M, Y h:i A') }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <form id="toggle-notice-{{ $notice->id }}" action="{{ route('superadmin.notices.toggle', $notice->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-0.5 rounded-full font-bold text-[10px] transition-all {{ $notice->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                        {{ $notice->is_active ? __('Active') : __('Inactive') }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button @click="openEditModal({{ json_encode($notice) }})" type="button" class="p-1.5 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-indigo-50 transition-colors" title="{{ __('Edit') }}">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>

                                    <form id="del-notice-{{ $notice->id }}" action="{{ route('superadmin.notices.destroy', $notice->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                data-title="{{ $notice->title }}"
                                                data-message="{{ __('Are you sure you want to delete this notice?') }}"
                                                data-confirm-text="{{ __('Delete') }}"
                                                data-form="del-notice-{{ $notice->id }}"
                                                class="confirm-delete p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="{{ __('Delete') }}">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-bell-slash text-3xl mb-2 text-slate-300"></i>
                                <p>{{ __('No notices found.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($notices->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $notices->links() }}
            </div>
        @endif
    </div>

    <!-- নোটিশ তৈরি ও এডিট মডাল (Alpine.js) -->
    <div x-show="showModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-8"
             @click.away="showModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i :class="editMode ? 'fa-solid fa-pen-to-square' : 'fa-solid fa-bullhorn'"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-base" x-text="editMode ? '{{ __('Edit Notice') }}' : '{{ __('Create New Notice') }}'"></h3>
                </div>
                <button @click="showModal = false" type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form :action="formUrl" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <!-- নোটিশের ধরন (জরুরি vs সাধারণ) -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Notice Type') }} *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2 p-3 rounded-2xl border cursor-pointer transition-all"
                               :class="formData.type === 'emergency' ? 'border-rose-400 bg-rose-50/60 shadow-xs' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="type" value="emergency" x-model="formData.type" class="text-rose-600 focus:ring-rose-500">
                            <div>
                                <span class="font-bold text-rose-700 flex items-center gap-1">
                                    <i class="fa-solid fa-bolt"></i> {{ __('Emergency Alert') }}
                                </span>
                                <span class="text-[10px] text-rose-500 block leading-tight mt-0.5">{{ __('Shows as animated live ticker tape on shops') }}</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2 p-3 rounded-2xl border cursor-pointer transition-all"
                               :class="formData.type === 'normal' ? 'border-blue-400 bg-blue-50/60 shadow-xs' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="type" value="normal" x-model="formData.type" class="text-blue-600 focus:ring-blue-500">
                            <div>
                                <span class="font-bold text-blue-700 flex items-center gap-1">
                                    <i class="fa-solid fa-bell"></i> {{ __('Normal Notice') }}
                                </span>
                                <span class="text-[10px] text-blue-500 block leading-tight mt-0.5">{{ __('Appears in notification bell dropdown') }}</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- নোটিশ শিরোনাম -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Notice Title') }} *</label>
                    <input type="text" name="title" x-model="formData.title" required placeholder="উদাঃ সার্ভার রক্ষণাবেক্ষণ সংক্রান্ত বা বিশেষ অফার" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl outline-none focus:border-emerald-500 font-semibold">
                </div>

                <!-- প্রাপক নির্বাচন (সকল দোকান নাকি নির্দিষ্ট দোকান) -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Send To (Recipient)') }} *</label>
                    <div class="grid grid-cols-2 gap-3 mb-2.5">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all"
                               :class="formData.target_type === 'all' ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-200 text-slate-600'">
                            <input type="radio" name="target_type" value="all" x-model="formData.target_type" class="text-emerald-600 focus:ring-emerald-500">
                            <span class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-globe"></i> {{ __('All Shop Owners') }}</span>
                        </label>

                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all"
                               :class="formData.target_type === 'specific' ? 'border-purple-500 bg-purple-50 text-purple-800' : 'border-slate-200 text-slate-600'">
                            <input type="radio" name="target_type" value="specific" x-model="formData.target_type" class="text-purple-600 focus:ring-purple-500">
                            <span class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-store"></i> {{ __('Specific Shop') }}</span>
                        </label>
                    </div>

                    <!-- নির্দিষ্ট দোকান ড্রপডাউন -->
                    <div x-show="formData.target_type === 'specific'" x-cloak class="mt-2">
                        <label class="block font-semibold text-slate-600 mb-1">{{ __('Select Shop') }} *</label>
                        <select name="business_id" x-model="formData.business_id" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none bg-white font-medium focus:border-emerald-500">
                            <option value="">-- {{ __('Select a Store') }} --</option>
                            @foreach($businesses as $b)
                                <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->phone ?? 'No phone' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- নোটিশের মূল বার্তা -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Notice Message / Details') }} *</label>
                    <textarea name="message" x-model="formData.message" rows="4" required placeholder="নোটিশের বিস্তারিত বিবরণ লিখুন..." class="w-full px-3 py-2.5 border border-slate-300 rounded-xl outline-none focus:border-emerald-500 leading-relaxed"></textarea>
                </div>

                <!-- মেয়াদ শেষের তারিখ ও সময় -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Expires At (Date & Time)') ?? 'মেয়াদ শেষের তারিখ ও সময়' }}</label>
                    <input type="datetime-local" name="expires_at" x-model="formData.expires_at" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500 bg-white font-medium">
                    <p class="text-[10px] text-slate-400 mt-1">{{ __('The notice will automatically stop displaying after this exact time. Leave blank to keep active indefinitely.') ?? 'নির্দিষ্ট এই তারিখ ও সময় পার হলে নোটিশটি স্বয়ংক্রিয়ভাবে বন্ধ হয়ে যাবে। অনির্দিষ্টকালের জন্য দেখাতে ফাঁকা রাখুন।' }}</p>
                </div>

                <!-- সক্রিয় স্ট্যাটাস -->
                <div class="pt-1">
                    <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" x-model="formData.is_active" class="rounded text-emerald-600 focus:ring-emerald-500">
                        <span>{{ __('Broadcast immediately upon saving') }}</span>
                    </label>
                </div>

                <!-- বাটন -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" @click="showModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-slate-700 font-bold hover:bg-slate-50 transition-colors">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-sm transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span x-text="editMode ? '{{ __('Update Notice') }}' : '{{ __('Broadcast Notice') }}'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- দোকান মালিকের প্যাকেজ মেয়াদ শেষ অটো-নোটিশ কনফিগারেশন মডাল -->
    <div x-show="showExpiryModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden my-8"
             @click.away="showExpiryModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-amber-50/60">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i class="fa-solid fa-clock-rotate-left text-base"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-base">দোকান মালিকের প্যাকেজ মেয়াদ শেষ নোটিশ সেটিংস</h3>
                        <p class="text-[11px] text-slate-500">মেয়াদ শেষের সতর্কবার্তা ও শেষ হওয়ার পরের মেসেজ এখান থেকে কাস্টমাইজ করুন</p>
                    </div>
                </div>
                <button @click="showExpiryModal = false" type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('superadmin.notices.auto_expiry_settings') }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf

                <!-- সক্রিয় / নিষ্ক্রিয় চেকবক্স -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <div>
                        <span class="font-bold text-slate-800 block">স্বয়ংক্রিয় নোটিশ প্রচার সক্রিয় রাখুন</span>
                        <span class="text-[11px] text-slate-500">অন থাকলে দোকান মালিকদের স্ক্রিনে টাইপস্ক্রিপ্ট আকারে মেয়াদ শেষের সতর্কবার্তা চলবে।</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ $autoExpirySettings['is_active'] ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                    </label>
                </div>

                <!-- কতদিন আগে থেকে নোটিশ শুরু হবে -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">মেয়াদ শেষের কতদিন আগে থেকে নোটিশ শুরু হবে? (দিন) *</label>
                    <div class="relative">
                        <input type="number" name="days" value="{{ $autoExpirySettings['days'] }}" min="1" max="60" required
                               class="w-full px-3 py-2.5 border border-slate-300 rounded-xl outline-none focus:border-amber-500 font-bold bg-white text-slate-800">
                        <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-semibold">দিন বাকি থাকতে</span>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">উদাঃ ৭ দিলে মেয়াদ শেষ হওয়ার ৭ দিন আগে থেকে দোকান মালিক এই নোটিশ দেখা শুরু করবেন।</p>
                </div>

                <!-- ডাইনামিক ভেরিয়েবল গাইড -->
                <div class="p-3 bg-amber-50/70 border border-amber-200 rounded-xl text-[11px] space-y-1 text-amber-900">
                    <span class="font-bold flex items-center gap-1"><i class="fa-solid fa-wand-magic-sparkles text-amber-600"></i> মেসেজে ব্যবহারের জন্য পরিবর্তনশীল ট্যাগ (Placeholders):</span>
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <code class="px-2 py-0.5 bg-white border border-amber-200 rounded-md font-mono text-amber-800 font-bold">{days_left}</code> <span class="text-slate-600">(অবশিষ্ট দিন)</span>
                        <code class="px-2 py-0.5 bg-white border border-amber-200 rounded-md font-mono text-amber-800 font-bold">{expiry_date}</code> <span class="text-slate-600">(মেয়াদ শেষের তারিখ)</span>
                        <code class="px-2 py-0.5 bg-white border border-amber-200 rounded-md font-mono text-amber-800 font-bold">{plan_name}</code> <span class="text-slate-600">(প্যাকেজের নাম)</span>
                        <code class="px-2 py-0.5 bg-white border border-amber-200 rounded-md font-mono text-amber-800 font-bold">{shop_name}</code> <span class="text-slate-600">(দোকানের নাম)</span>
                    </div>
                </div>

                <!-- মেয়াদ শেষের পূর্বের নোটিশ (Warning) -->
                <div class="space-y-3 pt-1 border-t border-slate-100">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">মেয়াদ শেষের পূর্বে শিরোনাম *</label>
                        <input type="text" name="warning_title" value="{{ $autoExpirySettings['warning_title'] }}" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-amber-500 font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">মেয়াদ শেষের পূর্বে নোটিশের বার্তা *</label>
                        <textarea name="warning_message" rows="3" required
                                  class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-amber-500 leading-relaxed text-slate-800">{{ $autoExpirySettings['warning_message'] }}</textarea>
                    </div>
                </div>

                <!-- মেয়াদ শেষ হয়ে যাওয়ার পরের নোটিশ (Expired) -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">মেয়াদ শেষ হওয়ার পর শিরোনাম *</label>
                        <input type="text" name="expired_title" value="{{ $autoExpirySettings['expired_title'] }}" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-rose-500 font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">মেয়াদ শেষ হওয়ার পর নোটিশের বার্তা *</label>
                        <textarea name="expired_message" rows="3" required
                                  class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-rose-500 leading-relaxed text-slate-800">{{ $autoExpirySettings['expired_message'] }}</textarea>
                    </div>
                </div>

                <!-- বাটনসমূহ -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" @click="showExpiryModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-slate-700 font-bold hover:bg-slate-50 transition-colors">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold shadow-sm transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>সেটিংস ও মেসেজ সেভ করুন</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function noticeManager() {
    return {
        showModal: false,
        showExpiryModal: false,
        editMode: false,
        formUrl: '{{ route('superadmin.notices.store') }}',
        formData: {
            id: null,
            title: '',
            message: '',
            type: 'normal',
            target_type: 'all',
            business_id: '',
            expires_at: '',
            is_active: true
        },

        openCreateModal() {
            this.editMode = false;
            this.formUrl = '{{ route('superadmin.notices.store') }}';
            this.formData = {
                id: null,
                title: '',
                message: '',
                type: 'normal',
                target_type: 'all',
                business_id: '',
                expires_at: '',
                is_active: true
            };
            this.showModal = true;
        },

        openEditModal(notice) {
            this.editMode = true;
            this.formUrl = '/superadmin/notices/' + notice.id;
            this.formData = {
                id: notice.id,
                title: notice.title,
                message: notice.message,
                type: notice.type,
                target_type: notice.target_type,
                business_id: notice.business_id || '',
                expires_at: notice.expires_at ? notice.expires_at.replace(' ', 'T').slice(0, 16) : '',
                is_active: Boolean(notice.is_active)
            };
            this.showModal = true;
        }
    };
}
</script>
@endsection
