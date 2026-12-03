<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Login') }} - {{ __('menu.app_name') }}</title>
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
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-emerald-500 rounded-2xl mx-auto flex items-center justify-center text-white text-3xl shadow-lg shadow-emerald-500/30 mb-3">
                <i class="fa-solid fa-store"></i>
            </div>
            <h1 class="text-2xl font-bold text-white whitespace-nowrap">{{ __('menu.app_name') }}</h1>
            <p class="text-slate-400 text-sm mt-1">{{ __('Simple accounting for small & medium businesses in Bangladesh') }}</p>
        </div>

        <!-- লগইন কার্ড -->
        <div class="bg-white rounded-2xl shadow-2xl p-6 sm:p-8">
            <h2 class="text-xl font-bold text-gray-800 mb-6 text-center">{{ __('Sign in to your account') }}</h2>

            @if(session('success'))
                <div class="mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-3 rounded text-emerald-800 text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 bg-rose-50 border-l-4 border-rose-500 p-3 rounded text-rose-700 text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('info'))
                <div class="mb-4 bg-blue-50 border-l-4 border-blue-500 p-3 rounded text-blue-700 text-xs font-medium">
                    {{ session('info') }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Email or Phone') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <input type="text" id="emailInput" name="login" value="{{ old('login', old('email', 'owner@store.com')) }}" placeholder="email@example.com / 017xxxxxxxx" required 
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all">
                    </div>
                    @error('login')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                    @error('login_identifier')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">{{ __('Password') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" id="passwordInput" name="password" value="password" required 
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all">
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center text-gray-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 mr-2">
                        {{ __('Remember Me') }}
                    </label>
                    <a href="{{ route('password.request') }}" class="font-bold text-emerald-600 hover:text-emerald-700 hover:underline">
                        {{ __('Forgot Password?') }}
                    </a>
                </div>

                <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-md hover:shadow-lg transition-all text-sm flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    {{ __('Sign In') }}
                </button>
            </form>

            <!-- গুগল দিয়ে লগইন -->
            <div class="mt-5">
                <div class="relative flex items-center justify-center mb-4">
                    <div class="border-t border-gray-200 w-full"></div>
                    <span class="bg-white px-3 text-[11px] font-semibold text-gray-400 uppercase">{{ __('OR') }}</span>
                    <div class="border-t border-gray-200 w-full"></div>
                </div>
                <a href="{{ route('auth.google') }}"
                   class="w-full py-2.5 px-4 bg-white hover:bg-gray-50 text-gray-700 font-semibold rounded-lg border border-gray-300 shadow-sm transition-all text-sm flex items-center justify-center gap-2.5">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.37 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.37 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                    </svg>
                    {{ __('Continue with Google') }}
                </a>
            </div>

            <!-- ১-ক্লিক ডেমো লগইন ক্রেডেনশিয়ালস বাটন -->
            <div class="mt-6 pt-5 border-t border-gray-200">
                <p class="text-xs text-gray-500 font-semibold mb-2 text-center">{{ __('Fill demo credentials for testing:') }}</p>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <button type="button" onclick="fillCreds('owner@store.com', 'password')" class="py-1.5 px-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 rounded font-medium border border-emerald-200 text-center transition-colors">
                        {{ __('Store Owner') }}
                    </button>
                    <button type="button" onclick="fillCreds('cashier@store.com', 'password')" class="py-1.5 px-2 bg-blue-50 hover:bg-blue-100 text-blue-800 rounded font-medium border border-blue-200 text-center transition-colors">
                        {{ __('Cashier') }}
                    </button>
                    <button type="button" onclick="fillCreds('admin@dokan.com', 'password')" class="py-1.5 px-2 bg-purple-50 hover:bg-purple-100 text-purple-800 rounded font-medium border border-purple-200 text-center transition-colors">
                        {{ __('Super Admin') }}
                    </button>
                </div>
            </div>

            <!-- নতুন দোকান রেজিস্ট্রেশন লিংক -->
            <div class="mt-6 text-center text-xs text-gray-600">
                {{ __('Want to register a new store?') }} 
                <a href="{{ route('register') }}" class="font-bold text-emerald-600 hover:underline">{{ __('Start 14-Day Free Trial') }}</a>
            </div>
        </div>
    </div>

    <script>
        function fillCreds(email, password) {
            document.getElementById('emailInput').value = email;
            document.getElementById('passwordInput').value = password;
        }
    </script>
</body>
</html>
