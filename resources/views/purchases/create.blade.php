@extends('layouts.app')

@section('title', __('New Purchase Invoice Entry'))
@section('header_title', __('Purchase Invoices & Stock In'))

@section('content')
<div x-data="purchaseApp()" class="max-w-4xl mx-auto bg-white rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-8">
    <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-6">
        <div>
            <h3 class="font-bold text-lg text-gray-800">{{ __('Purchase Invoices & Stock In') }}</h3>
            <p class="text-xs text-gray-500">Record supplier purchase invoice to automatically increase inventory stock.</p>
        </div>
        <a href="{{ route('purchases.index') }}" class="text-xs font-semibold text-gray-600 bg-gray-100 px-3 py-1.5 rounded-lg">
            &larr; {{ __('Back to List') }}
        </a>
    </div>

    <form action="{{ route('purchases.store') }}" method="POST" class="space-y-6">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Supplier') }} *</label>
                <select name="supplier_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">{{ __('Select') }}</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }} ({{ $supplier->company_name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Date') }} *</label>
                <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
        </div>

        <!-- পণ্য যোগ তালিকা -->
        <div class="border border-gray-200 rounded-xl overflow-hidden">
            <div class="p-3 bg-gray-50 flex items-center justify-between border-b border-gray-200">
                <span class="text-xs font-bold text-gray-700">{{ __('Total Products') }}</span>
                <button type="button" @click="addItem" class="px-3 py-1 bg-emerald-600 text-white rounded text-xs font-bold hover:bg-emerald-700">
                    + {{ __('Add') }}
                </button>
            </div>

            <div class="p-4 space-y-3">
                <template x-for="(row, index) in items" :key="index">
                    <div class="grid grid-cols-12 gap-2 items-center text-xs">
                        <div class="col-span-5">
                            <label class="block text-[10px] text-gray-500 mb-0.5">{{ __('Product Name') }}</label>
                            <select :name="'items['+index+'][product_id]'" x-model="row.product_id" @change="updateUnitCost(index)" required class="w-full p-2 border border-gray-300 rounded outline-none">
                                <option value="">{{ __('Select Product') }}</option>
                                @foreach($products as $p)
                                    <option value="{{ $p->id }}" data-cost="{{ $p->cost_price }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <label class="block text-[10px] text-gray-500 mb-0.5">{{ __('Quantity') }}</label>
                            <input type="number" step="0.01" min="0.01" :name="'items['+index+'][quantity]'" x-model.number="row.quantity" required class="w-full p-2 border border-gray-300 rounded outline-none">
                        </div>
                        <div class="col-span-3">
                            <label class="block text-[10px] text-gray-500 mb-0.5">{{ __('Unit Cost') }} (৳)</label>
                            <input type="number" step="0.01" min="0" :name="'items['+index+'][unit_cost]'" x-model.number="row.unit_cost" required class="w-full p-2 border border-gray-300 rounded outline-none">
                        </div>
                        <div class="col-span-1 pt-4 text-center">
                            <button type="button" @click="removeItem(index)" class="text-rose-500 hover:text-rose-700"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- চালান হিসাব ও পেমেন্ট -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl text-xs">
            <div class="space-y-3">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Payment Method') }}</label>
                    <select name="payment_method" class="w-full p-2 border border-gray-300 rounded bg-white outline-none">
                        <option value="cash">{{ __('Cash') }}</option>
                        <option value="bkash">{{ __('bKash') }}</option>
                        <option value="bank">{{ __('Bank Transfer') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Notes') }}</label>
                    <input type="text" name="notes" placeholder="{{ __('Notes') }}..." class="w-full p-2 border border-gray-300 rounded bg-white outline-none">
                </div>
            </div>

            <div class="space-y-2 border-l border-gray-200 pl-4">
                <div class="flex justify-between font-bold text-sm text-gray-800">
                    <span>{{ __('Total Amount') }}:</span>
                    <span>৳ <span x-text="totalAmount().toFixed(2)"></span></span>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Paid Amount') }} (৳) *</label>
                    <input type="number" step="0.01" name="paid_amount" x-model.number="paidAmount" required class="w-full p-2 border border-gray-300 rounded bg-white font-bold text-emerald-700 outline-none">
                </div>
                <div class="flex justify-between font-bold text-xs" :class="dueAmount() > 0 ? 'text-rose-600' : 'text-gray-500'">
                    <span>{{ __('Due Amount') }}:</span>
                    <span>৳ <span x-text="dueAmount().toFixed(2)"></span></span>
                </div>
            </div>
        </div>

        <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow transition-colors text-sm">
            {{ __('Save') }}
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
function purchaseApp() {
    return {
        items: [
            { product_id: '', quantity: 1, unit_cost: 0 }
        ],
        paidAmount: 0,

        addItem() {
            this.items.push({ product_id: '', quantity: 1, unit_cost: 0 });
        },

        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        updateUnitCost(index) {
            const selectEl = document.querySelectorAll("select[name^='items[']")[index];
            if (selectEl) {
                const selectedOpt = selectEl.options[selectEl.selectedIndex];
                const cost = selectedOpt.getAttribute('data-cost');
                if (cost) {
                    this.items[index].unit_cost = parseFloat(cost);
                }
            }
        },

        totalAmount() {
            return this.items.reduce((sum, item) => sum + ((item.quantity || 0) * (item.unit_cost || 0)), 0);
        },

        dueAmount() {
            return Math.max(0, this.totalAmount() - (this.paidAmount || 0));
        }
    };
}
</script>
@endpush
