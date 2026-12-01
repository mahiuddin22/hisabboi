@extends('layouts.app')

@section('title', __('Payment Receipt') . ' #' . $payment->id)
@section('header_title', __('Payment Receipt'))

@section('content')
<div class="max-w-xl mx-auto bg-white rounded-3xl border border-slate-200 p-8 shadow-sm space-y-6">
    <div class="flex items-start justify-between border-b border-slate-200 pb-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800">{{ auth()->user()->business->name ?? config('app.name') }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ auth()->user()->business->address ?? '' }}</p>
            <p class="text-xs text-slate-500">{{ auth()->user()->business->phone ?? '' }}</p>
        </div>
        <div class="text-right">
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-extrabold">পেমেন্ট রসিদ</span>
            <p class="text-xs text-slate-500 mt-1">রসিদ নং: #HK-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</p>
            <p class="text-xs text-slate-500">তারিখ: {{ $payment->payment_date?->format('d M, Y') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 text-sm">
        <div>
            <span class="text-xs text-slate-400 block">গ্রাহক</span>
            <span class="font-bold text-slate-800">{{ $payment->customer?->name }}</span>
            <span class="text-xs text-slate-500 block">{{ $payment->customer?->phone }}</span>
        </div>
        <div class="text-right">
            <span class="text-xs text-slate-400 block">ইভেন্ট</span>
            <span class="font-bold text-slate-800">{{ $payment->halakhataEvent?->name ?? 'সাধারণ বাকি আদায়' }}</span>
        </div>
    </div>

    <div class="bg-slate-50 rounded-2xl p-4 space-y-2 text-sm">
        <div class="flex justify-between">
            <span class="text-slate-600">পরিশোধের মাধ্যম:</span>
            <span class="font-bold uppercase text-slate-800">{{ $payment->payment_method }}</span>
        </div>
        @if($payment->transaction_id)
            <div class="flex justify-between">
                <span class="text-slate-600">ট্রানজেকশন আইডি:</span>
                <span class="font-mono text-xs text-slate-800">{{ $payment->transaction_id }}</span>
            </div>
        @endif
        <div class="flex justify-between text-base border-t border-slate-200 pt-2">
            <span class="font-bold text-slate-800">পরিশোধিত পরিমাণ:</span>
            <span class="font-extrabold text-emerald-600">৳ {{ number_format($payment->amount, 2) }}</span>
        </div>
        <div class="flex justify-between text-xs">
            <span class="text-slate-500">বর্তমান অবশিষ্ট বাকি:</span>
            <span class="font-bold text-rose-600">৳ {{ number_format($payment->customer?->total_due ?? 0, 2) }}</span>
        </div>
    </div>

    @if($payment->note)
        <p class="text-xs text-slate-500"><strong>নোট:</strong> {{ $payment->note }}</p>
    @endif

    <div class="flex items-center justify-between pt-4 border-t border-slate-100 no-print">
        <a href="{{ route('halakhata.ledger') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700">ফিরে যান</a>
        <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
            <i class="fa-solid fa-print mr-1"></i> প্রিন্ট করুন
        </button>
    </div>
</div>
@endsection
