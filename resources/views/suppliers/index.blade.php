@extends('layouts.app')

@section('title', __('Suppliers & Purchases'))
@section('header_title', __('Supplier Management'))

@section('content')
<div x-data="{ addModal: false }" class="space-y-6">

    <!-- মহাজন সামারি কার্ড -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-6 text-white shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs uppercase font-semibold text-blue-100">{{ __('Total Supplier Payable') }}</p>
                <h2 class="text-3xl font-extrabold mt-1">৳ {{ number_format($totalPayable, 2) }}</h2>
                <p class="text-xs text-blue-100 mt-1">{{ __('Total') }} {{ __('Supplier') }}: {{ $suppliers->count() }}</p>
            </div>
            @if(auth()->user()->hasPermission('suppliers.create'))
                <div>
                    <button @click="addModal = true" class="px-4 py-2.5 bg-white text-blue-800 hover:bg-blue-50 rounded-xl text-xs font-bold shadow-xs transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i>{{ __('Add New Supplier') }}
                    </button>
                </div>
            @endif
        </div>

        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ __('Quick Actions') }}</span>
                <h3 class="text-base font-bold text-slate-800 mt-1">{{ __('Purchase Invoices & Stock In') }}</h3>
                <p class="text-xs text-slate-500 mt-1">Record supplier purchase invoices to increase store stock.</p>
            </div>
            <div class="pt-3 border-t border-slate-100">
                <a href="{{ route('purchases.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors">
                    <span>{{ __('Purchase Invoices') }}</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- সাপ্লায়ার তালিকা টেবিল -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">{{ __('Suppliers & Purchases') }} ({{ $suppliers->count() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/60">
                    <tr>
                        <th class="py-3.5 px-5">{{ __('Supplier Name') }}</th>
                        <th class="py-3.5 px-5">{{ __('Company Name') }}</th>
                        <th class="py-3.5 px-5">{{ __('Phone & Call') }}</th>
                        <th class="py-3.5 px-5">{{ __('Address') }}</th>
                        <th class="py-3.5 px-5 text-right">{{ __('Supplier Due') }}</th>
                        <th class="py-3.5 px-5 text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($suppliers as $supplier)
                        @php
                            $cleanPhone = preg_replace('/[^0-9]/', '', $supplier->phone ?? '');
                            $hasPhone = !empty($cleanPhone) && $cleanPhone !== 'N/A' && strlen($cleanPhone) >= 6;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5 font-bold text-slate-900 flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-700 font-extrabold flex items-center justify-center text-xs">
                                    {{ mb_substr($supplier->name, 0, 1) }}
                                </span>
                                <span>{{ $supplier->name }}</span>
                            </td>
                            <td class="py-3.5 px-5 text-slate-600">{{ $supplier->company_name ?? 'N/A' }}</td>
                            <td class="py-3.5 px-5 font-mono text-slate-600">
                                @if($hasPhone)
                                    <div class="flex items-center gap-1.5">
                                        <a href="tel:{{ $supplier->phone }}" 
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-mono font-bold text-xs transition-colors" 
                                           title="{{ __('Call') }}">
                                            <i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>
                                            <span>{{ $supplier->phone }}</span>
                                        </a>
                                        <a href="https://wa.me/88{{ $cleanPhone }}" target="_blank" 
                                           class="w-7 h-7 rounded-lg bg-green-50 hover:bg-green-600 text-green-700 hover:text-white flex items-center justify-center transition-colors" 
                                           title="WhatsApp">
                                            <i class="fa-brands fa-whatsapp text-xs"></i>
                                        </a>
                                    </div>
                                @else
                                    <span class="text-slate-400">N/A</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-slate-500">{{ $supplier->address ?? 'N/A' }}</td>
                            <td class="py-3.5 px-5 text-right font-bold text-rose-600">
                                ৳ {{ number_format($supplier->total_payable, 2) }}
                            </td>
                            <td class="py-3.5 px-5 text-center">
                                @if(auth()->user()->hasPermission('suppliers.delete'))
                                    <form id="del-sup-{{ $supplier->id }}" action="{{ route('suppliers.destroy', $supplier->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                data-title="{{ __('Do you want to delete?') }}"
                                                data-message="{{ $supplier->name }} {{ __('This data will be permanently deleted.') }}"
                                                data-form="del-sup-{{ $supplier->id }}"
                                                class="confirm-delete w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors mx-auto" 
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
                            <td colspan="6" class="text-center py-10 text-slate-400">{{ __('No suppliers found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- নতুন সাপ্লায়ার যোগ মডাল (Smooth Animation) -->
    <div x-show="addModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100" 
             @click.away="addModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i class="fa-solid fa-truck-ramp-box text-sm"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-base">{{ __('Add New Supplier') }}</h3>
                </div>
                <button @click="addModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <form action="{{ route('suppliers.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Supplier Name') }} *</label>
                    <input type="text" name="name" required placeholder="{{ __('Supplier Name') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Company Name') }}</label>
                    <input type="text" name="company_name" placeholder="{{ __('Company Name') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Phone') }}</label>
                    <input type="text" name="phone" placeholder="017xxxxxxxx" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Address') }}</label>
                    <input type="text" name="address" placeholder="{{ __('Address') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Supplier Due') }}</label>
                    <input type="number" step="0.01" name="opening_balance" placeholder="0.00" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500 font-bold">
                </div>
                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-md transition-all text-xs">
                    {{ __('Save') }}
                </button>
            </form>
        </div>
    </div>

</div>
@endsection
