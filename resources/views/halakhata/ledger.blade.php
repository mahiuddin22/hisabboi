@extends('layouts.app')

@section('title', __('Due Ledger'))
@section('header_title', __('Due Ledger & Payment Collection'))

@section('content')
<div x-data="{ payModal: false, importModal: false, selectedCustomer: {} }" class="space-y-6">

    @if(session('receipt_payment_id'))
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex items-center justify-between">
            <span class="text-xs font-bold text-emerald-800"><i class="fa-solid fa-circle-check mr-1"></i> {{ __('Payment Receipt') }}!</span>
            <a href="{{ route('halakhata.ledger.receipt', session('receipt_payment_id')) }}" target="_blank" class="px-4 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">
                <i class="fa-solid fa-print mr-1"></i> {{ __('Print Receipt') }}
            </a>
        </div>
    @endif

    <!-- সারাংশ কার্ড -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">{{ __('Total Remaining Due') }}</span>
            <h3 class="text-xl font-extrabold text-rose-600 mt-1">৳ {{ number_format($summary['total_due'], 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">{{ __('Total Collected') }}</span>
            <h3 class="text-xl font-extrabold text-emerald-600 mt-1">৳ {{ number_format($summary['total_collected'], 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">{{ __('Has Due') }}</span>
            <h3 class="text-xl font-extrabold text-amber-600 mt-1">{{ $summary['due_count'] }}</h3>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">{{ __('Fully Paid') }}</span>
            <h3 class="text-xl font-extrabold text-sky-600 mt-1">{{ $summary['paid_count'] }}</h3>
        </div>
    </div>

    <!-- সার্চ, ফিল্টার ও CSV ইমপোর্ট -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <form method="GET" action="{{ route('halakhata.ledger') }}" class="flex flex-wrap items-center gap-2 flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="গ্রাহকের নাম, ফোন বা ইমেইল..." class="rounded-xl border border-slate-200 px-3 py-2 text-xs w-full sm:w-52">
            <select name="status" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold bg-white">
                <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>সকল গ্রাহক</option>
                <option value="due" {{ $filter === 'due' ? 'selected' : '' }}>বাকি আছে</option>
                <option value="partial" {{ $filter === 'partial' ? 'selected' : '' }}>আংশিক পরিশোধ</option>
                <option value="paid" {{ $filter === 'paid' ? 'selected' : '' }}>সম্পূর্ণ পরিশোধ</option>
            </select>
            <select name="event_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold bg-white">
                <option value="">সব ইভেন্ট</option>
                @foreach($events as $ev)
                    <option value="{{ $ev->id }}" {{ request('event_id') == $ev->id ? 'selected' : '' }}>{{ $ev->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold whitespace-nowrap">ফিল্টার</button>
        </form>
        <button @click="importModal = true" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold flex items-center justify-center gap-2 whitespace-nowrap shrink-0 self-start xl:self-auto">
            <i class="fa-solid fa-file-csv"></i> বাল্ক CSV ইমপোর্ট
        </button>
    </div>

    <!-- লেজার টেবিল -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-slate-500 border-b border-slate-100">
                <tr>
                    <th class="py-3">গ্রাহক</th>
                    <th class="py-3">ফোন / ইমেইল</th>
                    <th class="py-3 text-right">মোট পরিশোধ</th>
                    <th class="py-3 text-right">অবশিষ্ট বাকি</th>
                    <th class="py-3">শেষ লেনদেন</th>
                    <th class="py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($customers as $cust)
                    @php $lastPay = $cust->payments->first(); @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3">
                            <a href="{{ route('customers.show', $cust) }}" class="font-bold text-slate-800 hover:text-emerald-600">{{ $cust->name }}</a>
                        </td>
                        <td class="py-3 text-xs text-slate-500">
                            <div>{{ $cust->phone }}</div>
                            @if($cust->email) <div class="text-slate-400">{{ $cust->email }}</div> @endif
                        </td>
                        <td class="py-3 text-right font-semibold text-emerald-600">৳ {{ number_format($cust->total_paid_sum ?? 0, 2) }}</td>
                        <td class="py-3 text-right font-extrabold {{ $cust->total_due > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            ৳ {{ number_format($cust->total_due, 2) }}
                        </td>
                        <td class="py-3 text-xs text-slate-500">
                            @if($lastPay)
                                <span>{{ $lastPay->payment_date?->format('d M, Y') }} (৳{{ number_format($lastPay->amount, 0) }})</span>
                                <a href="{{ route('halakhata.ledger.receipt', $lastPay) }}" target="_blank" class="ml-1 text-sky-600 hover:underline" title="রসিদ"><i class="fa-solid fa-receipt"></i></a>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 text-right space-x-1">
                            @if($cust->phone && $cust->phone !== 'N/A')
                                <a href="tel:{{ $cust->phone }}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-600 text-xs font-bold" title="কল করুন">
                                    <i class="fa-solid fa-phone"></i>
                                </a>
                            @endif
                            <button type="button"
                                    @click="selectedCustomer = { id: {{ $cust->id }}, name: @js($cust->name), due: {{ (float) $cust->total_due }} }; payModal = true"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                                <i class="fa-solid fa-hand-holding-dollar"></i> পেমেন্ট নিন
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-slate-400">কোনো গ্রাহক পাওয়া যায়নি।</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $customers->links() }}</div>
    </div>

    <!-- পেমেন্ট সংগ্রহ মডাল -->
    <div x-show="payModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="payModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-extrabold text-slate-800">পেমেন্ট রেকর্ড — <span x-text="selectedCustomer.name" class="text-emerald-600"></span></h3>
                <button @click="payModal = false" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('halakhata.ledger.collect') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="customer_id" x-model="selectedCustomer.id">
                <div class="bg-amber-50 text-amber-800 text-xs font-bold p-3 rounded-xl flex justify-between">
                    <span>বর্তমান বাকি:</span>
                    <span>৳ <span x-text="selectedCustomer.due"></span></span>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">হালখাতা ইভেন্ট (ঐচ্ছিক)</label>
                    <select name="halakhata_event_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">সাধারণ বাকি আদায়</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->name }} ({{ $ev->event_date->format('d M') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">পরিমাণ (টাকা) *</label>
                        <input type="number" step="0.01" min="1" name="amount" x-model="selectedCustomer.due" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">তারিখ *</label>
                        <input type="date" name="payment_date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">মাধ্যম *</label>
                        <select name="payment_method" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="cash">নগদ (Cash)</option>
                            <option value="bkash">বিকাশ (bKash)</option>
                            <option value="nagad">নগদ (Nagad)</option>
                            <option value="rocket">রকেট (Rocket)</option>
                            <option value="bank">ব্যাংক</option>
                            <option value="card">কার্ড</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ট্রানজেকশন আইডি</label>
                        <input type="text" name="transaction_id" placeholder="ঐচ্ছিক" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">নোট</label>
                    <input type="text" name="note" placeholder="আংশিক / সম্পূর্ণ পরিশোধ..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="payModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold">বাতিল</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">জমা দিন ও রসিদ নিন</button>
                </div>
            </form>
        </div>
    </div>

    <!-- বাল্ক CSV ইমপোর্ট মডাল -->
    <div x-show="importModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="importModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-extrabold text-slate-800">পুরোনো খাতা থেকে CSV ইমপোর্ট</h3>
                <button @click="importModal = false" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <p class="text-xs text-slate-500">CSV ফরম্যাট (হেডারসহ): <code class="bg-slate-100 px-1.5 py-0.5 rounded">name, phone, email, due, address</code></p>
            <form method="POST" action="{{ route('halakhata.ledger.import') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">CSV ফাইল নির্বাচন করুন *</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs border border-slate-200 rounded-xl p-2">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইভেন্টে যুক্ত করুন (ঐচ্ছিক)</label>
                    <select name="halakhata_event_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">শুধু লেজারে যুক্ত করুন</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="importModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold">বাতিল</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 text-white text-xs font-bold">ইমপোর্ট করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
