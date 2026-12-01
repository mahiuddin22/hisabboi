<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Subscription Expired') }} - {{ __('Shopkeeper ERP') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Hind Siliguri', sans-serif; }</style>
</head>
<body class="bg-slate-900 min-h-screen py-10 px-4 flex items-center justify-center relative">
    
    <!-- ভাষা পরিবর্তন টগল -->
    <div class="absolute top-4 right-4 z-20 flex items-center gap-1 bg-white/10 backdrop-blur-md px-3 py-1.5 rounded-full border border-white/20 text-xs">
        <a href="{{ route('language.switch', 'bn') }}" class="px-2 py-0.5 rounded-full font-bold transition-all {{ app()->getLocale() === 'bn' ? 'bg-emerald-500 text-white' : 'text-slate-300 hover:text-white' }}">বাং</a>
        <span class="text-slate-500">|</span>
        <a href="{{ route('language.switch', 'en') }}" class="px-2 py-0.5 rounded-full font-bold transition-all {{ app()->getLocale() === 'en' ? 'bg-emerald-500 text-white' : 'text-slate-300 hover:text-white' }}">EN</a>
    </div>

    <div class="w-full max-w-xl bg-white rounded-3xl shadow-2xl p-6 sm:p-10 text-center">
        
        <div class="w-20 h-20 bg-amber-100 text-amber-600 rounded-3xl mx-auto flex items-center justify-center text-3xl mb-4 shadow-sm animate-bounce">
            <i class="fa-solid fa-hourglass-end"></i>
        </div>

        <h1 class="text-2xl font-bold text-gray-900">{{ __('Your subscription has expired!') }}</h1>
        <p class="text-gray-500 text-sm mt-2">
            '{{ $business->name }}' - {{ __('Your data is completely safe. Please renew your package to continue using the software.') }}
        </p>

        <!-- প্যাকেজ রিনিউ ফরম -->
        <div class="mt-8 text-left border-t border-gray-100 pt-6">
            <form action="{{ route('subscription.purchase') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Choose Package') }}</label>
                    <select name="plan_id" class="w-full p-2.5 border border-gray-300 rounded-xl text-sm outline-none font-semibold">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} - ৳{{ number_format($plan->monthly_price, 0) }}{{ __('/ month') }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">{{ __('Cycle') }}</label>
                        <select name="billing_cycle" class="w-full p-2 border border-gray-300 rounded-lg outline-none">
                            <option value="monthly">{{ __('Monthly') }}</option>
                            <option value="yearly">{{ __('Yearly') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">{{ __('Payment Method') }}</label>
                        <select name="payment_method" class="w-full p-2 border border-gray-300 rounded-lg outline-none">
                            <option value="bkash">{{ __('bKash') }}</option>
                            <option value="nagad">{{ __('Nagad') }}</option>
                        </select>
                    </div>
                </div>

                <div class="p-3 bg-emerald-50 rounded-xl text-emerald-800 text-xs">
                    <p class="font-bold">{{ __('1. bKash / Nagad Personal Number:') }} <span class="font-mono text-sm">01700000000</span></p>
                    <p class="text-[11px] mt-0.5">{{ __('2. Send the exact amount above and enter TrxID below.') }}</p>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">{{ __('Transaction ID (TrxID) *') }}</label>
                    <input type="text" name="transaction_id" required placeholder="BKXXXXXXXX" class="w-full p-2.5 border border-gray-300 rounded-xl font-mono uppercase text-sm outline-none">
                </div>

                <button type="submit" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-lg transition-colors text-sm">
                    {{ __('Renew & Activate Package') }}
                </button>
            </form>

            <form action="{{ route('logout') }}" method="POST" class="mt-4 text-center">
                @csrf
                <button type="submit" class="text-xs text-gray-500 hover:text-rose-600 font-bold">
                    <i class="fa-solid fa-right-from-bracket mr-1"></i>{{ __('Logout') }}
                </button>
            </form>
        </div>

    </div>
</body>
</html>
