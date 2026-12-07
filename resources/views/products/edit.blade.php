@extends('layouts.app')

@section('title', __('Edit'))
@section('header_title', __('Update'))

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-8">
    <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-100">
        <div>
            <h3 class="font-bold text-lg text-gray-800">{{ __('Edit') }}</h3>
            <p class="text-xs text-gray-500">{{ $product->name }}</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs font-semibold text-gray-600 hover:text-gray-900 bg-gray-100 px-3 py-1.5 rounded-lg">
            &larr; {{ __('Back to List') }}
        </a>
    </div>

    <form action="{{ route('products.update', $product->id) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Product Name') }} *</label>
            <input type="text" name="name" value="{{ old('name', $product->name) }}" required 
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Category') }}</label>
                <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="">{{ __('Select') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Brand') }}</label>
                <select name="brand_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="">{{ __('Select') }}</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Cost Price') }} *</label>
                <input type="number" step="0.01" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Selling Price') }} *</label>
                <input type="number" step="0.01" name="selling_price" value="{{ old('selling_price', $product->selling_price) }}" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Current Stock') }} *</label>
                <input type="number" step="0.01" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity) }}" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Low Stock Alert Limit') ?? 'Alert Limit' }}</label>
                <input type="number" step="0.01" name="alert_quantity" value="{{ old('alert_quantity', $product->alert_quantity) }}" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Unit') }} *</label>
                <select name="unit" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="পিস" {{ old('unit', $product->unit) == 'পিস' ? 'selected' : '' }}>Pcs</option>
                    <option value="কেজি" {{ old('unit', $product->unit) == 'কেজি' ? 'selected' : '' }}>Kg</option>
                    <option value="লিটার" {{ old('unit', $product->unit) == 'লিটার' ? 'selected' : '' }}>Ltr</option>
                    <option value="প্যাকেট" {{ old('unit', $product->unit) == 'প্যাকেট' ? 'selected' : '' }}>Pkt</option>
                    <option value="বস্তা" {{ old('unit', $product->unit) == 'বস্তা' ? 'selected' : '' }}>Bag</option>
                    <option value="ডজন" {{ old('unit', $product->unit) == 'ডজন' ? 'selected' : '' }}>Dozen</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Barcode') }}</label>
                <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Product Code') }}</label>
                <input type="text" name="code" value="{{ old('code', $product->code) }}" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Expiry Date') }}</label>
                <input type="date" name="expiry_date" value="{{ old('expiry_date', $product->expiry_date?->format('Y-m-d')) }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                @error('expiry_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Expiry Alert (Days Before)') }}</label>
                <input type="number" min="1" max="365" name="expiry_alert_days" value="{{ old('expiry_alert_days', $product->expiry_alert_days ?? 30) }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                @error('expiry_alert_days') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
            <a href="{{ route('products.index') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-bold transition-colors">
                {{ __('Cancel') }}
            </a>
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition-colors flex items-center gap-2">
                <i class="fa-solid fa-save"></i>{{ __('Update') }}
            </button>
        </div>
    </form>
</div>
@endsection
