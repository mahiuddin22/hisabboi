@extends('layouts.app')

@section('title', __('Dashboard'))
@section('header_title', __('Dashboard') . ' - ' . __('Overview'))

@section('content')
<div class="space-y-6">

    <!-- সাবস্ক্রিপশন ওয়ার্নিং (যদি ৫ দিনের কম বাকি থাকে) -->
    @if($daysLeft <= 5)
        <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm border border-amber-200">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-clock text-amber-500 text-2xl"></i>
                <div>
                    <h4 class="font-bold text-amber-800 text-sm">{{ __('Your subscription expires in only :days days!', ['days' => $daysLeft]) }}</h4>
                    <p class="text-xs text-amber-700">{{ __('Renew package now to enjoy uninterrupted service.') }}</p>
                </div>
            </div>
            <a href="{{ route('subscription.index') }}" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shrink-0 text-center transition-colors shadow-sm">
                {{ __('Renew Package') }}
            </a>
        </div>
    @endif

    <!-- প্রধান মেট্রিক্স কার্ডসমূহ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- আজকের বিক্রি -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __("Today's Sales") }}</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">৳ {{ number_format($todaySales, 2) }}</h3>
                    <p class="text-xs text-emerald-600 mt-1 font-medium flex items-center gap-1">
                        <i class="fa-solid fa-bag-shopping"></i>{{ $todaySalesCount }} {{ __('orders sale') }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
            </div>
        </div>

        <!-- আজকের ক্যাশ জমা (ক্যাশ ড্রয়ার) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __("Today's Net Cash") }}</p>
                    <h3 class="text-2xl font-bold {{ $todayNetCash >= 0 ? 'text-blue-600' : 'text-rose-600' }} mt-1">
                        ৳ {{ number_format($todayNetCash, 2) }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('Cash collected') }}: ৳{{ number_format($todayCashCollected + $todayDueCollected, 0) }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>
        </div>

        <!-- আজকের খরচ -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __("Today's Expense") }}</p>
                    <h3 class="text-2xl font-bold text-rose-600 mt-1">৳ {{ number_format($todayExpense, 2) }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('This month expense') }}: ৳{{ number_format($monthExpense, 0) }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-arrow-trend-down"></i>
                </div>
            </div>
        </div>

        <!-- বাকি খাতার মোট বাকি (গ্রাহকদের কাছে পাওনা) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __("Customer Due") }}</p>
                    <h3 class="text-2xl font-bold text-amber-600 mt-1">৳ {{ number_format($totalCustomerDue, 2) }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('Supplier payable') }}: ৳{{ number_format($totalSupplierPayable, 0) }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-book-bookmark"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- কুইক অ্যাকশন ব্যানার -->
    <div class="bg-gradient-to-r from-emerald-600 via-teal-600 to-teal-700 rounded-2xl p-5 text-white shadow-md">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base sm:text-lg font-bold flex items-center gap-2">
                    <i class="fa-solid fa-bolt-lightning text-yellow-300"></i>
                    {{ __("Quick Actions") }}
                </h3>
                <p class="text-xs text-emerald-100">{{ __("Quickly manage your store's daily activities") }}</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('pos.index') }}" class="px-4 py-2 bg-white text-emerald-800 hover:bg-emerald-50 rounded-xl text-xs font-bold shadow transition-all flex items-center gap-2">
                    <i class="fa-solid fa-cash-register"></i>{{ __("New Bill (POS)") }}
                </a>
                <a href="{{ route('products.create') }}" class="px-3.5 py-2 bg-emerald-800/60 hover:bg-emerald-800 text-white rounded-xl text-xs font-semibold border border-emerald-400/30 transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-plus"></i>{{ __("Add Product") }}
                </a>
                <a href="{{ route('customers.index', ['due_only' => 1]) }}" class="px-3.5 py-2 bg-emerald-800/60 hover:bg-emerald-800 text-white rounded-xl text-xs font-semibold border border-emerald-400/30 transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-hand-holding-dollar"></i>{{ __("Collect Due") }}
                </a>
                <a href="{{ route('expenses.index') }}" class="px-3.5 py-2 bg-emerald-800/60 hover:bg-emerald-800 text-white rounded-xl text-xs font-semibold border border-emerald-400/30 transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-receipt"></i>{{ __("Add Expense") }}
                </a>
            </div>
        </div>
    </div>

    <!-- মোবাইল অ্যাপ (APK) ডাউনলোড সেকশন -->
    @if(!empty($mobileApp['is_active']) && !empty($hasApk))
        @php
            $apkSizeMb = !empty($mobileApp['apk_size']) ? number_format(((float) $mobileApp['apk_size']) / 1048576, 1) . ' MB' : null;
        @endphp
        <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 rounded-2xl p-5 text-white shadow-md border border-slate-700/60">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-400 flex items-center justify-center text-2xl shrink-0">
                        <i class="fa-brands fa-android"></i>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-white">{{ $mobileApp['app_name'] }}</h3>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-bold">
                                v{{ $mobileApp['version'] }}
                            </span>
                            @if($apkSizeMb)
                                <span class="px-2 py-0.5 rounded-full bg-slate-700 text-slate-300 text-[10px] font-semibold">
                                    {{ $apkSizeMb }}
                                </span>
                            @endif
                            @if(!empty($mobileApp['min_android']))
                                <span class="text-[11px] text-slate-400">
                                    <i class="fa-solid fa-mobile-screen mr-1"></i>{{ $mobileApp['min_android'] }}
                                </span>
                            @endif
                        </div>
                        @if(!empty($mobileApp['release_notes']))
                            <p class="text-xs text-slate-300 mt-1 max-w-2xl leading-relaxed">{{ $mobileApp['release_notes'] }}</p>
                        @endif
                    </div>
                </div>

                <a href="{{ route('mobile-app.download') }}"
                   class="w-full md:w-auto px-5 py-2.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold rounded-xl text-xs shadow-lg shadow-emerald-500/20 transition-all flex items-center justify-center gap-2 shrink-0">
                    <i class="fa-solid fa-download"></i>
                    <span>{{ __('Download Android App (APK)') }}</span>
                </a>
            </div>
        </div>
    @endif

    <!-- ইন্টারঅ্যাক্টিভ গ্রাফ ও চার্ট সেকশন (Interactive Visual Graphs) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- বিগত ৭ দিনের সেলস ট্রেন্ড চার্ট (Line/Bar Chart) -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-chart-line text-emerald-600"></i>
                        {{ __('Sales Trend (Last 7 Days)') }}
                    </h3>
                    <p class="text-[11px] text-slate-400">{{ __('Daily sales graphical trend line') }}</p>
                </div>
                <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">
                    {{ __('Weekly Overview') }}
                </span>
            </div>
            
            <div class="h-64 relative">
                <canvas id="weeklySalesChart"></canvas>
            </div>
        </div>

        <!-- পেমেন্ট মেথড ডোনাট চার্ট (Payment Ratio Chart) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-blue-600"></i>
                        {{ __('Payment Ratio') }}
                    </h3>
                    <span class="text-xs text-slate-400 font-medium">{{ __('Current Month') }}</span>
                </div>
                
                <div class="h-48 relative flex items-center justify-center">
                    <canvas id="paymentPieChart"></canvas>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 text-[11px] pt-3 border-t border-slate-100 text-slate-600">
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>{{ __('Cash') }}: ৳{{ number_format($paymentRatios['cash'] ?? 0, 0) }}</div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-pink-500"></span>{{ __('bKash') }}: ৳{{ number_format($paymentRatios['bkash'] ?? 0, 0) }}</div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>{{ __('Due') }}: ৳{{ number_format($paymentRatios['due'] ?? 0, 0) }}</div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>{{ __('Other') }}: ৳{{ number_format(($paymentRatios['nagad'] ?? 0) + ($paymentRatios['bank'] ?? 0), 0) }}</div>
            </div>
        </div>

    </div>

    <!-- লো স্টক অ্যালার্ট সেকশন (যদি কোনো পণ্য ফুরিয়ে আসে) -->
    @if($lowStockCount > 0)
        <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2 text-rose-700">
                    <i class="fa-solid fa-triangle-exclamation text-lg animate-bounce"></i>
                    <h3 class="font-bold text-sm">{{ __('Low-Stock Warning! (:count items are running out)', ['count' => $lowStockCount]) }}</h3>
                </div>
                <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="text-xs font-bold text-rose-600 hover:underline">
                    {{ __('View All') }} &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($lowStockProducts as $lp)
                    <div class="p-3 bg-rose-50/70 border border-rose-100 rounded-xl flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-slate-800">{{ $lp->name }}</p>
                            <p class="text-slate-400 font-mono text-[11px]">{{ $lp->barcode }}</p>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-2 py-0.5 bg-rose-600 text-white font-bold rounded-lg text-[11px]">
                                {{ __('Remaining') }}: {{ $lp->stock_quantity }} {{ $lp->unit }}
                            </span>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ __('Alert') }}: {{ $lp->alert_quantity }} {{ $lp->unit }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- মেয়াদোত্তীর্ণ ও মেয়াদ শেষের কাছাকাছি পণ্যের সতর্কতা -->
    @if(($expiringAlertCount ?? 0) > 0)
        <div class="bg-white rounded-2xl border border-amber-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2 text-amber-700">
                    <i class="fa-solid fa-hourglass-half text-lg animate-pulse"></i>
                    <h3 class="font-bold text-sm">
                        {{ __('Expiry Warning! (:count items expiring soon or expired)', ['count' => $expiringAlertCount]) }}
                    </h3>
                </div>
                <a href="{{ route('products.index', ['expiry_status' => 'expiring_or_expired']) }}" class="text-xs font-bold text-amber-700 hover:underline">
                    {{ __('View All') }} &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($expiringProducts as $ep)
                    <div class="p-3 {{ $ep->isExpired() ? 'bg-rose-50/70 border-rose-200' : 'bg-amber-50/70 border-amber-100' }} border rounded-xl flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-slate-800">{{ $ep->name }}</p>
                            <p class="text-slate-400 font-mono text-[11px]">{{ $ep->barcode }}</p>
                        </div>
                        <div class="text-right">
                            @if($ep->isExpired())
                                <span class="inline-block px-2 py-0.5 bg-rose-600 text-white font-bold rounded-lg text-[11px]">
                                    {{ __('Expired') }}
                                </span>
                            @else
                                <span class="inline-block px-2 py-0.5 bg-amber-600 text-white font-bold rounded-lg text-[11px]">
                                    {{ $ep->days_to_expiry }} {{ __('Days Left') }}
                                </span>
                            @endif
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ __('Expiry Date') }}: {{ $ep->expiry_date->format('d M, Y') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- লাভ-ক্ষতি ও সাম্প্রতিক বিক্রয় -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- চলতি মাসের আর্থিক সারাংশ -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-slate-800 text-base mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-chart-pie text-emerald-600"></i>
                    {{ __("Monthly Summary") }}
                </h3>

                <div class="space-y-3 text-sm">
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-600">{{ __('Total Sales (Revenue):') }}</span>
                        <span class="font-bold text-slate-800">৳ {{ number_format($monthSales, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-600">{{ __('Total Shop Expense:') }}</span>
                        <span class="font-bold text-rose-600">- ৳ {{ number_format($monthExpense, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-2.5 bg-emerald-50 px-3 rounded-xl mt-3 border border-emerald-100">
                        <span class="font-bold text-emerald-900">{{ __('Estimated Net Profit:') }}</span>
                        <span class="font-bold text-emerald-700 text-base">৳ {{ number_format($monthNetProfit, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100">
                <a href="{{ route('reports.index') }}" class="w-full py-2.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold text-center block transition-colors">
                    {{ __('View Detailed Report') }} &rarr;
                </a>
            </div>
        </div>

        <!-- সাম্প্রতিক বিক্রয় তালিকা (Recent Invoices) -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-blue-600"></i>
                    {{ __("Recent Invoices") }}
                </h3>
                <a href="{{ route('sales.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                    {{ __('All Invoices') }} &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase font-bold">
                        <tr>
                            <th class="py-2.5 px-3">{{ __('Invoice No') }}</th>
                            <th class="py-2.5 px-3">{{ __('Customer') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Total Amount') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Paid') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Due') }}</th>
                            <th class="py-2.5 px-3 text-center">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentSales as $sale)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-3 font-bold text-slate-800">
                                    <a href="{{ route('sales.show', $sale->id) }}" class="text-emerald-600 hover:underline">
                                        {{ $sale->invoice_no }}
                                    </a>
                                </td>
                                <td class="py-3 px-3 text-slate-700">
                                    {{ $sale->customer->name ?? __('Walk-in Customer') }}
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-slate-900">
                                    ৳ {{ number_format($sale->grand_total, 2) }}
                                </td>
                                <td class="py-3 px-3 text-right text-emerald-600 font-semibold">
                                    ৳ {{ number_format($sale->paid_amount, 2) }}
                                </td>
                                <td class="py-3 px-3 text-right font-bold {{ $sale->due_amount > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                                    ৳ {{ number_format($sale->due_amount, 2) }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" title="{{ __('Thermal Receipt') }}" class="p-1.5 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-6 text-slate-400">{{ __('No sales records found yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ১. বিগত ৭ দিনের বিক্রয় চার্ট (Sales Trend Line Chart)
    const ctxSales = document.getElementById('weeklySalesChart');
    if (ctxSales) {
        new Chart(ctxSales, {
            type: 'line',
            data: {
                labels: @json($chartDates),
                datasets: [{
                    label: '{{ __("Today\'s Sales") }} (৳)',
                    data: @json($chartSales),
                    borderColor: '#059669',
                    backgroundColor: 'rgba(5, 150, 105, 0.08)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#059669',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '৳ ' + context.parsed.y.toLocaleString('en-US');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            font: { size: 10 },
                            callback: function(value) { return '৳' + value; }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }

    // ২. পেমেন্ট মেথড ডোনাট চার্ট (Payment Ratio Doughnut Chart)
    const ctxPie = document.getElementById('paymentPieChart');
    if (ctxPie) {
        const paymentData = @json($paymentRatios);
        const labels = Object.keys(paymentData).map(k => k.toUpperCase());
        const values = Object.values(paymentData);

        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: labels.length ? labels : ['{{ __("Cash") }}'],
                datasets: [{
                    data: values.length ? values : [1],
                    backgroundColor: ['#10b981', '#ec4899', '#f59e0b', '#3b82f6', '#8b5cf6'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>
@endpush
