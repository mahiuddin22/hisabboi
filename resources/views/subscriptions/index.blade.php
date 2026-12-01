@extends('layouts.app')

@section('title', __('Subscription & Packages'))
@section('header_title', __('Subscription Packages & Billing Management'))

@section('content')
<div x-data="{ renewModal: false, selectedPlan: null, billingCycle: 'monthly' }" class="space-y-8 max-w-5xl mx-auto">

    <!-- বর্তমান প্যাকেজ স্ট্যাটাস কার্ড -->
    <div class="bg-gradient-to-r from-slate-900 to-emerald-950 rounded-2xl p-6 sm:p-8 text-white shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6 border border-emerald-900/50">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-400 text-xs font-bold mb-3 border border-emerald-500/30">
                <i class="fa-solid fa-crown"></i>
                {{ __('Current Package') }}
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white">
                {{ $activeSubscription->plan->name ?? __('Free Trial') }}
            </h2>
            <p class="text-slate-300 text-xs sm:text-sm mt-1">
                {{ $activeSubscription->plan->description ?? __('14-Day Trial Package') }}
            </p>
            <div class="flex flex-wrap gap-4 text-xs text-slate-400 mt-4">
                <span><i class="fa-solid fa-calendar mr-1 text-emerald-400"></i>{{ __('Started:') }} {{ $activeSubscription ? $activeSubscription->starts_at->format('d M, Y') : 'N/A' }}</span>
                <span><i class="fa-solid fa-clock mr-1 text-emerald-400"></i>{{ __('Expires:') }} {{ $activeSubscription ? $activeSubscription->ends_at->format('d M, Y') : 'N/A' }}</span>
            </div>
        </div>

        <div class="bg-white/10 backdrop-blur-md p-5 rounded-2xl border border-white/10 text-center shrink-0">
            @if($activeSubscription && $activeSubscription->ends_at->isFuture())
                <span class="text-xs text-emerald-300 font-bold uppercase tracking-wider block">{{ __('Days Remaining') }}</span>
                <span class="text-3xl sm:text-4xl font-extrabold text-white mt-1 block">
                    {{ max(0, (int) now()->diffInDays($activeSubscription->ends_at, false)) }} {{ __('days') }}
                </span>
                <span class="inline-block mt-2 px-3 py-1 rounded-full bg-emerald-500 text-white font-bold text-xs">
                    {{ __('Active') }}
                </span>
            @else
                <span class="text-xs text-rose-300 font-bold uppercase tracking-wider block">{{ __('Subscription Expired') }}</span>
                <span class="text-2xl font-extrabold text-rose-400 mt-1 block">{{ __('Expired') }}</span>
                <span class="inline-block mt-2 px-3 py-1 rounded-full bg-rose-500 text-white font-bold text-xs">
                    {{ __('Expired') }}
                </span>
            @endif
        </div>
    </div>

    <!-- সাবস্ক্রিপশন প্ল্যানসমূহ (Monthly / Yearly) -->
    <div>
        <div class="text-center mb-6">
            <h3 class="text-xl font-bold text-gray-800">{{ __('Choose Package for Your Business') }}</h3>
            <p class="text-xs text-gray-500 mt-1">{{ __('Enjoy easy accounting with monthly or yearly billing') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($plans as $plan)
                <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm hover:shadow-lg transition-all flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <h4 class="font-bold text-lg text-gray-900">{{ $plan->name }}</h4>
                            @if($plan->slug === 'pro')
                                <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 font-bold text-xs rounded-full">{{ __('Popular') }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ $plan->description }}</p>

                        <!-- প্রাইসিং -->
                        <div class="my-5 p-4 bg-gray-50 rounded-xl">
                            <div class="flex items-baseline gap-1">
                                <span class="text-2xl font-extrabold text-gray-900">৳ {{ number_format($plan->monthly_price, 0) }}</span>
                                <span class="text-xs text-gray-500 font-medium">{{ __('/ month') }}</span>
                            </div>
                            <p class="text-[11px] text-emerald-700 font-semibold mt-1">
                                {{ __('Yearly billing:') }} ৳ {{ number_format($plan->yearly_price, 0) }} {{ __('/ year') }}
                            </p>
                        </div>

                        <!-- ফিচার লিস্ট -->
                        <ul class="space-y-2.5 text-xs text-gray-700 mb-6">
                            <li class="flex items-center gap-2">
                                <i class="fa-solid fa-check text-emerald-600"></i>
                                <span>{{ $plan->product_limit > 0 ? ($plan->product_limit . ' ' . __('Products')) : __('Unlimited Products') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <i class="fa-solid fa-check text-emerald-600"></i>
                                <span>{{ $plan->user_limit > 0 ? ($plan->user_limit . ' ' . __('Users')) : __('Unlimited Users') }}</span>
                            </li>
                            @if($plan->isPro())
                                <li class="flex items-center gap-2 font-semibold text-emerald-700">
                                    <i class="fa-solid fa-check text-emerald-600"></i>
                                    <span>{{ __('Halakhata / Events') }}</span>
                                </li>
                            @endif
                            @if(is_array($plan->features))
                                @foreach($plan->features as $feature)
                                    <li class="flex items-center gap-2">
                                        <i class="fa-solid fa-check text-emerald-600"></i>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-4 border-t border-gray-100">
                        <button type="button" @click="selectedPlan = {{ json_encode($plan) }}; billingCycle = 'monthly'; renewModal = true" 
                                class="py-2.5 px-3 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs transition-colors">
                            {{ __('Monthly Renew') }} (৳{{ number_format($plan->monthly_price, 0) }})
                        </button>
                        <button type="button" @click="selectedPlan = {{ json_encode($plan) }}; billingCycle = 'yearly'; renewModal = true" 
                                class="py-2.5 px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition-colors">
                            {{ __('Yearly Renew') }} (৳{{ number_format($plan->yearly_price, 0) }})
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- বিগত সাবস্ক্রিপশন পেমেন্ট হিস্ট্রি -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100">
            <h3 class="font-bold text-gray-800 text-sm">{{ __('Billing & Payment History') }}</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 uppercase font-bold border-b border-gray-200">
                    <tr>
                        <th class="py-3 px-4">{{ __('Plan') }}</th>
                        <th class="py-3 px-4">{{ __('Cycle') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Amount') }}</th>
                        <th class="py-3 px-4">{{ __('Start Date') }}</th>
                        <th class="py-3 px-4">{{ __('End Date') }}</th>
                        <th class="py-3 px-4">{{ __('Payment Method & TrxID') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($subscriptions as $sub)
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4 font-bold text-gray-900">{{ $sub->plan->name ?? 'Custom' }}</td>
                            <td class="py-3 px-4 uppercase text-gray-600">{{ $sub->billing_cycle }}</td>
                            <td class="py-3 px-4 text-right font-bold text-gray-800">৳ {{ number_format($sub->price, 2) }}</td>
                            <td class="py-3 px-4 text-gray-500">{{ $sub->starts_at->format('d M, Y') }}</td>
                            <td class="py-3 px-4 text-gray-500">{{ $sub->ends_at->format('d M, Y') }}</td>
                            <td class="py-3 px-4 font-mono text-gray-600">
                                {{ strtoupper($sub->payment_method ?? 'System') }} - {{ $sub->transaction_id ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($sub->status === 'active')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ __('Active') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 font-bold text-[10px]">{{ $sub->status }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-gray-400">{{ __('No history found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- পেমেন্ট ও রিনিউয়াল মডাল (Smooth Animation) -->
    <div x-show="renewModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100" 
             @click.away="renewModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="font-bold text-gray-800 text-base">{{ __('Complete Package Subscription') }}</h3>
                <button @click="renewModal = false" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <template x-if="selectedPlan">
                <form action="{{ route('subscription.purchase') }}" method="POST" class="space-y-4 mt-4 text-xs">
                    @csrf
                    <input type="hidden" name="plan_id" :value="selectedPlan.id">
                    <input type="hidden" name="billing_cycle" :value="billingCycle">

                    <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200">
                        <p class="font-bold text-emerald-900 text-sm" x-text="selectedPlan.name"></p>
                        <p class="text-emerald-700 mt-1">
                            {{ __('Payable Amount:') }} 
                            <span class="font-bold text-base" x-text="billingCycle === 'yearly' ? '৳ ' + Number(selectedPlan.yearly_price).toFixed(2) + ' {{ __('(1 Year)') }}' : '৳ ' + Number(selectedPlan.monthly_price).toFixed(2) + ' {{ __('(1 Month)') }}'"></span>
                        </p>
                    </div>

                    <!-- বিকাশ / নগদ পেমেন্ট নির্দেশনা -->
                    <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-amber-900 space-y-1">
                        <p class="font-bold">{{ __('Payment Instructions (Send Money / Payment):') }}</p>
                        <p>{{ __('1. bKash / Nagad Personal Number:') }} <strong class="font-mono text-sm">01700000000</strong></p>
                        <p>{{ __('2. Send the exact amount above and enter TrxID below.') }}</p>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">{{ __('Payment Method') }} *</label>
                        <select name="payment_method" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                            <option value="bkash">{{ __('bKash') }}</option>
                            <option value="nagad">{{ __('Nagad') }}</option>
                            <option value="bank">{{ __('Bank Transfer') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">{{ __('Transaction ID (TrxID) *') }}</label>
                        <input type="text" name="transaction_id" required placeholder="BK99382109" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow text-sm">
                        {{ __('Confirm Subscription') }}
                    </button>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
