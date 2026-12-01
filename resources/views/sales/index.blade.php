@extends('layouts.app')

@section('title', __('Sales Invoices'))
@section('header_title', __('Sales Invoice List'))

@section('content')
<div class="space-y-6">

    <!-- ফিল্টার ও সার্চ বার (Enhanced Sales Filters) -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs space-y-3">
        <form action="{{ route('sales.index') }}" method="GET" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- সার্চ -->
                <div class="relative lg:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search...') }}" 
                           class="w-full pl-9 pr-4 py-2.5 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-none">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-3.5 text-slate-400 text-xs"></i>
                </div>

                <!-- পেমেন্ট স্ট্যাটাস -->
                <div>
                    <select name="payment_status" class="w-full py-2.5 px-3 border border-slate-200 rounded-xl text-xs font-medium outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">{{ __('All Status') }}</option>
                        <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>{{ __('Paid Status') }}</option>
                        <option value="due" {{ request('payment_status') === 'due' ? 'selected' : '' }}>{{ __('Due Status') }}</option>
                    </select>
                </div>

                <!-- পেমেন্ট মেথড -->
                <div>
                    <select name="payment_type" class="w-full py-2.5 px-3 border border-slate-200 rounded-xl text-xs font-medium outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">{{ __('All Payment Methods') }}</option>
                        <option value="cash" {{ request('payment_type') === 'cash' ? 'selected' : '' }}>{{ __('Cash') }}</option>
                        <option value="bkash" {{ request('payment_type') === 'bkash' ? 'selected' : '' }}>{{ __('bKash') }}</option>
                        <option value="nagad" {{ request('payment_type') === 'nagad' ? 'selected' : '' }}>{{ __('Nagad') }}</option>
                        <option value="bank" {{ request('payment_type') === 'bank' ? 'selected' : '' }}>{{ __('Bank Transfer') }}</option>
                        <option value="due" {{ request('payment_type') === 'due' ? 'selected' : '' }}>{{ __('Full Due') }}</option>
                    </select>
                </div>

                <!-- ক্যাশিয়ার ফিল্টার -->
                <div>
                    <select name="user_id" class="w-full py-2.5 px-3 border border-slate-200 rounded-xl text-xs font-medium outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">{{ __('All Cashiers/Staff') }}</option>
                        @foreach($cashiers as $c)
                            <option value="{{ $c->id }}" {{ request('user_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- অ্যাকশন বাটন -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-filter"></i>{{ __('Filter') }}
                    </button>
                    @if(request()->hasAny(['search', 'date', 'from_date', 'to_date', 'payment_status', 'payment_type', 'user_id', 'min_amount', 'max_amount']))
                        <a href="{{ route('sales.index') }}" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors" title="{{ __('Reset') }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </div>

            <!-- তারিখ রেঞ্জ ফিল্টার -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2.5 border-t border-slate-100 text-xs">
                <div class="flex items-center gap-2">
                    <span class="text-slate-500 font-semibold">{{ __('Date') }}:</span>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs outline-none">
                    <span class="text-slate-400">-</span>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs outline-none">
                    <button type="submit" class="text-emerald-700 font-bold hover:underline ml-1">{{ __('Apply') }}</button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if(isset($totalSalesAmount))
                        <span class="text-xs font-bold text-slate-700 bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-1 rounded-xl whitespace-nowrap">
                            {{ __('Total Filtered Sales') }}: ৳ {{ number_format($totalSalesAmount, 2) }}
                        </span>
                    @endif
                    <a href="{{ route('pos.index') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <i class="fa-solid fa-cash-register"></i>{{ __('New Bill (POS)') }}
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- ইনভয়েস টেবিল -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">{{ __('Sales Invoices') }} ({{ $sales->total() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/60">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Invoice No') }}</th>
                        <th class="py-3.5 px-4">{{ __('Date & Time') }}</th>
                        <th class="py-3.5 px-4">{{ __('Customer') }}</th>
                        <th class="py-3.5 px-4">{{ __('Cashier') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Total Bill') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Paid') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Due') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('Method') }}</th>
                        <th class="py-3.5 px-4 text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sales as $sale)
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $sale->status === 'cancelled' ? 'opacity-50 line-through bg-rose-50/20' : '' }}">
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                <a href="{{ route('sales.show', $sale->id) }}" class="text-emerald-700 hover:underline">
                                    {{ $sale->invoice_no }}
                                </a>
                                @if($sale->status === 'cancelled')
                                    <span class="block text-[10px] text-rose-600 font-extrabold no-underline">{{ __('Cancelled') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">
                                {{ $sale->date->format('d M, Y') }}
                                <span class="text-[10px] block text-slate-400">{{ $sale->created_at->format('h:i A') }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-800">
                                {{ $sale->customer->name ?? __('Walk-in Customer') }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">
                                {{ $sale->user->name ?? 'Admin' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-900">
                                ৳ {{ number_format($sale->grand_total, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-emerald-600">
                                ৳ {{ number_format($sale->paid_amount, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold {{ $sale->due_amount > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                                ৳ {{ number_format($sale->due_amount, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $sale->payment_type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" title="{{ __('Print Receipt') }}" 
                                       class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white flex items-center justify-center transition-colors">
                                        <i class="fa-solid fa-print text-xs"></i>
                                    </a>
                                    <a href="{{ route('sales.show', $sale->id) }}" title="{{ __('View Details') }}" 
                                       class="w-7 h-7 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white flex items-center justify-center transition-colors">
                                        <i class="fa-solid fa-eye text-xs"></i>
                                    </a>
                                    @if($sale->status !== 'cancelled' && auth()->user()->hasPermission('sales.delete'))
                                        <form id="cancel-sale-{{ $sale->id }}" action="{{ route('sales.destroy', $sale->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                            data-title="{{ __('Do you want to delete?') }}"
                                            data-message="{{ $sale->invoice_no }} {{ __('This data will be permanently deleted.') }}"
                                            data-form="cancel-sale-{{ $sale->id }}"
                                                    title="{{ __('Cancel') }}" 
                                                    class="confirm-delete w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-colors">
                                                <i class="fa-solid fa-ban text-xs"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-file-invoice text-3xl mb-2 text-slate-300"></i>
                                <p class="text-xs">{{ __('No invoices found.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sales->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $sales->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
