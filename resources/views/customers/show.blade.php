@extends('layouts.app')

@section('title', __('Customer Ledger & Due Book') . ' - ' . $customer->name)
@section('header_title', __('Customer Ledger & Due Book'))

@section('content')
<div class="space-y-6 max-w-4xl mx-auto">
    
    <div class="flex items-center justify-between">
        <a href="{{ route('customers.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-3.5 py-2 rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i>
            <span>{{ __('Back to List') }}</span>
        </a>
    </div>

    @php
        $cleanPhone = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
        $hasPhone = !empty($cleanPhone) && $cleanPhone !== 'N/A' && strlen($cleanPhone) >= 6;
        $waText = urlencode("আসসালামু আলাইকুম {$customer->name} ভাই। " . (auth()->user()->business->name ?? 'আমাদের দোকান') . " থেকে আপনার বর্তমান মোট বাকি রয়েছে ৳" . number_format($customer->total_due, 2) . " টাকা। অনুগ্রহ করে পরিশোধ করবেন। ধন্যবাদ।");
    @endphp

    <!-- কাস্টমার প্রোফাইল ও দ্রুত যোগাযোগ কার্ড -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-700 font-extrabold flex items-center justify-center text-base">
                    {{ mb_substr($customer->name, 0, 1) }}
                </span>
                <div>
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">{{ __('Customer Name') }}</span>
                    <h2 class="text-xl font-bold text-slate-900">{{ $customer->name }}</h2>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 mt-3">
                @if($hasPhone)
                    <a href="tel:{{ $customer->phone }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 font-mono font-bold hover:bg-emerald-100 transition-colors">
                        <i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>
                        <span>{{ $customer->phone }}</span>
                    </a>
                @else
                    <span class="text-slate-400 font-mono">{{ __('Phone') }}: N/A</span>
                @endif
                <span class="text-slate-500"><i class="fa-solid fa-location-dot mr-1 text-slate-400"></i>{{ $customer->address ?? 'N/A' }}</span>
            </div>

            <!-- কুইক যোগাযোগ অ্যাকশন টুলবার -->
            @if($hasPhone)
                <div class="flex items-center gap-2 mt-4 pt-3 border-t border-slate-100">
                    <a href="tel:{{ $customer->phone }}" 
                       class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-xs transition-all">
                        <i class="fa-solid fa-phone text-xs"></i>
                        <span>{{ __('Direct Call') }}</span>
                    </a>
                    <a href="https://wa.me/88{{ $cleanPhone }}?text={{ $waText }}" target="_blank" 
                       class="px-3.5 py-1.5 rounded-xl bg-green-600 hover:bg-green-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-xs transition-all">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                        <span>{{ __('WhatsApp Due Reminder') }}</span>
                    </a>
                </div>
            @endif
        </div>

        <div class="md:text-right bg-amber-50 p-5 rounded-2xl border border-amber-200 shrink-0">
            <span class="text-xs font-bold text-amber-800 uppercase tracking-wider">{{ __('Current Due') }}</span>
            <h3 class="text-3xl font-extrabold text-amber-600 mt-1">৳ {{ number_format($customer->total_due, 2) }}</h3>
            @if($customer->total_due > 0)
                <span class="inline-block mt-1 text-[11px] font-semibold text-amber-700">{{ __('Due Status') }}</span>
            @else
                <span class="inline-block mt-1 text-[11px] font-semibold text-emerald-700">{{ __('Paid Status') }}</span>
            @endif
        </div>
    </div>

    <!-- বাকি পরিশোধ ও বিক্রয় হিস্ট্রি ট্যাব/লিস্ট -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        
        <!-- সাম্প্রতিক কেনাকাটা -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5">
            <h3 class="font-bold text-slate-800 text-sm mb-4 flex items-center gap-2">
                <i class="fa-solid fa-cart-shopping text-emerald-600"></i>
                {{ __('Sales Invoices') }}
            </h3>
            <div class="space-y-3">
                @forelse($customer->sales as $sale)
                    <div class="p-3 bg-slate-50 hover:bg-slate-100/80 rounded-2xl flex items-center justify-between text-xs transition-colors">
                        <div>
                            <a href="{{ route('sales.show', $sale->id) }}" class="font-bold text-emerald-700 hover:underline">
                                {{ $sale->invoice_no }}
                            </a>
                            <p class="text-slate-400 text-[10px] mt-0.5">{{ $sale->date->format('d M, Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-slate-900">৳ {{ number_format($sale->grand_total, 2) }}</p>
                            @if($sale->due_amount > 0)
                                <span class="text-amber-600 font-bold text-[10px]">{{ __('Due') }}: ৳{{ number_format($sale->due_amount, 2) }}</span>
                            @else
                                <span class="text-emerald-600 font-semibold text-[10px]">{{ __('Paid Status') }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-center py-8 text-slate-400 text-xs">{{ __('No sales records found.') }}</p>
                @endforelse
            </div>
        </div>

        <!-- বাকি আদায়ের ইতিহাস -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5">
            <h3 class="font-bold text-slate-800 text-sm mb-4 flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
                {{ __('Collect Due') }}
            </h3>
            <div class="space-y-3">
                @forelse($customer->payments as $payment)
                    <div class="p-3 bg-slate-50 hover:bg-slate-100/80 rounded-2xl flex items-center justify-between text-xs transition-colors">
                        <div>
                            <p class="font-bold text-emerald-700">+ ৳ {{ number_format($payment->amount, 2) }}</p>
                            <p class="text-slate-400 text-[10px] mt-0.5">{{ $payment->payment_date->format('d M, Y') }} &bull; {{ strtoupper($payment->payment_method) }}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-slate-500 text-[11px]">{{ $payment->note ?? 'Counter' }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-center py-8 text-slate-400 text-xs">{{ __('No records found.') }}</p>
                @endforelse
            </div>
        </div>

    </div>

</div>
@endsection
