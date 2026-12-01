@extends('layouts.app')

@section('title', __('Shop Settings'))
@section('header_title', __('Shop Information & Settings'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- দোকান ও রসিদ সেটিংস কার্ড -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6 pb-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-lg text-gray-800 flex items-center gap-2">
                    <i class="fa-solid fa-store text-emerald-600"></i>
                    <span>{{ __('Shop & Receipt Settings') }}</span>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">{{ __('These details will appear on your sales receipt and invoice header') }}</p>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-3 rounded text-emerald-800 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            
            <!-- দোকানদারের ছবি / লোগো -->
            <div class="flex items-center gap-5 p-4 bg-gray-50 rounded-xl border border-gray-200">
                <div class="w-16 h-16 rounded-2xl bg-white border border-gray-200 flex items-center justify-center overflow-hidden shrink-0 shadow-xs">
                    @if($business->logo)
                        <img src="{{ asset('storage/' . $business->logo) }}" alt="Logo" class="w-full h-full object-cover">
                    @else
                        <i class="fa-solid fa-store text-2xl text-emerald-600"></i>
                    @endif
                </div>
                <div class="flex-1">
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Upload Shop Logo / Photo') }}</label>
                    <input type="file" name="logo" accept="image/*" class="w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                    <p class="text-[10px] text-gray-400 mt-1">{{ __('Max size: 2MB (PNG, JPG, WebP)') }}</p>
                </div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">{{ __('Shop Name') }} *</label>
                <input type="text" name="name" value="{{ old('name', $business->name) }}" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500">
                @error('name')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Shop Phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $business->phone) }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Currency Symbol') }} *</label>
                    <input type="text" name="currency" value="{{ old('currency', $business->currency) }}" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">{{ __('Email Address') }}</label>
                <input type="email" name="email" value="{{ old('email', $business->email) }}" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">{{ __('Full Address') }}</label>
                <textarea name="address" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-emerald-500">{{ old('address', $business->address) }}</textarea>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">{{ __('Invoice Footer Message') }}</label>
                <input type="text" name="invoice_footer" value="{{ old('invoice_footer', $business->invoice_footer) }}" 
                       placeholder="{{ __('e.g., Thank you for shopping with us. Please visit again!') }}" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="pt-4 border-t border-gray-100 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-save"></i>
                    <span>{{ __('Update Settings') }}</span>
                </button>
            </div>
        </form>
    </div>

    <!-- অ্যাকাউন্ট নিরাপত্তা ও পাসওয়ার্ড পরিবর্তন কার্ড -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6 pb-4 border-b border-gray-100">
            <h3 class="font-bold text-lg text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-indigo-600"></i>
                <span>{{ __('Security & Password Change') }}</span>
            </h3>
            <p class="text-xs text-gray-500 mt-0.5">{{ __('Update your account password regularly to keep your store secure') }}</p>
        </div>

        @if(session('success_password'))
            <div class="mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-3 rounded text-emerald-800 text-xs font-medium">
                {{ session('success_password') }}
            </div>
        @endif

        <form action="{{ route('settings.password') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Current Password') }} *</label>
                    <input type="password" name="current_password" required placeholder="বর্তমান পাসওয়ার্ড লিখুন"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('current_password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('New Password') }} *</label>
                    <input type="password" name="password" required minlength="6" placeholder="কমপক্ষে ৬ অক্ষরের পাসওয়ার্ড"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Confirm New Password') }} *</label>
                    <input type="password" name="password_confirmation" required minlength="6" placeholder="নতুন পাসওয়ার্ডটি পুনরায় দিন"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold shadow transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-key"></i>
                    <span>{{ __('Change Password') }}</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
