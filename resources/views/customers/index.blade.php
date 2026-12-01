@extends('layouts.app')

@section('title', __('Due Book (Customer)'))
@section('header_title', __('Customer & Due Management'))

@section('content')
<div x-data="{ payModal: false, activeCustomer: null, addModal: false }" class="space-y-6">

    <!-- মোট বকেয়া ও গ্রাহক সামারি ব্যানার -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2 bg-gradient-to-r from-amber-500 via-amber-600 to-orange-600 rounded-3xl p-6 text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs uppercase font-bold text-amber-100 tracking-wider">
                    <i class="fa-solid fa-book-bookmark text-base"></i>
                    <span>{{ __('Total Customer Due') }}</span>
                </div>
                <h2 class="text-3xl sm:text-4xl font-extrabold mt-1.5 drop-shadow-xs">৳ {{ number_format($totalCustomerDue, 2) }}</h2>
                <p class="text-xs text-amber-100 mt-1">{{ __('Total Customers') ?? 'Total Customers' }}: <span class="font-bold text-white">{{ $totalCustomers ?? $customers->total() }}</span></p>
            </div>
            @if(auth()->user()->hasPermission('customers.create'))
                <div class="flex items-center gap-2 shrink-0">
                    <button @click="addModal = true" class="px-5 py-3 bg-white text-amber-900 hover:bg-amber-50 rounded-2xl text-xs font-extrabold shadow-md transition-all transform active:scale-95 flex items-center gap-2">
                        <i class="fa-solid fa-user-plus text-amber-600"></i>
                        <span>{{ __('Add New Customer') }}</span>
                    </button>
                </div>
            @endif
        </div>

        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ __('Quick Actions') }}</span>
                <h3 class="text-base font-bold text-slate-800 mt-1">Direct Call & WhatsApp</h3>
                <p class="text-xs text-slate-500 mt-1">One-click call or WhatsApp reminder to any customer.</p>
            </div>
            <div class="flex items-center gap-3 pt-3 border-t border-slate-100 text-xs">
                <span class="inline-flex items-center gap-1.5 text-emerald-700 font-bold bg-emerald-50 px-2.5 py-1 rounded-lg">
                    <i class="fa-solid fa-phone"></i> {{ __('Direct Call') }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-green-700 font-bold bg-green-50 px-2.5 py-1 rounded-lg">
                    <i class="fa-brands fa-whatsapp"></i> WhatsApp
                </span>
            </div>
        </div>
    </div>

    <!-- উন্নত মাল্টি-ফিল্টার বার (Enhanced Multi-Filter Bar) -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
        <form action="{{ route('customers.index') }}" method="GET" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <!-- সার্চ ইনপুট -->
                <div class="relative lg:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search...') }}" 
                           class="w-full pl-9 pr-4 py-2.5 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-none">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-3.5 text-slate-400 text-xs"></i>
                </div>

                <!-- বকেয়া স্ট্যাটাস ফিল্টার -->
                <div>
                    <select name="due_status" class="w-full py-2.5 px-3 border border-slate-200 rounded-xl text-xs font-medium outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">{{ __('All Customers') }}</option>
                        <option value="with_due" {{ request('due_status') === 'with_due' || request('due_only') ? 'selected' : '' }}>{{ __('With Due') }}</option>
                        <option value="no_due" {{ request('due_status') === 'no_due' ? 'selected' : '' }}>{{ __('No Due') }}</option>
                    </select>
                </div>

                <!-- সর্টিং ফিল্টার -->
                <div>
                    <select name="sort" class="w-full py-2.5 px-3 border border-slate-200 rounded-xl text-xs font-medium outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="due_desc" {{ request('sort') === 'due_desc' ? 'selected' : '' }}>{{ __('Due: High to Low') }}</option>
                        <option value="due_asc" {{ request('sort') === 'due_asc' ? 'selected' : '' }}>{{ __('Due: Low to High') }}</option>
                        <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>{{ __('Name (A to Z)') }}</option>
                        <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>{{ __('Latest Products') }}</option>
                    </select>
                </div>

                <!-- অ্যাকশন বাটন -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-filter"></i>{{ __('Filter') }}
                    </button>
                    @if(request()->hasAny(['search', 'due_status', 'due_only', 'sort', 'min_due', 'max_due']))
                        <a href="{{ route('customers.index') }}" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors" title="{{ __('Reset') }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </div>

            <!-- বাড়তি রেঞ্জ ফিল্টার (ঐচ্ছিক ড্রয়ার) -->
            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100 text-xs">
                <span class="text-slate-500 font-semibold">{{ __('Due Amount') }} (৳):</span>
                <input type="number" name="min_due" value="{{ request('min_due') }}" placeholder="0.00" 
                       class="w-28 px-3 py-1.5 border border-slate-200 rounded-lg text-xs outline-none">
                <span class="text-slate-400">-</span>
                <input type="number" name="max_due" value="{{ request('max_due') }}" placeholder="0.00" 
                       class="w-28 px-3 py-1.5 border border-slate-200 rounded-lg text-xs outline-none">
                <button type="submit" class="text-emerald-700 font-bold hover:underline">{{ __('Apply') }}</button>
            </div>
        </form>
    </div>

    <!-- কাস্টমার টেবিল (কল ও WhatsApp সুবিধা সহ) -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">{{ __('Due Book (Customer)') }} ({{ $customers->total() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/60">
                    <tr>
                        <th class="py-3.5 px-5">{{ __('Customer Name') }}</th>
                        <th class="py-3.5 px-5">{{ __('Phone & Call') }}</th>
                        <th class="py-3.5 px-5">{{ __('Address') }}</th>
                        <th class="py-3.5 px-5 text-right">{{ __('Current Due') }}</th>
                        <th class="py-3.5 px-5 text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $customer)
                        @php
                            $cleanPhone = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
                            $hasPhone = !empty($cleanPhone) && $cleanPhone !== 'N/A' && strlen($cleanPhone) >= 6;
                            $waText = urlencode("আসসালামু আলাইকুম {$customer->name} ভাই। " . (auth()->user()->business->name ?? 'আমাদের দোকান') . " থেকে আপনার বর্তমান মোট বাকি রয়েছে ৳" . number_format($customer->total_due, 2) . " টাকা। অনুগ্রহ করে পরিশোধ করবেন। ধন্যবাদ।");
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-5">
                                <a href="{{ route('customers.show', $customer->id) }}" class="font-bold text-slate-900 hover:text-emerald-600 text-sm flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 font-extrabold flex items-center justify-center text-xs">
                                        {{ mb_substr($customer->name, 0, 1) }}
                                    </span>
                                    <span>{{ $customer->name }}</span>
                                </a>
                            </td>

                            <!-- মোবাইল নম্বর ও ক্লিক-টু-কল সুবিধা -->
                            <td class="py-3.5 px-5">
                                @if($hasPhone)
                                    <div class="flex items-center gap-1.5">
                                        <a href="tel:{{ $customer->phone }}" 
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-mono font-bold text-xs transition-colors" 
                                           title="{{ __('Call') }}">
                                            <i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>
                                            <span>{{ $customer->phone }}</span>
                                        </a>
                                    </div>
                                @else
                                    <span class="text-slate-400 font-mono">N/A</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-5 text-slate-500 max-w-xs truncate">
                                {{ $customer->address ?? 'N/A' }}
                            </td>

                            <td class="py-3.5 px-5 text-right">
                                @if($customer->total_due > 0)
                                    <span class="inline-flex items-center px-3 py-1 bg-amber-50 border border-amber-200 text-amber-800 font-bold rounded-xl text-xs shadow-2xs">
                                        ৳ {{ number_format($customer->total_due, 2) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 font-medium text-[11px]">
                                        {{ __('Paid Status') }}
                                    </span>
                                @endif
                            </td>

                            <!-- অ্যাকশন ও যোগাযোগ বাটন -->
                            <td class="py-3.5 px-5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    
                                    <!-- কল বাটন -->
                                    @if($hasPhone)
                                        <a href="tel:{{ $customer->phone }}" 
                                           class="w-8 h-8 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white flex items-center justify-center transition-all shadow-2xs" 
                                           title="{{ __('Call') }} ({{ $customer->phone }})">
                                            <i class="fa-solid fa-phone text-xs"></i>
                                        </a>

                                        <!-- WhatsApp বাটন -->
                                        <a href="https://wa.me/88{{ $cleanPhone }}?text={{ $waText }}" target="_blank" 
                                           class="w-8 h-8 rounded-xl bg-green-50 hover:bg-green-600 text-green-700 hover:text-white flex items-center justify-center transition-all shadow-2xs" 
                                           title="WhatsApp">
                                            <i class="fa-brands fa-whatsapp text-sm"></i>
                                        </a>
                                    @endif

                                    <!-- বাকি আদায় বাটন -->
                                    @if($customer->total_due > 0 && auth()->user()->hasPermission('customers.payment'))
                                        <button type="button" @click="activeCustomer = {{ json_encode($customer) }}; payModal = true" 
                                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1">
                                            <i class="fa-solid fa-hand-holding-dollar"></i>
                                            <span>{{ __('Collect Due') }}</span>
                                        </button>
                                    @endif

                                    <!-- লেজার খাতা লিংক -->
                                    <a href="{{ route('customers.show', $customer->id) }}" 
                                       class="w-8 h-8 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white flex items-center justify-center transition-all shadow-2xs" 
                                       title="{{ __('View Details') }}">
                                        <i class="fa-solid fa-book text-xs"></i>
                                    </a>

                                    <!-- ডিলিট অপশন (যদি কোনো সেলস না থাকে) -->
                                    @if($customer->total_due == 0 && auth()->user()->hasPermission('customers.delete'))
                                        <form id="del-cust-{{ $customer->id }}" action="{{ route('customers.destroy', $customer->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                            data-title="{{ __('Do you want to delete?') }}"
                                            data-message="{{ $customer->name }} {{ __('This data will be permanently deleted.') }}"
                                            data-form="del-cust-{{ $customer->id }}"
                                                    class="confirm-delete w-8 h-8 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-all" 
                                                    title="{{ __('Delete') }}">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-users text-3xl mb-2 text-slate-300"></i>
                                <p class="text-xs">{{ __('No customers found.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    <!-- বাকি আদায়ের মডাল (Pay Due Modal with Smooth Animations) -->
    <div x-show="payModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100" 
             @click.away="payModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fa-solid fa-hand-holding-dollar text-sm"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">{{ __('Collect Due Money') }}</h3>
                </div>
                <button @click="payModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <template x-if="activeCustomer">
                <form :action="'{{ url('customers') }}/' + activeCustomer.id + '/pay-due'" method="POST" class="space-y-4 mt-4 text-xs">
                    @csrf
                    <div class="p-3.5 bg-amber-50 rounded-2xl border border-amber-200">
                        <p class="font-bold text-slate-900 text-sm" x-text="activeCustomer.name"></p>
                        <p class="text-slate-600 mt-0.5">{{ __('Current Due') }}: <span class="font-bold text-amber-800 text-sm">৳ <span x-text="Number(activeCustomer.total_due).toFixed(2)"></span></span></p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Paid Amount') }} (৳) *</label>
                        <input type="number" step="0.01" name="amount" :max="activeCustomer.total_due" required placeholder="0.00" 
                               class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-base font-bold text-emerald-700 outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">{{ __('Date') }} *</label>
                            <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none text-xs">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">{{ __('Payment Method') }}</label>
                            <select name="payment_method" class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none text-xs bg-white">
                                <option value="cash">{{ __('Cash') }}</option>
                                <option value="bkash">{{ __('bKash') }}</option>
                                <option value="nagad">{{ __('Nagad') }}</option>
                                <option value="bank">{{ __('Bank Transfer') }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Notes') }}</label>
                        <input type="text" name="note" placeholder="{{ __('Notes') }}..." class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none text-xs">
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md transition-all text-sm">
                        {{ __('Complete Collection') }}
                    </button>
                </form>
            </template>
        </div>
    </div>

    <!-- নতুন গ্রাহক তৈরির মডাল (Add Customer Modal with Smooth Animations) -->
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
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i class="fa-solid fa-user-plus text-sm"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base">{{ __('Add New Customer') }}</h3>
                </div>
                <button @click="addModal = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <form action="{{ route('customers.store') }}" method="POST" class="space-y-4 mt-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Customer Name') }} *</label>
                    <input type="text" name="name" required placeholder="{{ __('Customer Name') }}" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Phone') }}</label>
                    <input type="text" name="phone" placeholder="017xxxxxxxx" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-emerald-500 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Address') }}</label>
                    <textarea name="address" rows="2" placeholder="{{ __('Address') }}..." class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Previous Due') ?? 'Previous Due' }}</label>
                    <input type="number" step="0.01" name="opening_due" placeholder="0.00" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-emerald-500 font-bold">
                </div>
                <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl shadow-md transition-all text-sm">
                    {{ __('Save Customer') }}
                </button>
            </form>
        </div>
    </div>

</div>
@endsection
