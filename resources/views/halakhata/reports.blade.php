@extends('layouts.app')

@section('title', __('Halakhata Reports & Analytics'))
@section('header_title', __('Halakhata Collection & Due Report'))

@section('content')
<div class="space-y-6">
    <!-- ফিল্টার ও এক্সপোর্ট -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col 2xl:flex-row 2xl:items-center justify-between gap-4 no-print">
        <form method="GET" action="{{ route('halakhata.reports') }}" class="flex flex-wrap items-center gap-2">
            <select name="event_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold bg-white">
                <option value="">সব ইভেন্ট</option>
                @foreach($events as $ev)
                    <option value="{{ $ev->id }}" {{ request('event_id') == $ev->id ? 'selected' : '' }}>{{ $ev->name }}</option>
                @endforeach
            </select>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
            <select name="payment_method" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold bg-white">
                <option value="">সব মাধ্যম</option>
                <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                <option value="bkash" {{ request('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                <option value="nagad" {{ request('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                <option value="rocket" {{ request('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                <option value="bank" {{ request('payment_method') === 'bank' ? 'selected' : '' }}>Bank</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold whitespace-nowrap">রিপোর্ট দেখুন</button>
        </form>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('halakhata.reports.export', request()->query()) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold whitespace-nowrap inline-flex items-center gap-1.5">
                <i class="fa-solid fa-file-csv"></i> CSV / Excel এক্সপোর্ট
            </a>
            <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold whitespace-nowrap inline-flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i> প্রিন্ট / PDF
            </button>
        </div>
    </div>

    <!-- সারাংশ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80">
            <span class="text-xs text-slate-500">ফিল্টারকৃত মোট আদায়</span>
            <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">৳ {{ number_format($totalCollected, 2) }}</h3>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80">
            <span class="text-xs text-slate-500">বর্তমান মোট অবশিষ্ট বাকি</span>
            <h3 class="text-2xl font-extrabold text-rose-600 mt-1">৳ {{ number_format($totalRemainingDue, 2) }}</h3>
        </div>
    </div>

    <!-- রিপোর্ট টেবিল -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-slate-500 border-b border-slate-100">
                <tr>
                    <th class="py-2.5">তারিখ</th>
                    <th class="py-2.5">গ্রাহক</th>
                    <th class="py-2.5">ইভেন্ট</th>
                    <th class="py-2.5">মাধ্যম</th>
                    <th class="py-2.5">নোট</th>
                    <th class="py-2.5 text-right">পরিমাণ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($payments as $pay)
                    <tr>
                        <td class="py-2.5 text-xs text-slate-500">{{ $pay->payment_date?->format('d M, Y') }}</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $pay->customer?->name }}</td>
                        <td class="py-2.5 text-xs text-slate-600">{{ $pay->halakhataEvent?->name ?? 'সাধারণ আদায়' }}</td>
                        <td class="py-2.5 text-xs uppercase font-bold">{{ $pay->payment_method }}</td>
                        <td class="py-2.5 text-xs text-slate-500">{{ $pay->note ?? '-' }}</td>
                        <td class="py-2.5 text-right font-extrabold text-emerald-600">৳ {{ number_format($pay->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-slate-400">কোনো তথ্য পাওয়া যায়নি।</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4 no-print">{{ $payments->links() }}</div>
    </div>
</div>
@endsection
