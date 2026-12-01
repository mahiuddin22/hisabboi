@extends('layouts.app')

@section('title', __('POS & Billing'))
@section('header_title', __('POS & Quick Billing Counter'))

@section('content')
<div x-data="posApp()" class="grid grid-cols-1 lg:grid-cols-12 gap-4 xl:gap-6 lg:h-[calc(100vh-7.5rem)] lg:min-h-[540px]">

    <!-- বাম পাশ (Left: Product Catalog & Search) - ৭ কলাম -->
    <div class="lg:col-span-7 flex flex-col bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden min-h-[400px] lg:h-full">
        
        <!-- সার্চ ও বারকোড স্ক্যান হেডার -->
        <div class="p-3 sm:p-4 border-b border-gray-100 bg-gray-50/50 space-y-2.5 shrink-0">
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="fa-solid fa-barcode text-lg"></i>
                    </span>
                    <input type="text" x-model="barcodeSearch" @keydown.enter.prevent="handleBarcodeScan" 
                           placeholder="{{ __('Scan barcode or press enter...') }}" 
                           class="w-full pl-10 pr-4 py-2.5 bg-white border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 outline-none shadow-sm"
                           autofocus>
                </div>
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" x-model="searchQuery" @input.debounce.300ms="filterProducts" 
                           placeholder="{{ __('Search by product name...') }}" 
                           class="w-full pl-10 pr-4 py-2.5 bg-white border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500 outline-none shadow-sm">
                </div>
            </div>

            <!-- ক্যাটাগরি ফিল্টার চিপস -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs no-scrollbar">
                <button type="button" @click="selectCategory('')" 
                        :class="selectedCategory === '' ? 'bg-emerald-600 text-white font-bold' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                        class="px-3 py-1.5 rounded-lg whitespace-nowrap transition-colors shadow-2xs">
                    {{ __('All Products') }}
                </button>
                @foreach($categories as $cat)
                    <button type="button" @click="selectCategory('{{ $cat->id }}')" 
                            :class="selectedCategory == '{{ $cat->id }}' ? 'bg-emerald-600 text-white font-bold' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100'"
                            class="px-3 py-1.5 rounded-lg whitespace-nowrap transition-colors shadow-2xs">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- প্রোডাক্ট গ্রিড (Scrollable) -->
        <div class="flex-1 overflow-y-auto p-4">
            <template x-if="loading">
                <div class="flex items-center justify-center py-16 text-gray-400">
                    <i class="fa-solid fa-circle-notch fa-spin text-2xl mr-2"></i> {{ __('Loading...') }}
                </div>
            </template>

            <div x-show="!loading" class="grid grid-cols-2 sm:grid-cols-3 2xl:grid-cols-4 gap-3">
                <template x-for="p in filteredProducts" :key="p.id">
                    <div @click="addToCart(p)" 
                         class="group p-3 bg-white border border-gray-200 hover:border-emerald-500 rounded-xl cursor-pointer hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden">
                        
                        <div>
                            <span class="text-[10px] text-gray-400 font-mono block truncate" x-text="p.barcode"></span>
                            <h4 class="font-bold text-gray-800 text-xs sm:text-sm line-clamp-2 mt-0.5 group-hover:text-emerald-700" x-text="p.name"></h4>
                        </div>

                        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                            <div>
                                <span class="text-xs font-bold text-emerald-700">৳ <span x-text="Number(p.selling_price).toFixed(2)"></span></span>
                                <span class="text-[10px] text-gray-400 block">{{ __('Stock') }}: <span x-text="p.stock_quantity"></span> <span x-text="p.unit"></span></span>
                            </div>
                            <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                <i class="fa-solid fa-plus"></i>
                            </span>
                        </div>
                    </div>
                </template>
            </div>

            <template x-if="!loading && filteredProducts.length === 0">
                <div class="text-center py-16 text-gray-400 text-sm">
                    <i class="fa-solid fa-box-open text-3xl mb-2 text-gray-300"></i>
                    <p>{{ __('No products found!') }}</p>
                </div>
            </template>
        </div>
    </div>

    <!-- ডান পাশ (Right: Active Cart & Billing) - ৫ কলাম -->
    <div class="lg:col-span-5 flex flex-col bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden min-h-[460px] lg:h-full">
        
        <!-- কার্ট হেডার ও কাস্টমার সিলেক্ট -->
        <div class="p-3 sm:p-3.5 border-b border-gray-100 bg-gray-50/50 space-y-2 shrink-0">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-cart-shopping text-emerald-600"></i>
                    {{ __('Current Billing Cart') }} (<span x-text="cart.length"></span> {{ __('items') }})
                </h3>
                <button type="button" @click="clearCart" x-show="cart.length > 0" class="text-xs text-rose-600 hover:underline font-semibold">
                    <i class="fa-solid fa-trash-can mr-1"></i>{{ __('Clear Cart') }}
                </button>
            </div>

            <!-- গ্রাহক নির্বাচন -->
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <select x-model="selectedCustomerId" class="flex-1 py-1.5 px-3 bg-white border border-gray-300 rounded-lg text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                        <option value="">{{ __('Walk-in Customer') }}</option>
                        @foreach($customers as $cust)
                            <option value="{{ $cust->id }}">{{ $cust->name }} {{ $cust->phone != 'N/A' ? '('.$cust->phone.')' : '' }} @if($cust->total_due > 0) [{{ __('Due') }}: ৳{{ number_format($cust->total_due, 0) }}] @endif</option>
                        @endforeach
                    </select>
                </div>

                <template x-if="getSelectedCustomer() && getSelectedCustomer().phone && getSelectedCustomer().phone !== 'N/A'">
                    <div class="flex items-center gap-2 pt-1 text-[11px]">
                        <span class="text-gray-500">{{ __('Contact') }}:</span>
                        <a :href="'tel:' + getSelectedCustomer().phone" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-bold transition-colors">
                            <i class="fa-solid fa-phone text-[10px] text-emerald-600"></i> {{ __('Call') }}
                        </a>
                        <a :href="'https://wa.me/88' + getSelectedCustomer().phone.replace(/[^0-9]/g, '')" target="_blank" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-green-50 text-green-800 hover:bg-green-100 font-bold transition-colors">
                            <i class="fa-brands fa-whatsapp text-xs text-green-600"></i> WhatsApp
                        </a>
                    </div>
                </template>
            </div>
        </div>

        <!-- কার্ট আইটেম লিস্ট (Scrollable) -->
        <div class="flex-1 overflow-y-auto p-3 divide-y divide-gray-100">
            <template x-for="(item, index) in cart" :key="item.id">
                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-gray-800 truncate" x-text="item.name"></p>
                        <p class="text-gray-400 text-[11px]">৳ <span x-text="Number(item.selling_price).toFixed(2)"></span> / <span x-text="item.unit"></span></p>
                    </div>

                    <!-- পরিমাণ বাড়ানো/কমানো -->
                    <div class="flex items-center border border-gray-200 rounded-lg bg-gray-50 overflow-hidden">
                        <button type="button" @click="decreaseQty(index)" class="w-7 h-7 flex items-center justify-center text-gray-600 hover:bg-gray-200 font-bold">-</button>
                        <input type="number" x-model.number="item.quantity" @change="validateQty(index)" class="w-10 text-center text-xs font-bold bg-white border-x border-gray-200 py-1 outline-none">
                        <button type="button" @click="increaseQty(index)" class="w-7 h-7 flex items-center justify-center text-gray-600 hover:bg-gray-200 font-bold">+</button>
                    </div>

                    <!-- মোট মূল্য ও ডিলিট বাটন -->
                    <div class="text-right w-20">
                        <p class="font-bold text-gray-900">৳ <span x-text="(item.quantity * item.selling_price).toFixed(2)"></span></p>
                        <button type="button" @click="removeFromCart(index)" class="text-[11px] text-rose-500 hover:text-rose-700">{{ __('Delete') }}</button>
                    </div>
                </div>
            </template>

            <template x-if="cart.length === 0">
                <div class="text-center py-20 text-gray-400">
                    <i class="fa-solid fa-basket-shopping text-3xl mb-2 text-gray-300"></i>
                    <p class="text-xs">{{ __('Cart is empty! Select or scan products.') }}</p>
                </div>
            </template>
        </div>

        <!-- কার্ট বিলিং ও পেমেন্ট ফুটার (Footer Calculations) -->
        <div class="p-3 sm:p-3.5 border-t border-gray-200 bg-gray-50/80 space-y-2.5 shrink-0 text-xs">
            
            <div class="space-y-1 font-medium">
                <div class="flex justify-between text-gray-600">
                    <span>{{ __('Subtotal:') }}</span>
                    <span class="font-bold text-gray-900">৳ <span x-text="subtotal().toFixed(2)"></span></span>
                </div>
                <div class="flex justify-between items-center text-gray-600">
                    <span>{{ __('Discount:') }}</span>
                    <div class="flex items-center gap-1 w-28">
                        <span class="text-gray-400">৳</span>
                        <input type="number" x-model.number="discount" min="0" 
                               class="w-full px-2 py-1 bg-white border border-gray-300 rounded text-right font-bold text-xs outline-none">
                    </div>
                </div>
                <div class="flex justify-between text-sm font-bold text-gray-900 pt-1.5 border-t border-gray-200">
                    <span>{{ __('Grand Total:') }}</span>
                    <span class="text-emerald-700 text-base">৳ <span x-text="grandTotal().toFixed(2)"></span></span>
                </div>
            </div>

            <!-- পেমেন্ট মোড ও জমা টাকা -->
            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-200">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 mb-1">{{ __('Payment Method') }}</label>
                    <select x-model="paymentType" class="w-full py-1.5 px-2 bg-white border border-gray-300 rounded-lg font-medium outline-none">
                        <option value="cash">{{ __('Cash') }}</option>
                        <option value="bkash">{{ __('bKash') }}</option>
                        <option value="nagad">{{ __('Nagad') }}</option>
                        <option value="bank">{{ __('Bank Transfer') }}</option>
                        <option value="due">{{ __('Full Due') }}</option>
                    </select>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="text-[11px] font-semibold text-gray-600">{{ __('Paid (Cash Received)') }}</label>
                        <button type="button" @click="setExactPay" class="text-[10px] text-emerald-600 font-bold hover:underline">{{ __('Exact Amount') }}</button>
                    </div>
                    <input type="number" x-model.number="paidAmount" min="0" 
                           class="w-full py-1.5 px-2 bg-white border border-gray-300 rounded-lg font-bold text-gray-900 outline-none">
                </div>
            </div>

            <!-- বাকি বা ফেরত টাকা ডিসপ্লে -->
            <div class="flex items-center justify-between p-2 rounded-lg" :class="dueAmount() > 0 ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800'">
                <template x-if="dueAmount() > 0">
                    <span class="font-bold flex items-center gap-1">
                        <i class="fa-solid fa-hand-holding-dollar text-amber-600"></i>
                        {{ __('Added to Due Ledger:') }} ৳ <span x-text="dueAmount().toFixed(2)"></span>
                    </span>
                </template>
                <template x-if="dueAmount() <= 0 && changeAmount() > 0">
                    <span class="font-bold flex items-center gap-1">
                        <i class="fa-solid fa-arrow-rotate-left text-emerald-600"></i>
                        {{ __('Change to Customer:') }} ৳ <span x-text="changeAmount().toFixed(2)"></span>
                    </span>
                </template>
                <template x-if="dueAmount() <= 0 && changeAmount() <= 0">
                    <span class="font-bold text-emerald-700">{{ __('Paid in Full') }}</span>
                </template>
            </div>

            <!-- বিল সম্পন্ন বাটন -->
            <button type="button" @click="submitOrder" :disabled="cart.length === 0 || isSubmitting" 
                    class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold rounded-xl shadow-md hover:shadow-lg transition-all text-sm flex items-center justify-center gap-2">
                <i class="fa-solid fa-print" x-show="!isSubmitting"></i>
                <i class="fa-solid fa-circle-notch fa-spin" x-show="isSubmitting"></i>
                <span x-text="isSubmitting ? '{{ __('Processing...') }}' : '{{ __('Print Bill & Receipt (F2)') }}'"></span>
            </button>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
