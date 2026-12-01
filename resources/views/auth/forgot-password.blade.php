<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Forgot Password') }} - {{ __('menu.app_name') }}</title>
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
                <i class="fa-solid fa-key"></i>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-wide">{{ __('Password Recovery') }}</h1>
            <p class="text-slate-400 text-sm mt-1">{{ __('Reset your account password via email verification') }}</p>
        </div>

        <!-- কার্ড -->
        <div class="bg-white rounded-2xl shadow-2xl p-6 sm:p-8">
            <h2 class="text-lg font-bold text-gray-800 mb-2 text-center">{{ __('Forgot your password?') }}</h2>
            <p class="text-xs text-gray-500 text-center mb-6">{{ __('Enter your registered email address and we will send you a secure password reset link.') }}</p>

            @if(session('status'))
                <div class="mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-3 rounded text-emerald-800 text-xs font-medium">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                    @if(session('dev_reset_link'))
                        <div class="mt-3 p-2 bg-white rounded border border-emerald-200">
                            <span class="text-[10px] text-gray-500 font-bold block mb-1">🔗 সরাসরি রিসেট লিংক (লোকাল ডেমো):</span>
                            <a href="{{ session('dev_reset_link') }}" class="text-xs text-emerald-700 font-bold hover:underline break-all">
                                {{ session('dev_reset_link') }}
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 bg-rose-50 border-l-4 border-rose-500 p-3 rounded text-rose-700 text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Registered Email Address') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus
                               placeholder="আপনার ইমেইল ঠিকানা লিখুন"
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all">
                    </div>
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-md hover:shadow-lg transition-all text-sm flex items-center justify-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    {{ __('Send Password Reset Link') }}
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
