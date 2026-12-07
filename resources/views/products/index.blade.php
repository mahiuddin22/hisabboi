@extends('layouts.app')

@section('title', __('Product & Stock List'))
@section('header_title', __('Products & Inventory Stock'))

@section('content')
<div class="space-y-6">

    <!-- ফিল্টার ও সার্চ বার -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <span class="text-xs text-gray-500 font-semibold bg-gray-50 px-3 py-1.5 rounded-lg border border-gray-200/70">
                    {{ __('Total Products') }}: <strong class="text-gray-800">{{ $totalProducts }}</strong> / {{ $productLimit > 0 ? $productLimit : __('All') }}
                </span>
            </div>

            @if(auth()->user()->hasPermission('products.create'))
                @if($productLimit > 0 && $totalProducts >= $productLimit)
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs text-rose-600 font-bold bg-rose-50 px-2.5 py-1.5 rounded-lg border border-rose-200 whitespace-nowrap">
                            <i class="fa-solid fa-lock mr-1"></i>{{ __('Limit Exceeded') ?? 'Limit Exceeded' }}
                        </span>
                        <a href="{{ route('subscription.index') }}" class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold transition-colors whitespace-nowrap shrink-0">
                            {{ __('Upgrade') }}
                        </a>
                    </div>
                @else
                    <a href="{{ route('products.create') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition-colors inline-flex items-center justify-center gap-2 whitespace-nowrap shrink-0">
                        <i class="fa-solid fa-plus"></i>{{ __('Add New Product') }}
                    </a>
                @endif
            @endif
        </div>

        <form action="{{ route('products.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-8 gap-2.5 items-center">
            <div class="relative sm:col-span-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search...') }}" 
                       class="w-full pl-9 pr-4 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-emerald-500 outline-none">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs"></i>
            </div>

            <select name="category_id" class="w-full py-2 px-3 border border-gray-300 rounded-lg text-xs outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                <option value="">{{ __('All Categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>

            <select name="brand_id" class="w-full py-2 px-3 border border-gray-300 rounded-lg text-xs outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                <option value="">{{ __('All Brands') }}</option>
                @foreach($brands as $b)
                    <option value="{{ $b->id }}" {{ request('brand_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>

            <select name="stock_status" class="w-full py-2 px-3 border border-gray-300 rounded-lg text-xs outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                <option value="">{{ __('All Stock Status') }}</option>
                <option value="in_stock" {{ request('stock_status') === 'in_stock' ? 'selected' : '' }}>{{ __('In Stock') }}</option>
                <option value="low_stock" {{ request('stock_status') === 'low_stock' || request('low_stock') ? 'selected' : '' }}>{{ __('Low Stock Alert') }}</option>
                <option value="out_of_stock" {{ request('stock_status') === 'out_of_stock' ? 'selected' : '' }}>{{ __('Out of Stock') }}</option>
            </select>

            <select name="expiry_status" class="w-full py-2 px-3 border border-gray-300 rounded-lg text-xs outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                <option value="">{{ __('All Expiry Status') }}</option>
                <option value="expiring_or_expired" {{ request('expiry_status') === 'expiring_or_expired' ? 'selected' : '' }}>{{ __('Expiring / Expired') }}</option>
                <option value="expiring_soon" {{ request('expiry_status') === 'expiring_soon' ? 'selected' : '' }}>{{ __('Expiring Soon') }}</option>
                <option value="expired" {{ request('expiry_status') === 'expired' ? 'selected' : '' }}>{{ __('Expired') }}</option>
            </select>

            <select name="sort" class="w-full py-2 px-3 border border-gray-300 rounded-lg text-xs outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>{{ __('Latest Products') }}</option>
                <option value="expiry_asc" {{ request('sort') === 'expiry_asc' ? 'selected' : '' }}>{{ __('Expiry: Soonest First') }}</option>
                <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>{{ __('Price: Low to High') }}</option>
                <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>{{ __('Price: High to Low') }}</option>
                <option value="stock_desc" {{ request('sort') === 'stock_desc' ? 'selected' : '' }}>{{ __('Stock: High to Low') }}</option>
                <option value="stock_asc" {{ request('sort') === 'stock_asc' ? 'selected' : '' }}>{{ __('Stock: Low to High') }}</option>
                <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>{{ __('Name (A to Z)') }}</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-slate-800 text-white rounded-lg text-xs font-semibold hover:bg-slate-900 transition-colors whitespace-nowrap">
                    {{ __('Filter') }}
                </button>
                @if(request()->hasAny(['search', 'category_id', 'brand_id', 'stock_status', 'low_stock', 'expiry_status', 'sort', 'min_price', 'max_price']))
                    <a href="{{ route('products.index') }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-800 rounded-lg text-xs font-semibold whitespace-nowrap">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>
    </div>

    <!-- পণ্যের টেবিল -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 uppercase font-bold border-b border-gray-200">
                    <tr>
                        <th class="py-3 px-4">{{ __('Barcode / Code') }}</th>
                        <th class="py-3 px-4">{{ __('Product Name') }}</th>
                        <th class="py-3 px-4">{{ __('Category') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Cost Price') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Selling Price') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Current Stock') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Expiry Date') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-gray-50 transition-colors {{ $product->isLowStock() ? 'bg-rose-50/40' : '' }}">
                            <td class="py-3 px-4 font-mono text-gray-500">
                                <div>{{ $product->barcode }}</div>
                                <a href="{{ route('products.barcode', $product->id) }}" target="_blank" class="text-[10px] text-emerald-600 hover:underline">
                                    <i class="fa-solid fa-barcode mr-1"></i>{{ __('Print') }}
                                </a>
                            </td>
                            <td class="py-3 px-4">
                                <p class="font-bold text-gray-900">{{ $product->name }}</p>
                                @if($product->brand)
                                    <span class="text-[10px] text-gray-400">{{ __('Brand') }}: {{ $product->brand->name }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600">
                                <span class="bg-gray-100 px-2 py-0.5 rounded text-[11px]">{{ $product->category->name ?? 'N/A' }}</span>
                            </td>
                            <td class="py-3 px-4 text-right text-gray-600 font-medium">
                                ৳ {{ number_format($product->cost_price, 2) }}
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-emerald-700">
                                ৳ {{ number_format($product->selling_price, 2) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($product->isLowStock())
                                    <span class="px-2 py-1 bg-rose-100 text-rose-800 font-bold rounded-full text-[11px] inline-flex items-center gap-1">
                                        <i class="fa-solid fa-triangle-exclamation"></i>{{ $product->stock_quantity }} {{ $product->unit }}
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-emerald-100 text-emerald-800 font-bold rounded-full text-[11px]">
                                        {{ $product->stock_quantity }} {{ $product->unit }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($product->expiry_date)
                                    @if($product->isExpired())
                                        <span class="px-2 py-1 bg-rose-100 text-rose-800 font-bold rounded-full text-[11px] inline-flex items-center gap-1">
                                            <i class="fa-solid fa-calendar-xmark"></i>{{ __('Expired') }} ({{ $product->expiry_date->format('d M, Y') }})
                                        </span>
                                    @elseif($product->isExpiringSoon())
                                        <span class="px-2 py-1 bg-amber-100 text-amber-800 font-bold rounded-full text-[11px] inline-flex items-center gap-1">
                                            <i class="fa-solid fa-clock"></i>{{ $product->days_to_expiry }} {{ __('Days Left') }} ({{ $product->expiry_date->format('d M, Y') }})
                                        </span>
                                    @else
                                        <span class="text-gray-600 font-medium text-[11px]">{{ $product->expiry_date->format('d M, Y') }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 text-[11px]">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if(auth()->user()->hasPermission('products.edit'))
                                        <a href="{{ route('products.edit', $product->id) }}" title="{{ __('Edit') }}" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    @endif
                                    @if(auth()->user()->hasPermission('products.delete'))
                                        <form id="delete-prod-{{ $product->id }}" action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                data-title="{{ __('Do you want to delete?') }}"
                                                data-message="{{ $product->name }} {{ __('This data will be permanently deleted.') }}"
                                                data-form="delete-prod-{{ $product->id }}" title="{{ __('Delete') }}" class="confirm-delete p-1.5 text-rose-600 hover:bg-rose-50 rounded">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                    @if(!auth()->user()->hasPermission('products.edit') && !auth()->user()->hasPermission('products.delete'))
                                        <span class="text-slate-400 text-[10px]">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-gray-400">{{ __('No products found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $products->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
