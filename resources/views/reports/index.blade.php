@extends('layouts.app')

@section('title', __('Reports & Analytics'))
@section('header_title', __('Financial & Profit-Loss Report'))

@section('content')
<div x-data="{ activeTab: 'sales' }" class="space-y-6">

    <!-- তারিখ ফিল্টার, এক্সেল এক্সপোর্ট ও প্রিন্ট/পিডিএফ বাটন -->
    <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4 no-print">
        <form action="{{ route('reports.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2 text-xs">
                <span class="text-slate-500 font-bold">{{ __('Date') }}:</span>
                <input type="date" name="start_date" value="{{ $startDate }}" class="py-2 px-3 border border-slate-200 rounded-xl outline-none focus:ring-2 focus:ring-emerald-500 bg-white text-xs">
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="text-slate-400 font-bold">-</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="py-2 px-3 border border-slate-200 rounded-xl outline-none focus:ring-2 focus:ring-emerald-500 bg-white text-xs">
            </div>
            <button type="submit" class="py-2 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-xs">
                {{ __('Filter') }}
            </button>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->hasPermission('reports.export'))
                <!-- এক্সেল / CSV ডাউনলোড মেনু -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" @click.away="open = false" 
                            class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors flex items-center gap-2 border border-slate-200">
                        <i class="fa-solid fa-file-excel text-emerald-600"></i>
                        <span>{{ __('Download Excel') ?? 'Excel ডাউনলোড' }}</span>
                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                    </button>

                    <div x-show="open" x-cloak 
                         class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-50 text-xs">
                        <a href="{{ route('reports.export', ['type' => 'sales', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                           class="flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700">
                            <i class="fa-solid fa-receipt text-emerald-600"></i>
                            <span>বিক্রয় ইনভয়েস এক্সেল (.csv)</span>
                        </a>
                        <a href="{{ route('reports.export', ['type' => 'products', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                           class="flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700">
                            <i class="fa-solid fa-boxes-stacked text-blue-600"></i>
                            <span>পণ্যভিত্তিক বিক্রয় ও লাভ (.csv)</span>
                        </a>
                        <a href="{{ route('reports.export', ['type' => 'expenses', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                           class="flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700">
                            <i class="fa-solid fa-money-bill-transfer text-rose-600"></i>
                            <span>খরচ হিসাব তালিকা (.csv)</span>
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <a href="{{ route('reports.export', ['type' => 'summary', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                           class="flex items-center gap-2 px-3.5 py-2 hover:bg-slate-50 text-slate-700">
                            <i class="fa-solid fa-chart-pie text-indigo-600"></i>
                            <span>লাভ-ক্ষতি সারসংক্ষেপ (.csv)</span>
                        </a>
                    </div>
                </div>
            @endif

            <!-- প্রিন্ট বা PDF ডাউনলোড বাটন -->
            <a href="{{ route('reports.print', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" 
               class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-2">
                <i class="fa-solid fa-print"></i>
                <span>{{ __('Print / Save as PDF') ?? 'প্রিন্ট / PDF ডাউনলোড' }}</span>
            </a>
        </div>
    </div>

    <!-- আর্থিক সারসংক্ষেপ মেট্রিক্স কার্ডসমূহ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 text-xl">
                <i class="fa-solid fa-cash-register"></i>
            </div>
            <div class="truncate">
                <span class="text-xs font-medium text-slate-500 uppercase">{{ __('Total Sales Revenue') }}</span>
                <h3 class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">৳ {{ number_format($totalSales, 2) }}</h3>
                <p class="text-xs text-slate-400 mt-0.5">{{ $salesCount }} {{ __('Invoices') }}</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 text-xl">
                <i class="fa-solid fa-boxes-packing"></i>
            </div>
            <div class="truncate">
                <span class="text-xs font-medium text-slate-500 uppercase">{{ __('Cost of Goods Sold (COGS)') }}</span>
                <h3 class="text-xl sm:text-2xl font-black text-slate-800 mt-0.5">৳ {{ number_format($costOfGoods, 2) }}</h3>
                <p class="text-xs text-slate-400 mt-0.5">বিক্রিত পণ্যের ক্রয়মূল্য</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 text-xl">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div class="truncate">
                <span class="text-xs font-medium text-slate-500 uppercase">{{ __('Total Shop Expense') }}</span>
                <h3 class="text-xl sm:text-2xl font-black text-rose-600 mt-0.5">৳ {{ number_format($totalExpenses, 2) }}</h3>
                <p class="text-xs text-slate-400 mt-0.5">{{ __('Daily Expenses') }}</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border {{ $netProfit >= 0 ? 'border-emerald-300 ring-2 ring-emerald-100' : 'border-rose-300 ring-2 ring-rose-100' }} shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl {{ $netProfit >= 0 ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white' }} flex items-center justify-center shrink-0 text-xl shadow-xs">
                <i class="fa-solid {{ $netProfit >= 0 ? 'fa-chart-line' : 'fa-arrow-trend-down' }}"></i>
            </div>
            <div class="truncate">
                <span class="text-xs font-bold {{ $netProfit >= 0 ? 'text-emerald-800' : 'text-rose-800' }} uppercase">{{ __('Net Profit') }}</span>
                <h3 class="text-xl sm:text-2xl font-black {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }} mt-0.5">
                    ৳ {{ number_format($netProfit, 2) }}
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Gross Profit') }}: ৳ {{ number_format($grossProfit, 0) }}</p>
            </div>
        </div>

    </div>

    <!-- রিপোর্ট নেভিগেশন ট্যাবসমূহ (Specific Tabs) -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="flex border-b border-slate-100 px-4 pt-3 gap-2 overflow-x-auto no-scrollbar">
            <button type="button" @click="activeTab = 'sales'" 
                    :class="activeTab === 'sales' ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                    class="pb-3 px-4 text-xs transition-colors flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <span>{{ __('Sales Invoices') }} ({{ $salesCount }})</span>
            </button>

            <button type="button" @click="activeTab = 'products'" 
                    :class="activeTab === 'products' ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                    class="pb-3 px-4 text-xs transition-colors flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span>পণ্যভিত্তিক বিক্রয় ও লাভ ({{ $productSales->count() }})</span>
            </button>

            <button type="button" @click="activeTab = 'expenses'" 
                    :class="activeTab === 'expenses' ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                    class="pb-3 px-4 text-xs transition-colors flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-money-bill-transfer"></i>
                <span>খরচ হিসাব খাতা</span>
            </button>

            <button type="button" @click="activeTab = 'overview'" 
                    :class="activeTab === 'overview' ? 'border-b-2 border-emerald-600 text-emerald-700 font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                    class="pb-3 px-4 text-xs transition-colors flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-chart-pie"></i>
                <span>টপ প্রোডাক্ট ও পেমেন্ট রেশিও</span>
            </button>
        </div>

        <!-- ট্যাব ১: বিক্রয় চালান তালিকা (Sales Invoices Table) -->
        <div x-show="activeTab === 'sales'" class="p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-bold text-slate-800 text-sm">বিস্তারিত বিক্রয় ইনভয়েসসমূহ</h4>
                @if(auth()->user()->hasPermission('reports.export'))
                    <a href="{{ route('reports.export', ['type' => 'sales', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                       class="text-xs font-bold text-emerald-700 hover:underline flex items-center gap-1.5">
                        <i class="fa-solid fa-download"></i> এই তালিকা এক্সেলে ডাউনলোড করুন
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50/80 text-slate-600 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-3">{{ __('Invoice No') }}</th>
                            <th class="py-3 px-3">{{ __('Date') }}</th>
                            <th class="py-3 px-3">{{ __('Customer') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Subtotal') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Grand Total') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Paid Amount') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Due Amount') }}</th>
                            <th class="py-3 px-3 text-center">{{ __('Payment Method') }}</th>
                            <th class="py-3 px-3 text-center">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($sales as $s)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-3 font-bold text-slate-900">{{ $s->invoice_no }}</td>
                                <td class="py-3 px-3">{{ $s->date->format('d/m/Y') }}</td>
                                <td class="py-3 px-3">
                                    <p class="font-bold text-slate-800">{{ $s->customer->name ?? __('Walk-in Customer') }}</p>
                                    @if($s->customer && $s->customer->phone && $s->customer->phone !== 'N/A')
                                        <p class="text-[11px] text-slate-400 font-mono">{{ $s->customer->phone }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">৳ {{ number_format($s->subtotal, 2) }}</td>
                                <td class="py-3 px-3 text-right font-bold text-slate-900">৳ {{ number_format($s->grand_total, 2) }}</td>
                                <td class="py-3 px-3 text-right text-emerald-600 font-semibold">৳ {{ number_format($s->paid_amount, 2) }}</td>
                                <td class="py-3 px-3 text-right {{ $s->due_amount > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                    ৳ {{ number_format($s->due_amount, 2) }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 text-slate-700">
                                        {{ $s->payment_type }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <a href="{{ route('sales.receipt', $s->id) }}" target="_blank" 
                                       class="p-1.5 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors inline-block" 
                                       title="{{ __('Print Receipt') }}">
                                        <i class="fa-solid fa-receipt"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-10 text-center text-slate-400">{{ __('No records found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sales->hasPages())
                <div class="mt-4 pt-3 border-t border-slate-100">
                    {{ $sales->links() }}
                </div>
            @endif
        </div>

        <!-- ট্যাব ২: পণ্যভিত্তিক বিক্রয় ও লাভ (Product-wise Sales) -->
        <div x-show="activeTab === 'products'" class="p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-bold text-slate-800 text-sm">পণ্যভিত্তিক বিক্রয় পরিমাণ ও মুনাফা হিসাব</h4>
                @if(auth()->user()->hasPermission('reports.export'))
                    <a href="{{ route('reports.export', ['type' => 'products', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                       class="text-xs font-bold text-emerald-700 hover:underline flex items-center gap-1.5">
                        <i class="fa-solid fa-download"></i> এক্সেলে ডাউনলোড করুন
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50/80 text-slate-600 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-3">{{ __('Product Name') }}</th>
                            <th class="py-3 px-3">{{ __('Category') }}</th>
                            <th class="py-3 px-3 text-center">{{ __('Sold Quantity') }}</th>
                            <th class="py-3 px-3 text-right">মোট বিক্রয়মূল্য</th>
                            <th class="py-3 px-3 text-right">মোট ক্রয়মূল্য (COGS)</th>
                            <th class="py-3 px-3 text-right">নিট লাভ (Profit)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($productSales as $p)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-3 font-bold text-slate-900">{{ $p->name }}</td>
                                <td class="py-3 px-3 text-slate-500">{{ $p->category_name ?? '—' }}</td>
                                <td class="py-3 px-3 text-center font-bold text-slate-800">{{ $p->total_qty }} {{ $p->unit }}</td>
                                <td class="py-3 px-3 text-right font-bold text-slate-900">৳ {{ number_format($p->total_revenue, 2) }}</td>
                                <td class="py-3 px-3 text-right text-slate-600">৳ {{ number_format($p->total_cost, 2) }}</td>
                                <td class="py-3 px-3 text-right font-bold text-emerald-600">
                                    ৳ {{ number_format($p->total_profit, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-400">{{ __('No records found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ট্যাব ৩: খরচের বিস্তারিত তালিকা (Expense Breakdown) -->
        <div x-show="activeTab === 'expenses'" class="p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-bold text-slate-800 text-sm">দোকানের খরচের তালিকা</h4>
                @if(auth()->user()->hasPermission('reports.export'))
                    <a href="{{ route('reports.export', ['type' => 'expenses', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                       class="text-xs font-bold text-emerald-700 hover:underline flex items-center gap-1.5">
                        <i class="fa-solid fa-download"></i> এক্সেলে ডাউনলোড করুন
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50/80 text-slate-600 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-3">{{ __('Date') }}</th>
                            <th class="py-3 px-3">{{ __('Category') }}</th>
                            <th class="py-3 px-3">খরচের বিবরণ / নোট</th>
                            <th class="py-3 px-3 text-right">টাকার পরিমাণ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($expenses as $e)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-3 font-medium">{{ $e->date->format('d/m/Y') }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-rose-50 text-rose-700">
                                        {{ $e->category->name ?? 'সাধারণ খরচ' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-slate-600">{{ $e->note ?? '—' }}</td>
                                <td class="py-3 px-3 text-right font-bold text-rose-600">৳ {{ number_format($e->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-400">{{ __('No records found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($expenses->hasPages())
                <div class="mt-4 pt-3 border-t border-slate-100">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>

        <!-- ট্যাব ৪: টপ প্রোডাক্ট ও পেমেন্ট রেশিও (Overview) -->
        <div x-show="activeTab === 'overview'" class="p-4 sm:p-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- সর্বাধিক বিক্রিত পণ্য -->
                <div class="bg-slate-50/60 rounded-2xl border border-slate-200/60 p-5">
                    <h3 class="font-bold text-slate-800 text-sm mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-trophy text-amber-500"></i>
                        {{ __('Top Selling Products') }}
                    </h3>
                    <table class="w-full text-left text-xs">
                        <thead class="bg-white text-slate-600 uppercase font-bold border-b border-slate-200/60">
                            <tr>
                                <th class="py-2.5 px-3">{{ __('Product Name') }}</th>
                                <th class="py-2.5 px-3 text-center">{{ __('Sold Quantity') }}</th>
                                <th class="py-2.5 px-3 text-right">{{ __('Total Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($topProducts as $top)
                                <tr>
                                    <td class="py-2.5 px-3 font-bold text-slate-900">{{ $top->name }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold text-emerald-600">{{ $top->total_qty }} {{ $top->unit }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-slate-800">৳ {{ number_format($top->total_revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-6 text-slate-400">{{ __('No records found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- পেমেন্ট মেথড ভিত্তিক বিক্রয় -->
                <div class="bg-slate-50/60 rounded-2xl border border-slate-200/60 p-5">
                    <h3 class="font-bold text-slate-800 text-sm mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-credit-card text-blue-600"></i>
                        {{ __('Payment Ratio') }}
                    </h3>
                    <div class="space-y-3 text-xs">
                        @forelse($paymentBreakdown as $pay)
                            <div class="flex items-center justify-between p-3.5 bg-white rounded-2xl border border-slate-200/60 shadow-2xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 font-bold flex items-center justify-center text-xs uppercase">
                                        <i class="fa-solid fa-wallet"></i>
                                    </span>
                                    <span class="font-bold uppercase text-slate-800">{{ $pay->payment_type }}</span>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-slate-900">৳ {{ number_format($pay->total_amount, 2) }}</p>
                                    <span class="text-[11px] text-slate-400">{{ $pay->count }} টি লেনদেন</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-center py-6 text-slate-400">{{ __('No records found.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
