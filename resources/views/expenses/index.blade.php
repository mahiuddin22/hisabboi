@extends('layouts.app')

@section('title', __('Daily Expenses'))
@section('header_title', __('Shop Daily Income & Expense'))

@section('content')
<div x-data="{ catModal: false }" class="space-y-6">

    <!-- খরচের মেট্রিক্স কার্ড -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __("Today's Expense") }}</p>
                <h3 class="text-2xl font-extrabold text-rose-600 mt-1">৳ {{ number_format($todayExpense, 2) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl shadow-2xs">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('This Month Expense') }}</p>
                <h3 class="text-2xl font-extrabold text-slate-900 mt-1">৳ {{ number_format($monthExpense, 2) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl shadow-2xs">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
        </div>

        <div class="bg-gradient-to-r from-rose-500 to-red-600 p-5 rounded-3xl text-white shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-rose-100 uppercase tracking-wider">{{ __('Filtered Total Expense') }}</p>
                <h3 class="text-2xl font-extrabold mt-1">৳ {{ number_format($filteredTotal ?? $monthExpense, 2) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-white/20 text-white flex items-center justify-center text-xl">
                <i class="fa-solid fa-money-bill-transfer"></i>
            </div>
        </div>
    </div>

    <!-- খরচের এন্ট্রি ও তালিকা -->
    <div class="grid grid-cols-1 {{ auth()->user()->hasPermission('expenses.create') ? 'lg:grid-cols-3' : '' }} gap-6">
        
        @if(auth()->user()->hasPermission('expenses.create'))
        <!-- বাম পাশ: দ্রুত খরচ এন্ট্রি ফরম -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs h-fit">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-plus-circle text-rose-600"></i>
                    {{ __('New Expense') }}
                </h3>
                <button type="button" @click="catModal = true" class="text-xs text-emerald-600 hover:text-emerald-700 hover:underline font-bold">
                    {{ __('Add Expense Category') }}
                </button>
            </div>

            <form action="{{ route('expenses.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Expense Title') }} *</label>
                    <input type="text" name="title" required placeholder="{{ __('Expense Title') }}..." 
                           class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Amount') }} (৳) *</label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00" 
                           class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm font-bold text-rose-600 outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Category') }}</label>
                    <select name="expense_category_id" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-xs outline-none bg-white">
                        <option value="">{{ __('General Expense') }}</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Date') }} *</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required 
                               class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-xs outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Payment Method') }}</label>
                        <select name="payment_method" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-xs outline-none bg-white">
                            <option value="cash">{{ __('Cash') }}</option>
                            <option value="bkash">{{ __('bKash') }}</option>
                            <option value="nagad">{{ __('Nagad') }}</option>
                            <option value="bank">{{ __('Bank Transfer') }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Notes') }}</label>
                    <input type="text" name="note" placeholder="{{ __('Notes') }}..." class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-xs outline-none">
                </div>

                <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl shadow-md transition-all text-xs">
                    {{ __('Save Expense') }}
                </button>
            </form>
        </div>
        @endif

        <!-- ডান পাশ: খরচের তালিকা ও ফিল্টার -->
        <div class="{{ auth()->user()->hasPermission('expenses.create') ? 'lg:col-span-2' : 'w-full' }} space-y-4">
            
            <!-- ফিল্টার ফর্ম -->
            <div class="bg-white p-4 rounded-3xl border border-slate-200/80 shadow-xs">
                <form action="{{ route('expenses.index') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="relative sm:col-span-1">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search...') }}" 
                                   class="w-full pl-8 pr-3 py-2 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-3 text-slate-400 text-xs"></i>
                        </div>

                        <div>
                            <select name="category_id" class="w-full py-2 px-3 border border-slate-200 rounded-xl text-xs outline-none bg-white">
                                <option value="">{{ __('All Categories') }}</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button type="submit" class="flex-1 py-2 px-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-xs">
                                {{ __('Filter') }}
                            </button>
                            @if(request()->hasAny(['search', 'category_id', 'date', 'from_date', 'to_date', 'payment_method']))
                                <a href="{{ route('expenses.index') }}" class="py-2 px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors" title="{{ __('Reset') }}">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- তারিখ রেঞ্জ -->
                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs">
                        <span class="text-slate-500 font-medium">{{ __('Date') }}:</span>
                        <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-2 py-1 border border-slate-200 rounded-lg text-xs outline-none">
                        <span class="text-slate-400">-</span>
                        <input type="date" name="to_date" value="{{ request('to_date') }}" class="px-2 py-1 border border-slate-200 rounded-lg text-xs outline-none">
                        <button type="submit" class="text-emerald-700 font-bold hover:underline ml-1">{{ __('Apply') }}</button>
                    </div>
                </form>
            </div>

            <!-- খরচের টেবিল -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-800 text-sm">{{ __('Daily Expenses') }} ({{ $expenses->total() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/60">
                            <tr>
                                <th class="py-3 px-4">{{ __('Date') }}</th>
                                <th class="py-3 px-4">{{ __('Expense Title') }}</th>
                                <th class="py-3 px-4">{{ __('Category') }}</th>
                                <th class="py-3 px-4 text-center">{{ __('Method') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('Amount') }}</th>
                                <th class="py-3 px-4 text-center">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($expenses as $expense)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3 px-4 text-slate-500">{{ $expense->date->format('d M, Y') }}</td>
                                    <td class="py-3 px-4">
                                        <p class="font-bold text-slate-900">{{ $expense->title }}</p>
                                        @if($expense->note)
                                            <span class="text-[10px] text-slate-400">{{ $expense->note }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-slate-600">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-medium border border-slate-200">
                                            {{ $expense->category->name ?? __('General Expense') }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] uppercase font-bold bg-slate-100 text-slate-600">
                                            {{ $expense->payment_method ?? 'cash' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-rose-600">
                                        ৳ {{ number_format($expense->amount, 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if(auth()->user()->hasPermission('expenses.delete'))
                                            <form id="del-exp-{{ $expense->id }}" action="{{ route('expenses.destroy', $expense->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                data-title="{{ __('Do you want to delete?') }}"
                                                data-message="{{ $expense->title }} (৳ {{ number_format($expense->amount, 2) }}) {{ __('This data will be permanently deleted.') }}"
                                                data-form="del-exp-{{ $expense->id }}"
                                                        class="confirm-delete w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-all mx-auto" 
                                                        title="{{ __('Delete') }}">
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-slate-400 text-[10px]">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-10 text-slate-400">
                                        <i class="fa-solid fa-receipt text-3xl mb-2 text-slate-300"></i>
                                        <p class="text-xs">{{ __('No expenses found.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($expenses->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $expenses->links() }}
                    </div>
                @endif
            </div>

        </div>

    </div>

    <!-- নতুন খরচের খাত যোগ মডাল (Smooth Animation) -->
    <div x-show="catModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-100" 
             @click.away="catModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <h3 class="font-bold text-slate-800 text-sm">{{ __('Add Expense Category') }}</h3>
                <button @click="catModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form action="{{ route('expenses.category') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Category Name') }} *</label>
                    <input type="text" name="name" required placeholder="{{ __('Category Name') }}..." 
                           class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs text-xs">
                    {{ __('Save') }}
                </button>
            </form>
        </div>
    </div>

</div>
@endsection
