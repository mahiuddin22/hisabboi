<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Create New Store Account') }} - {{ __('menu.app_name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Hind Siliguri', sans-serif; }</style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-950 min-h-screen py-10 px-4 flex items-center justify-center relative">
    
    <!-- ভাষা পরিবর্তন টগল -->
    <div class="absolute top-4 right-4 z-20 flex items-center gap-1 bg-white/10 backdrop-blur-md px-3 py-1.5 rounded-full border border-white/20 text-xs">
        <a href="{{ route('language.switch', 'bn') }}" class="px-2 py-0.5 rounded-full font-bold transition-all {{ app()->getLocale() === 'bn' ? 'bg-emerald-500 text-white' : 'text-slate-300 hover:text-white' }}">বাং</a>
        <span class="text-slate-500">|</span>
        <a href="{{ route('language.switch', 'en') }}" class="px-2 py-0.5 rounded-full font-bold transition-all {{ app()->getLocale() === 'en' ? 'bg-emerald-500 text-white' : 'text-slate-300 hover:text-white' }}">EN</a>
    </div>

    <div class="w-full max-w-lg">
        <div class="text-center mb-6">
            <div class="w-14 h-14 bg-emerald-500 rounded-2xl mx-auto flex items-center justify-center text-white text-2xl shadow-lg mb-2">
                <i class="fa-solid fa-store"></i>
            </div>
            <h1 class="text-2xl font-bold text-white">{{ __('Create New Store Account') }}</h1>
            <p class="text-emerald-400 text-sm font-semibold mt-1">{{ __('14-Day Completely Free Trial (No upfront fee)') }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl p-6 sm:p-8">
            <form action="{{ route('register') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">{{ __('Shop Name') }} *</label>
                    <input type="text" name="shop_name" value="{{ old('shop_name') }}" placeholder="Store Name" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    @error('shop_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">{{ __('Owner Name *') }}</label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="Your Name" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">{{ __('Phone') }} *</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="017xxxxxxxx" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        @error('phone') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">{{ __('Email Address') }} *</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="yourname@gmail.com" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">{{ __('Full Address') }}</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="Road/Market, City" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">{{ __('Password') }} *</label>
                        <input type="password" name="password" placeholder="******" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">{{ __('Confirm Password *') }}</label>
                        <input type="password" name="password_confirmation" placeholder="******" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <div class="bg-emerald-50 p-3 rounded-lg border border-emerald-200 text-xs text-emerald-800">
                    <p class="font-semibold"><i class="fa-solid fa-check-circle mr-1"></i> {{ __('Your store will be ready immediately upon registration.') }}</p>
                </div>

                <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg shadow-md transition-all text-sm flex items-center justify-center gap-2">
                    <i class="fa-solid fa-rocket"></i>
                    {{ __('Start Free Trial') }}
                </button>
            </form>

            <div class="mt-5 text-center text-xs text-gray-600">
                {{ __('Already have an account?') }} 
                <a href="{{ route('login') }}" class="font-bold text-emerald-600 hover:underline">{{ __('Login') }}</a>
            </div>
        </div>
    </div>
</body>
</html>
