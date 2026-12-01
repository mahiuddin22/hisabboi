@extends('layouts.app')

@section('title', __('Halakhata Dashboard'))
@section('header_title', __('Halakhata & Event Management Dashboard'))

@section('content')
<div class="space-y-6">
    <!-- শীর্ষ সারাংশ কার্ডসমূহ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-amber-500 to-orange-600 rounded-3xl p-5 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-100">{{ __('Total Due (All Customers)') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center">
                    <i class="fa-solid fa-book-open text-lg"></i>
                </div>
            </div>
            <h3 class="text-2xl sm:text-3xl font-extrabold mt-2">৳ {{ number_format($totalDue, 2) }}</h3>
            <p class="text-xs text-amber-100 mt-1">{{ __('Due Customers') }}: <span class="font-bold text-white">{{ $dueCustomersCount }}</span></p>
        </div>

        <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-3xl p-5 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-100">{{ __('Collected in Halakhata') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center">
                    <i class="fa-solid fa-hand-holding-dollar text-lg"></i>
                </div>
            </div>
            <h3 class="text-2xl sm:text-3xl font-extrabold mt-2">৳ {{ number_format($totalCollected, 2) }}</h3>
            <p class="text-xs text-emerald-100 mt-1">{{ __('All-Time Collected') }}: <span class="font-bold text-white">৳ {{ number_format($allTimeCollected, 2) }}</span></p>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Collection Rate') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i class="fa-solid fa-percent text-lg"></i>
                </div>
            </div>
            <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 mt-2">{{ $collectionRate }}%</h3>
            <div class="w-full bg-slate-100 h-2 rounded-full mt-2 overflow-hidden">
                <div class="bg-sky-500 h-full rounded-full" style="width: {{ min(100, $collectionRate) }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Active / Upcoming Events') }}</span>
                <div class="w-10 h-10 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i class="fa-solid fa-calendar-check text-lg"></i>
                </div>
            </div>
            <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 mt-2">{{ $activeEventsCount }}</h3>
            <div class="mt-2 flex items-center gap-3 text-xs text-slate-500">
                <span><i class="fa-solid fa-comment-sms text-emerald-500"></i> {{ $commStats['sms'] }}</span>
                <span><i class="fa-solid fa-envelope text-sky-500"></i> {{ $commStats['email'] }}</span>
                <span><i class="fa-solid fa-phone text-amber-500"></i> {{ $commStats['call'] }}</span>
            </div>
        </div>
    </div>

    <!-- দ্রুত অ্যাকশন বাটন -->
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('halakhata.events') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> {{ __('New Halakhata Event') }}
        </a>
        <a href="{{ route('halakhata.ledger') }}" class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-2">
            <i class="fa-solid fa-money-bill-wave"></i> {{ __('Collect Payment (Ledger)') }}
        </a>
        <a href="{{ route('halakhata.communication') }}" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-2">
            <i class="fa-solid fa-paper-plane"></i> {{ __('Send SMS / Email') }}
        </a>
        <a href="{{ route('halakhata.reports') }}" class="px-4 py-2.5 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition flex items-center gap-2">
            <i class="fa-solid fa-file-export"></i> {{ __('Reports & Export') }}
        </a>
    </div>

    <!-- গ্রাফ ও সাম্প্রতিক ইভেন্ট -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-slate-800">{{ __('Last 14 Days Due Collection') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('Daily collected amount') }}</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="halakhataCollectionChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800">{{ __('Halakhata Events') }}</h3>
                <a href="{{ route('halakhata.events') }}" class="text-xs text-emerald-600 font-bold hover:underline">{{ __('View All') }}</a>
            </div>
            <div class="space-y-3">
                @forelse($events as $event)
                    <a href="{{ route('halakhata.events.show', $event) }}" class="block p-3.5 rounded-2xl border border-slate-100 hover:border-emerald-200 hover:bg-emerald-50/30 transition">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm text-slate-800 truncate">{{ $event->name }}</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase
                                {{ $event->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($event->status === 'upcoming' ? 'bg-amber-100 text-amber-700' : ($event->status === 'completed' ? 'bg-sky-100 text-sky-700' : 'bg-rose-100 text-rose-700')) }}">
                                {{ $event->status }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-slate-500 mt-1.5">
                            <span><i class="fa-regular fa-calendar mr-1"></i>{{ $event->event_date->format('d M, Y') }}</span>
                            <span class="font-semibold text-emerald-700">আদায়: ৳{{ number_format($event->collected_sum ?? 0, 0) }}</span>
                        </div>
                    </a>
                @empty
                    <p class="text-xs text-slate-500 text-center py-8">এখনো কোনো হালখাতা ইভেন্ট তৈরি করা হয়নি।</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- টপ ১০ বাকিদার ও সাম্প্রতিক লেনদেন -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800">টপ ১০ বাকিদার গ্রাহক</h3>
                <a href="{{ route('halakhata.ledger', ['status' => 'due']) }}" class="text-xs text-amber-600 font-bold hover:underline">সব দেখুন</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="py-2">গ্রাহক</th>
                            <th class="py-2">ফোন</th>
                            <th class="py-2 text-right">বাকি</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topDueCustomers as $cust)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 font-semibold text-slate-800">{{ $cust->name }}</td>
                                <td class="py-2.5 text-xs text-slate-500">{{ $cust->phone }}</td>
                                <td class="py-2.5 text-right font-bold text-rose-600">৳ {{ number_format($cust->total_due, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-xs text-slate-400">কোনো বাকিদার গ্রাহক নেই।</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800">সাম্প্রতিক আদায় (লেনদেন)</h3>
                <a href="{{ route('halakhata.reports') }}" class="text-xs text-emerald-600 font-bold hover:underline">রিপোর্ট দেখুন</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="py-2">গ্রাহক</th>
                            <th class="py-2">মাধ্যম</th>
                            <th class="py-2">তারিখ</th>
                            <th class="py-2 text-right">পরিমাণ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentPayments as $pay)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 font-semibold text-slate-800">{{ $pay->customer?->name ?? 'N/A' }}</td>
                                <td class="py-2.5 text-xs uppercase font-bold text-slate-500">{{ $pay->payment_method }}</td>
                                <td class="py-2.5 text-xs text-slate-500">{{ $pay->payment_date?->format('d M, Y') }}</td>
                                <td class="py-2.5 text-right font-bold text-emerald-600">৳ {{ number_format($pay->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-xs text-slate-400">কোনো লেনদেন পাওয়া যায়নি।</td>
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
        const ctx = document.getElementById('halakhataCollectionChart');
        if (!ctx) return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'আদায় (টাকা)',
                    data: @json($chartValues),
                    backgroundColor: 'rgba(16, 185, 129, 0.75)',
                    borderColor: '#059669',
                    borderWidth: 1,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    });
</script>
@endpush
