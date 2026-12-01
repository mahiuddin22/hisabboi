@extends('layouts.app')

@section('title', __('Purchase Invoices'))
@section('header_title', __('Purchase Invoices & Stock In'))

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('suppliers.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-3.5 py-2 rounded-xl shadow-xs transition-colors flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i>
            <span>{{ __('Back to List') }}</span>
        </a>
        @if(auth()->user()->hasPermission('suppliers.create'))
            <a href="{{ route('purchases.create') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>{{ __('New Purchase') }}
            </a>
        @endif
    </div>

    <!-- উন্নত ফিল্টার বার -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs space-y-3">
        <form action="{{ route('purchases.index') }}" method="GET" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <!-- সার্চ -->
                <div class="relative lg:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search...') }}" 
                           class="w-full pl-9 pr-4 py-2.5 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-none">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-3.5 text-slate-400 text-xs"></i>
                </div>

                <!-- সাপ্লায়ার নির্বাচন -->
                <div>
                    <select name="supplier_id" class="w-full py-2.5 px-3 border border-slate-200 rounded-xl text-xs font-medium outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">{{ __('All Suppliers') }}</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}" {{ request('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- পেমেন্ট স্ট্যাটাস -->
                <div>
                    <select name="payment_status" class="w-full py-2.5 px-3 border border-slate-200 rounded-xl text-xs font-medium outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">{{ __('All Status') }}</option>
                        <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>{{ __('Paid Status') }}</option>
                        <option value="due" {{ request('payment_status') === 'due' ? 'selected' : '' }}>{{ __('Due Status') }}</option>
                    </select>
                </div>

                <!-- ফিল্টার ও রিসেট বাটন -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-filter"></i>{{ __('Filter') }}
                    </button>
                    @if(request()->hasAny(['search', 'supplier_id', 'payment_status', 'from_date', 'to_date']))
                        <a href="{{ route('purchases.index') }}" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors" title="{{ __('Reset') }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </div>

            <!-- তারিখ ফিল্টার -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2.5 border-t border-slate-100 text-xs">
                <div class="flex items-center gap-2">
                    <span class="text-slate-500 font-semibold">{{ __('Date') }}:</span>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs outline-none">
                    <span class="text-slate-400">-</span>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs outline-none">
                    <button type="submit" class="text-emerald-700 font-bold hover:underline ml-1">{{ __('Apply') }}</button>
                </div>

                @if(isset($totalPurchaseAmount))
                    <span class="text-xs font-bold text-slate-700 bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-1 rounded-xl">
                        {{ __('Total Purchase Amount') }}: ৳ {{ number_format($totalPurchaseAmount, 2) }}
                    </span>
                @endif
            </div>
        </form>
    </div>

    <!-- ক্রয় তালিকা টেবিল -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">{{ __('Purchase Invoices') }} ({{ $purchases->total() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/60">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Purchase Invoice No') }}</th>
                        <th class="py-3.5 px-4">{{ __('Date') }}</th>
                        <th class="py-3.5 px-4">{{ __('Supplier') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Total Amount') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Paid') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Due') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('Quantity') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($purchases as $purchase)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-bold text-slate-900 font-mono">{{ $purchase->purchase_no }}</td>
                            <td class="py-3.5 px-4 text-slate-500">{{ $purchase->date->format('d M, Y') }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-800">{{ $purchase->supplier->name ?? 'N/A' }}</td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-900">৳ {{ number_format($purchase->total_amount, 2) }}</td>
                            <td class="py-3.5 px-4 text-right font-bold text-emerald-600">৳ {{ number_format($purchase->paid_amount, 2) }}</td>
                            <td class="py-3.5 px-4 text-right font-bold {{ $purchase->due_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                ৳ {{ number_format($purchase->due_amount, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px]">
                                    {{ $purchase->items->count() }} {{ __('Total Products') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-truck-ramp-box text-3xl mb-2 text-slate-300"></i>
                                <p class="text-xs">{{ __('No records found.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($purchases->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $purchases->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
