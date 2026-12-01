@extends('layouts.app')

@section('title', $event->name)
@section('header_title', __('Halakhata Event Details'))

@section('content')
<div x-data="{ addCustomerModal: false }" class="space-y-6">
    <!-- ইভেন্ট ব্যানার -->
    <div class="bg-gradient-to-r from-emerald-600 to-teal-700 rounded-3xl p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold uppercase text-emerald-100">
                <span>{{ $event->event_date->format('d M, Y') }}</span>
                <span>•</span>
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-white">{{ strtoupper($event->status) }}</span>
            </div>
            <h2 class="text-2xl font-extrabold mt-1">{{ $event->name }}</h2>
            @if($event->description)
                <p class="text-xs text-emerald-100 mt-1">{{ $event->description }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <button @click="addCustomerModal = true" class="px-4 py-2.5 rounded-xl bg-white text-emerald-800 text-xs font-extrabold shadow-sm">
                <i class="fa-solid fa-user-plus mr-1"></i> গ্রাহক যুক্ত করুন
            </button>
            <a href="{{ route('halakhata.events') }}" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold">
                <i class="fa-solid fa-arrow-left mr-1"></i> সব ইভেন্ট
            </a>
        </div>
    </div>

    <!-- সামারি কার্ড -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">মোট গ্রাহক</span>
            <h3 class="text-xl font-extrabold text-slate-800 mt-1">{{ $event->eventCustomers->count() }} জন</h3>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">প্রাথমিক বাকি</span>
            <h3 class="text-xl font-extrabold text-amber-600 mt-1">৳ {{ number_format($totalInitialDue, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">মোট আদায়</span>
            <h3 class="text-xl font-extrabold text-emerald-600 mt-1">৳ {{ number_format($totalCollected, 2) }}</h3>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-xs text-slate-500">পরিশোধের হার</span>
            <h3 class="text-xl font-extrabold text-sky-600 mt-1">{{ $collectionRate }}%</h3>
        </div>
    </div>

    <!-- ইভেন্ট গ্রাহক তালিকা -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
        <h3 class="font-bold text-slate-800 mb-4">ইভেন্টের গ্রাহক ও বাকি তালিকা</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5">গ্রাহক</th>
                        <th class="py-2.5">ফোন</th>
                        <th class="py-2.5 text-right">প্রাথমিক বাকি</th>
                        <th class="py-2.5 text-right">ইভেন্টে আদায়</th>
                        <th class="py-2.5 text-right">বর্তমান বাকি</th>
                        <th class="py-2.5 text-center">স্ট্যাটাস</th>
                        <th class="py-2.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($event->eventCustomers as $ec)
                        <tr>
                            <td class="py-3 font-bold text-slate-800">{{ $ec->customer?->name }}</td>
                            <td class="py-3 text-xs text-slate-500">{{ $ec->customer?->phone }}</td>
                            <td class="py-3 text-right">৳ {{ number_format($ec->initial_due, 2) }}</td>
                            <td class="py-3 text-right font-bold text-emerald-600">৳ {{ number_format($ec->paid_amount, 2) }}</td>
                            <td class="py-3 text-right font-bold text-rose-600">৳ {{ number_format($ec->customer?->total_due ?? 0, 2) }}</td>
                            <td class="py-3 text-center">
                                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase bg-slate-100 text-slate-700">
                                    {{ $ec->invitation_status }}
                                </span>
                            </td>
                            <td class="py-3 text-right">
                                <a href="{{ route('halakhata.ledger', ['search' => $ec->customer?->phone]) }}" class="text-xs font-bold text-emerald-600 hover:underline">পেমেন্ট নিন</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-400">এই ইভেন্টে এখনো কোনো গ্রাহক যুক্ত করা হয়নি।</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- গ্রাহক যুক্ত মডাল -->
    <div x-show="addCustomerModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="addCustomerModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-extrabold text-slate-800">ইভেন্টে গ্রাহক যুক্ত করুন</h3>
                <button @click="addCustomerModal = false" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('halakhata.events.attach', $event) }}" class="space-y-4">
                @csrf
                <div class="max-h-64 overflow-y-auto space-y-2 border border-slate-100 rounded-2xl p-3">
                    @forelse($availableCustomers as $cust)
                        <label class="flex items-center justify-between p-2 rounded-xl hover:bg-slate-50 cursor-pointer text-xs">
                            <span class="flex items-center gap-2">
                                <input type="checkbox" name="customer_ids[]" value="{{ $cust->id }}" class="rounded text-emerald-600">
                                <span class="font-bold text-slate-800">{{ $cust->name }}</span>
                                <span class="text-slate-400">({{ $cust->phone }})</span>
                            </span>
                            <span class="font-bold text-rose-600">৳{{ number_format($cust->total_due, 0) }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-4">যুক্ত করার মতো আর কোনো বাকিদার গ্রাহক নেই।</p>
                    @endforelse
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addCustomerModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold">বাতিল</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">যুক্ত করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
