@extends('layouts.app')

@section('title', __('Packages & Billing'))
@section('header_title', __('Subscription Plan & Rate Management'))

@section('content')
<div class="space-y-6 max-w-5xl mx-auto" x-data="{ showCreateModal: false }">
    <!-- শীর্ষ নেভিগেশন ও হেডার -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-800 tracking-tight">{{ __('Subscription Packages') }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Manage subscription packages, pricing, and system usage limits.') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('Back to Dashboard') }}</span>
            </a>
            <button @click="showCreateModal = true" type="button" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>{{ __('Create New Package') }}</span>
            </button>
        </div>
    </div>

    <!-- প্যাকেজ কার্ড গ্রিড -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($plans as $plan)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between relative group hover:border-emerald-200 transition-all">
                <div>
                    <!-- হেডার: নাম, স্লাগ ও ডিলিট বাটন -->
                    <div class="flex items-start justify-between pb-3 border-b border-slate-100 mb-4">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="font-bold text-slate-900 text-base">{{ $plan->name }}</h3>
                                @if($plan->is_active)
                                    <span class="w-2 h-2 rounded-full bg-emerald-500" title="{{ __('Active') }}"></span>
                                @else
                                    <span class="w-2 h-2 rounded-full bg-rose-500" title="{{ __('Inactive') }}"></span>
                                @endif
                            </div>
                            <span class="font-mono text-[10px] text-slate-400 font-semibold">{{ $plan->slug }}</span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px] border border-emerald-100 flex items-center gap-1">
                                <i class="fa-solid fa-users text-[9px]"></i>
                                <span>{{ $plan->subscriptions_count }}</span>
                            </span>

                            @if($plan->subscriptions_count == 0)
                                <form id="del-plan-{{ $plan->id }}" action="{{ route('superadmin.plans.destroy', $plan->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                            data-title="{{ $plan->name }}"
                                            data-message="{{ __('Are you sure you want to delete this package?') }}"
                                            data-confirm-text="{{ __('Delete') }}"
                                            data-form="del-plan-{{ $plan->id }}"
                                            class="confirm-delete p-1 rounded-lg text-slate-300 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                            title="{{ __('Delete Package') }}">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <!-- রেট আপডেট ফর্ম -->
                    <form action="{{ route('superadmin.plans.update', $plan->id) }}" method="POST" class="space-y-3.5 text-xs">
                        @csrf
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">{{ __('Package Name') }}</label>
                            <input type="text" name="name" value="{{ $plan->name }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">{{ __('Monthly Rate (৳)') }}</label>
                                <input type="number" step="0.01" name="monthly_price" value="{{ $plan->monthly_price }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold text-emerald-700 outline-none focus:border-emerald-500">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">{{ __('Yearly Rate (৳)') }}</label>
                                <input type="number" step="0.01" name="yearly_price" value="{{ $plan->yearly_price }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold text-emerald-700 outline-none focus:border-emerald-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1" title="-1 = {{ __('Unlimited') }}">{{ __('Product Limit') }}</label>
                                <input type="number" name="product_limit" value="{{ $plan->product_limit }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                                <span class="text-[10px] text-slate-400">-1 = {{ __('Unlimited') }}</span>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">{{ __('Staff Limit') }}</label>
                                <input type="number" name="user_limit" value="{{ $plan->user_limit }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                                <span class="text-[10px] text-slate-400">{{ __('Max staff') }}</span>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">{{ __('Trial Limit (Days)') }}</label>
                                <input type="number" min="0" max="365" name="trial_days" value="{{ $plan->trial_days ?? 14 }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold text-indigo-700 outline-none focus:border-emerald-500">
                                <span class="text-[10px] text-slate-400">{{ __('Days') }}</span>
                            </div>
                        </div>

                        <div class="pt-1">
                            <label class="flex items-center text-xs font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ $plan->is_active ? 'checked' : '' }} class="rounded text-emerald-600 focus:ring-emerald-500 mr-2">
                                <span>{{ __('Keep this package active') }}</span>
                            </label>
                        </div>

                        <div class="pt-2">
                            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl shadow-xs text-xs transition-all flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                                <span>{{ __('Update Rates') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- নতুন প্যাকেজ তৈরি মডাল (Alpine.js) -->
    <div x-show="showCreateModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden my-8"
             @click.away="showCreateModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fa-solid fa-gem"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-base">{{ __('Create New Package') }}</h3>
                </div>
                <button @click="showCreateModal = false" type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('superadmin.plans.store') }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Package Name') }} *</label>
                        <input type="text" name="name" required placeholder="উদাঃ প্রিমিয়াম প্লাস" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Package Slug') }} *</label>
                        <input type="text" name="slug" required placeholder="premium_plus" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Monthly Rate (৳)') }} *</label>
                        <input type="number" step="0.01" name="monthly_price" value="500" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold text-emerald-700 outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Yearly Rate (৳)') }} *</label>
                        <input type="number" step="0.01" name="yearly_price" value="5000" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold text-emerald-700 outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Product Limit') }}</label>
                        <input type="number" name="product_limit" value="-1" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                        <span class="text-[10px] text-slate-400">-1 = Unlimited</span>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Staff Limit') }}</label>
                        <input type="number" name="user_limit" value="5" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Invoices/Month') }}</label>
                        <input type="number" name="invoice_limit_monthly" value="-1" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Trial Limit (Days)') }}</label>
                        <input type="number" min="0" max="365" name="trial_days" value="14" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold text-indigo-700 outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-center text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded text-emerald-600 focus:ring-emerald-500 mr-2">
                        <span>{{ __('Keep this package active immediately') }}</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-slate-700 font-bold hover:bg-slate-50 transition-colors">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-sm transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-plus"></i>
                        <span>{{ __('Save Package') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
