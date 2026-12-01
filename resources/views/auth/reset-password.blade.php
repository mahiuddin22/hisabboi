<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Reset Password') }} - {{ __('menu.app_name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Hind Siliguri', sans-serif; }</style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-950 min-h-screen flex items-center justify-center p-4 relative">
    
    <!-- ভাষা পরিবর্তন টগল -->
    <div class="absolute top-4 right-4 z-20 flex items-center gap-1 bg-white/10 backdrop-blur-md px-3 py-1.5 rounded-full border border-white/20 text-xs">
        <a href="{{ route('language.switch', 'bn') }}" class="px-2 py-0.5 rounded-full font-bold transition-all {{ app()->getLocale() === 'bn' ? 'bg-emerald-500 text-white' : 'text-slate-300 hover:text-white' }}">বাং</a>
        <span class="text-slate-500">|</span>
        <a href="{{ route('language.switch', 'en') }}" class="px-2 py-0.5 rounded-full font-bold transition-all {{ app()->getLocale() === 'en' ? 'bg-emerald-500 text-white' : 'text-slate-300 hover:text-white' }}">EN</a>
    </div>

    <div class="w-full max-w-md">
        <!-- ব্র্যান্ড হেডলাইন -->
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-emerald-500 rounded-2xl mx-auto flex items-center justify-center text-white text-3xl shadow-lg shadow-emerald-500/30 mb-3">
                <i class="fa-solid fa-lock-open"></i>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-wide">{{ __('Set New Password') }}</h1>
            <p class="text-slate-400 text-sm mt-1">{{ __('Enter your new secure password below') }}</p>
        </div>

        <!-- কার্ড -->
        <div class="bg-white rounded-2xl shadow-2xl p-6 sm:p-8">
            <h2 class="text-lg font-bold text-gray-800 mb-6 text-center">{{ __('Change Your Password') }}</h2>

            @if(session('error'))
                <div class="mb-4 bg-rose-50 border-l-4 border-rose-500 p-3 rounded text-rose-700 text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Email Address') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input type="email" name="email" value="{{ old('email', $email) }}" required
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all">
                    </div>
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('New Password') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" name="password" required minlength="6" placeholder="কমপক্ষে ৬ অক্ষরের পাসওয়ার্ড"
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all">
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Confirm New Password') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fa-solid fa-check-double"></i>
                        </span>
                        <input type="password" name="password_confirmation" required minlength="6" placeholder="নতুন পাসওয়ার্ডটি পুনরায় লিখুন"
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all">
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-md hover:shadow-lg transition-all text-sm flex items-center justify-center gap-2">
                    <i class="fa-solid fa-shield-halved"></i>
                    {{ __('Save & Update Password') }}
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-gray-100 text-center">
                <a href="{{ route('login') }}" class="text-xs font-bold text-gray-600 hover:text-emerald-600 flex items-center justify-center gap-1.5 transition-colors">
                    <i class="fa-solid fa-arrow-left text-[11px]"></i>
                    <span>{{ __('Back to Login') }}</span>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