function posApp() {
    return {
        products: @json($products),
        filteredProducts: @json($products),
        allCustomers: @json($customers),
        cart: [],
        searchQuery: '',
        barcodeSearch: '',
        selectedCategory: '',
        selectedCustomerId: '',
        discount: 0,
        paidAmount: 0,
        paymentType: 'cash',
        loading: false,
        isSubmitting: false,

        getSelectedCustomer() {
            return this.allCustomers.find(c => c.id == this.selectedCustomerId);
        },

        init() {
            // F2 হটকি বিলিং এর জন্য
            window.addEventListener('keydown', (e) => {
                if (e.key === 'F2') {
                    e.preventDefault();
                    this.submitOrder();
                }
            });
        },

        selectCategory(catId) {
            this.selectedCategory = catId;
            this.filterProducts();
        },

        filterProducts() {
            this.loading = true;
            fetch(`{{ route('pos.search') }}?term=${encodeURIComponent(this.searchQuery)}&category_id=${this.selectedCategory}`)
                .then(res => res.json())
                .then(data => {
                    this.filteredProducts = data;
                    this.loading = false;
                })
                .catch(() => { this.loading = false; });
        },

        handleBarcodeScan() {
            if (!this.barcodeSearch.trim()) return;
            const code = this.barcodeSearch.trim();
            this.barcodeSearch = '';

            // প্রথমে ক্যাশে সার্চ
            const found = this.products.find(p => p.barcode === code || p.code === code);
            if (found) {
                this.addToCart(found);
                return;
            }

            // সার্ভারে রিয়েল-টাইম বারকোড সার্চ
            fetch(`{{ route('pos.search') }}?term=${encodeURIComponent(code)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.length > 0) {
                        this.addToCart(data[0]);
                    } else {
                        alert('{{ __("No products found!") }}');
                    }
                });
        },

        addToCart(product) {
            const existing = this.cart.find(i => i.id === product.id);
            if (existing) {
                if (existing.quantity >= product.stock_quantity) {
                    alert('{{ __("Low Stock Alert!") }} ' + product.name);
                    return;
                }
                existing.quantity += 1;
            } else {
                if (product.stock_quantity <= 0) {
                    alert('{{ __("Out of Stock") }}: ' + product.name);
                    return;
                }
                this.cart.push({
                    id: product.id,
                    name: product.name,
                    selling_price: parseFloat(product.selling_price),
                    stock_quantity: parseFloat(product.stock_quantity),
                    unit: product.unit,
                    quantity: 1,
                });
            }
            this.setExactPay();
        },

        increaseQty(index) {
            const item = this.cart[index];
            if (item.quantity >= item.stock_quantity) {
                alert('{{ __("Low Stock Alert!") }} ' + item.name);
                return;
            }
            item.quantity += 1;
            this.setExactPay();
        },

        decreaseQty(index) {
            if (this.cart[index].quantity > 1) {
                this.cart[index].quantity -= 1;
            } else {
                this.removeFromCart(index);
            }
            this.setExactPay();
        },

        validateQty(index) {
            const item = this.cart[index];
            if (item.quantity <= 0) item.quantity = 1;
            if (item.quantity > item.stock_quantity) {
                alert('{{ __("Low Stock Alert!") }} ' + item.name);
                item.quantity = item.stock_quantity;
            }
            this.setExactPay();
        },

        removeFromCart(index) {
            this.cart.splice(index, 1);
            this.setExactPay();
        },

        clearCart() {
            if (window.confirmAction) {
                window.confirmAction({
                    title: '{{ __("Do you want to clear cart?") }}',
                    message: '{{ __("All items will be removed from cart.") }}',
                    confirmText: '{{ __("Yes, Clear") }}',
                    onConfirm: () => {
                        this.cart = [];
                        this.discount = 0;
                        this.paidAmount = 0;
                        if (window.showToast) {
                            window.showToast('{{ __("Cart cleared successfully!") }}', 'info');
                        }
                    }
                });
            } else if (confirm('{{ __("Do you want to clear cart?") }}')) {
                this.cart = [];
                this.discount = 0;
                this.paidAmount = 0;
            }
        },

        subtotal() {
            return this.cart.reduce((sum, item) => sum + (item.quantity * item.selling_price), 0);
        },

        grandTotal() {
            return Math.max(0, this.subtotal() - (this.discount || 0));
        },

        dueAmount() {
            const total = this.grandTotal();
            const paid = this.paidAmount || 0;
            return Math.max(0, total - paid);
        },

        changeAmount() {
            const total = this.grandTotal();
            const paid = this.paidAmount || 0;
            return Math.max(0, paid - total);
        },

        setExactPay() {
            this.paidAmount = this.grandTotal();
        },

        submitOrder() {
            if (this.cart.length === 0) return;

            if (this.paymentType === 'due' && !this.selectedCustomerId) {
                alert('{{ __("Select Customer") }}');
                return;
            }

            this.isSubmitting = true;

            const payload = {
                items: this.cart,
                customer_id: this.selectedCustomerId,
                discount: this.discount,
                paid_amount: this.paymentType === 'due' ? 0 : this.paidAmount,
                payment_type: this.paymentType,
                _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            };

            fetch('{{ route("pos.checkout") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                this.isSubmitting = false;
                if (data.success) {
                    // রিসিপ্ট পপআপ বা নিউ উইন্ডোতে ওপেন করা
                    window.open(data.receipt_url, '_blank', 'width=400,height=600');
                    // কার্ট ক্লিয়ার
                    this.cart = [];
                    this.discount = 0;
                    this.paidAmount = 0;
                    this.filterProducts(); // রিফ্রেশ স্টক
                } else {
                    alert(data.message || '{{ __("Something went wrong.") }}');
                }
            })
            .catch(err => {
                this.isSubmitting = false;
                alert('{{ __("Network or server error occurred.") }}');
            });
        }
    };
}
</script>
@endpush
