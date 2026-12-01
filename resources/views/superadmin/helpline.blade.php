@extends('layouts.app')

@section('title', __('Helpline & Support Settings'))
@section('header_title', __('Helpline & Support Configuration'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- শীর্ষ নেভিগেশন ও হেডার -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-800 tracking-tight">{{ __('Helpline & Support Settings') }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Configure phone, WhatsApp, email, and support hours visible to all shop owners.') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('Back to Dashboard') }}</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-xl text-emerald-800 text-xs font-medium shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- বামে: ফর্ম -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-3 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-headset text-emerald-600"></i>
                <span>{{ __('Edit Helpline Information') }}</span>
            </h3>

            <form action="{{ route('superadmin.helpline.update') }}" method="POST" class="space-y-4 text-xs">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('Helpline Phone Number') }} *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <i class="fa-solid fa-phone"></i>
                            </span>
                            <input type="text" name="phone" value="{{ old('phone', $helpline['phone']) }}" required
                                   placeholder="+880 1700-000000"
                                   class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl outline-none font-semibold focus:border-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('WhatsApp Support Number') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-emerald-500">
                                <i class="fa-brands fa-whatsapp"></i>
                            </span>
                            <input type="text" name="whatsapp" value="{{ old('whatsapp', $helpline['whatsapp']) }}"
                                   placeholder="+880 1700-000000"
                                   class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl outline-none font-semibold focus:border-emerald-500">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('Support Email') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <i class="fa-solid fa-envelope"></i>
                            </span>
                            <input type="email" name="email" value="{{ old('email', $helpline['email']) }}"
                                   placeholder="support@hisabboi.com"
                                   class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl outline-none font-semibold focus:border-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('Support Hours') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <i class="fa-solid fa-clock"></i>
                            </span>
                            <input type="text" name="hours" value="{{ old('hours', $helpline['hours']) }}"
                                   placeholder="সকাল ৯:০০ - রাত ১০:০০ (প্রতিদিন)"
                                   class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl outline-none font-semibold focus:border-emerald-500">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Support Note / Message for Users') }}</label>
                    <textarea name="note" rows="3" placeholder="দোকানদারদের সহায়তার জন্য সংক্ষিপ্ত নির্দেশ বা বার্তা..."
                              class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">{{ old('note', $helpline['note']) }}</textarea>
                </div>

                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" {{ $helpline['is_active'] ? 'checked' : '' }} class="rounded text-emerald-600 focus:ring-emerald-500">
                        <span>{{ __('Show Helpline button and contact info in Shop Owner panel') }}</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs transition-all flex items-center gap-2">
                        <i class="fa-solid fa-save"></i>
                        <span>{{ __('Save Helpline Settings') }}</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ডানে: লাইভ প্রিভিউ কার্ড -->
        <div class="space-y-4">
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 rounded-3xl p-6 text-white shadow-md">
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                        <i class="fa-solid fa-headset text-sm"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm">{{ __('Live Shop Preview') }}</h4>
                        <span class="text-[10px] text-slate-400">{{ __('How users see it') }}</span>
                    </div>
                </div>

                <div class="space-y-3 mt-4 text-xs">
                    <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-[10px] text-slate-400 block">{{ __('Phone Call') }}</span>
                        <a href="tel:{{ $helpline['phone'] }}" class="font-bold text-emerald-400 text-sm hover:underline flex items-center gap-1.5 mt-0.5">
                            <i class="fa-solid fa-phone text-xs"></i>
                            <span>{{ $helpline['phone'] }}</span>
                        </a>
                    </div>

                    @if($helpline['whatsapp'])
                        <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                            <span class="text-[10px] text-slate-400 block">{{ __('WhatsApp Support') }}</span>
                            <span class="font-bold text-teal-300 text-sm flex items-center gap-1.5 mt-0.5">
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                                <span>{{ $helpline['whatsapp'] }}</span>
                            </span>
                        </div>
                    @endif

                    <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-[10px] text-slate-400 block">{{ __('Working Hours') }}</span>
                        <span class="text-slate-200 font-semibold block mt-0.5">{{ $helpline['hours'] }}</span>
                    </div>

                    @if($helpline['email'])
                        <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                            <span class="text-[10px] text-slate-400 block">{{ __('Email') }}</span>
                            <span class="text-slate-300 font-mono block mt-0.5">{{ $helpline['email'] }}</span>
                        </div>
                    @endif
                </div>

                <div class="mt-4 pt-3 border-t border-white/10 flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">{{ __('Status') }}:</span>
                    @if($helpline['is_active'])
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px]">{{ __('Active Online') }}</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 font-bold text-[10px]">{{ __('Hidden') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
