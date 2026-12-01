@extends('layouts.app')

@section('title', __('Invoice No') . ' ' . $sale->invoice_no)
@section('header_title', __('Invoice Details'))

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('sales.index') }}" class="text-xs font-semibold text-gray-600 hover:text-gray-900 bg-white border border-gray-200 px-3 py-1.5 rounded-lg shadow-xs">
            &larr; {{ __('Back to List') }}
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow transition-colors flex items-center gap-2">
                <i class="fa-solid fa-print"></i>{{ __('Thermal Print') }}
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-gray-100 gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900">{{ auth()->user()->business->name }}</h2>
                <p class="text-xs text-gray-500 mt-1">{{ auth()->user()->business->address }} | {{ __('Phone') }}: {{ auth()->user()->business->phone }}</p>
            </div>
            <div class="sm:text-right">
                <h3 class="text-base font-bold text-emerald-700">{{ $sale->invoice_no }}</h3>
                <p class="text-xs text-gray-500">{{ __('Date') }}: {{ $sale->date->format('d M, Y') }} ({{ $sale->created_at->format('h:i A') }})</p>
                <p class="text-xs text-gray-500">{{ __('Cashier') }}: {{ $sale->user->name ?? 'Admin' }}</p>
            </div>
        </div>

        <!-- গ্রাহক মেটা -->
        <div class="my-6 p-4 bg-gray-50 rounded-xl text-xs flex flex-col sm:flex-row justify-between gap-4">
            <div>
                <span class="text-gray-500 uppercase font-semibold text-[10px]">{{ __('Customer') }}:</span>
                <p class="font-bold text-gray-900 text-sm mt-0.5">{{ $sale->customer->name ?? __('Walk-in Customer') }}</p>
                <div class="flex items-center gap-2 mt-1">
                    <p class="text-gray-600">{{ __('Phone') }}: {{ $sale->customer->phone ?? 'N/A' }}</p>
                    @if(isset($sale->customer) && $sale->customer->phone && $sale->customer->phone !== 'N/A')
                        @php
                            $sCleanPhone = preg_replace('/[^0-9]/', '', $sale->customer->phone);
                        @endphp
                        <a href="tel:{{ $sale->customer->phone }}" class="px-2 py-0.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded text-[11px] font-bold" title="{{ __('Call') }}">
                            <i class="fa-solid fa-phone mr-1"></i>{{ __('Call') }}
                        </a>
                        <a href="https://wa.me/88{{ $sCleanPhone }}" target="_blank" class="px-2 py-0.5 bg-green-50 text-green-700 hover:bg-green-100 rounded text-[11px] font-bold" title="{{ __('WhatsApp Message') }}">
                            <i class="fa-brands fa-whatsapp mr-1"></i>WhatsApp
                        </a>
                    @endif
                </div>
                <p class="text-gray-600 mt-0.5">{{ __('Address') }}: {{ $sale->customer->address ?? 'N/A' }}</p>
            </div>
            <div class="sm:text-right">
                <span class="text-gray-500 uppercase font-semibold text-[10px]">{{ __('Payment Status') }}:</span>
                <p class="font-bold text-sm mt-0.5 {{ $sale->due_amount > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                    {{ $sale->due_amount > 0 ? __('Due Status') . ' (৳'.number_format($sale->due_amount, 2).')' : __('Paid Status') }}
                </p>
                <p class="text-gray-600">{{ __('Method') }}: <span class="uppercase font-semibold">{{ $sale->payment_type }}</span></p>
            </div>
        </div>

        <!-- পণ্যের তালিকা -->
        <table class="w-full text-left text-xs mb-6">
            <thead class="bg-gray-100 text-gray-700 uppercase font-bold">
                <tr>
                    <th class="py-2.5 px-3">{{ __('Sl') }}</th>
                    <th class="py-2.5 px-3">{{ __('Product Name') }}</th>
                    <th class="py-2.5 px-3 text-center">{{ __('Quantity') }}</th>
                    <th class="py-2.5 px-3 text-right">{{ __('Unit Cost') }}</th>
                    <th class="py-2.5 px-3 text-right">{{ __('Total Amount') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($sale->items as $index => $item)
                    <tr>
                        <td class="py-2.5 px-3 text-gray-400">{{ $index + 1 }}</td>
                        <td class="py-2.5 px-3 font-bold text-gray-800">{{ $item->product->name ?? 'N/A' }}</td>
                        <td class="py-2.5 px-3 text-center">{{ $item->quantity }} {{ $item->product->unit ?? '' }}</td>
                        <td class="py-2.5 px-3 text-right">৳ {{ number_format($item->unit_price, 2) }}</td>
                        <td class="py-2.5 px-3 text-right font-bold text-gray-900">৳ {{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- হিসাবের সারসংক্ষেপ -->
        <div class="flex justify-end text-xs">
            <div class="w-64 space-y-2 border-t border-gray-200 pt-3">
                <div class="flex justify-between text-gray-600">
                    <span>{{ __('Subtotal') }}:</span>
                    <span class="font-bold">৳ {{ number_format($sale->subtotal, 2) }}</span>
                </div>
                @if($sale->discount > 0)
                    <div class="flex justify-between text-rose-600">
                        <span>{{ __('Discount') }}:</span>
                        <span class="font-bold">- ৳ {{ number_format($sale->discount, 2) }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-sm font-bold text-gray-900 border-t border-gray-200 pt-2">
                    <span>{{ __('Grand Total') }}:</span>
                    <span class="text-emerald-700">৳ {{ number_format($sale->grand_total, 2) }}</span>
                </div>
                <div class="flex justify-between text-emerald-600 font-semibold">
                    <span>{{ __('Paid') }}:</span>
                    <span>৳ {{ number_format($sale->paid_amount, 2) }}</span>
                </div>
                @if($sale->due_amount > 0)
                    <div class="flex justify-between text-amber-700 font-bold bg-amber-50 p-2 rounded">
                        <span>{{ __('Due') }}:</span>
                        <span>৳ {{ number_format($sale->due_amount, 2) }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
