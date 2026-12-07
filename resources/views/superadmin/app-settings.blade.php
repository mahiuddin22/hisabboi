@extends('layouts.app')

@section('title', __('Mobile App Settings'))
@section('header_title', __('Mobile App & APK Settings'))

@section('content')
@php
    $hasApk = !empty($appSettings['apk_path']) && \Illuminate\Support\Facades\Storage::disk('local')->exists($appSettings['apk_path']);
    $apkSizeMb = !empty($appSettings['apk_size']) ? number_format(((float) $appSettings['apk_size']) / 1048576, 2) . ' MB' : null;
@endphp

<div class="max-w-4xl mx-auto space-y-6">

    <!-- শীর্ষ নেভিগেশন ও হেডার -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-800 tracking-tight">{{ __('Mobile App Settings') }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Update Android app information and upload the latest APK file for web dashboard users.') }}</p>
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

    @if($errors->any())
        <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-xl text-rose-800 text-xs font-medium shadow-xs space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- বামে: অ্যাপ তথ্য ও APK আপলোড ফর্ম -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h3 class="font-bold text-slate-800 text-sm border-b border-slate-100 pb-3 mb-4 flex items-center gap-2">
                <i class="fa-brands fa-android text-emerald-600 text-base"></i>
                <span>{{ __('App Information & APK Upload') }}</span>
            </h3>

            <form action="{{ route('superadmin.app_settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('App Name') }} *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <i class="fa-solid fa-mobile-screen-button"></i>
                            </span>
                            <input type="text" name="app_name" value="{{ old('app_name', $appSettings['app_name']) }}" required
                                   placeholder="হিসাববই মোবাইল অ্যাপ"
                                   class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl outline-none font-semibold focus:border-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">{{ __('App Version') }} *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <i class="fa-solid fa-code-branch"></i>
                            </span>
                            <input type="text" name="version" value="{{ old('version', $appSettings['version']) }}" required
                                   placeholder="1.0.0"
                                   class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl outline-none font-semibold focus:border-emerald-500">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Minimum Android Version') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <i class="fa-brands fa-android"></i>
                        </span>
                        <input type="text" name="min_android" value="{{ old('min_android', $appSettings['min_android']) }}"
                               placeholder="Android 7.0+"
                               class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-xl outline-none font-semibold focus:border-emerald-500">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('App Description / Release Notes') }}</label>
                    <textarea name="release_notes" rows="3" placeholder="অ্যাপের নতুন ফিচার বা ব্যবহারকারীদের জন্য নির্দেশনা লিখুন..."
                              class="w-full px-3 py-2 border border-slate-300 rounded-xl outline-none focus:border-emerald-500">{{ old('release_notes', $appSettings['release_notes']) }}</textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">{{ __('Upload Mobile App (.apk)') }}</label>
                    <div class="border-2 border-dashed border-slate-300 hover:border-emerald-400 rounded-2xl p-4 bg-slate-50/70 transition-colors">
                        <input type="file" name="apk_file" accept=".apk,application/vnd.android.package-archive"
                               class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                        <p class="text-[11px] text-slate-500 mt-2">
                            <i class="fa-solid fa-circle-info text-emerald-600 mr-1"></i>
                            {{ __('Only .apk files are supported (max 150 MB). Uploading a new APK will replace the previous one.') }}
                        </p>
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" {{ $appSettings['is_active'] ? 'checked' : '' }} class="rounded text-emerald-600 focus:ring-emerald-500">
                        <span>{{ __('Show Mobile App Download section on User Dashboard') }}</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs transition-all flex items-center gap-2">
                        <i class="fa-solid fa-save"></i>
                        <span>{{ __('Save App Settings') }}</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ডানে: বর্তমান APK অবস্থা ও ডাউনলোড প্রিভিউ -->
        <div class="space-y-4">
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 rounded-3xl p-6 text-white shadow-md">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                        <i class="fa-brands fa-android text-lg"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm leading-tight">{{ $appSettings['app_name'] }}</h4>
                        <span class="text-[11px] text-emerald-400 font-semibold">v{{ $appSettings['version'] }}</span>
                    </div>
                </div>

                <div class="space-y-2.5 text-xs text-slate-300 border-t border-slate-700/80 pt-3">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">{{ __('Dashboard Status') }}:</span>
                        @if($appSettings['is_active'])
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px]">{{ __('Active') }}</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 font-bold text-[10px]">{{ __('Hidden') }}</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">{{ __('Android') }}:</span>
                        <span class="font-semibold text-white">{{ $appSettings['min_android'] ?: 'Android 7.0+' }}</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">{{ __('APK File') }}:</span>
                        @if($hasApk)
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px]">{{ __('Uploaded') }}</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 font-bold text-[10px]">{{ __('Not Uploaded') }}</span>
                        @endif
                    </div>

                    @if($hasApk)
                        <div class="pt-2 border-t border-slate-700/60 space-y-1.5 text-[11px]">
                            <p class="truncate text-slate-300" title="{{ $appSettings['apk_filename'] }}">
                                <i class="fa-solid fa-file-zipper text-emerald-400 mr-1"></i>
                                {{ $appSettings['apk_filename'] }}
                            </p>
                            @if($apkSizeMb)
                                <p class="text-slate-400">
                                    <i class="fa-solid fa-hard-drive text-slate-400 mr-1"></i>
                                    {{ __('File Size') }}: <span class="text-white font-semibold">{{ $apkSizeMb }}</span>
                                </p>
                            @endif
                            @if($appSettings['apk_updated_at'])
                                <p class="text-slate-400">
                                    <i class="fa-solid fa-clock text-slate-400 mr-1"></i>
                                    {{ __('Updated') }}: {{ \Carbon\Carbon::parse($appSettings['apk_updated_at'])->format('d M Y, h:i A') }}
                                </p>
                            @endif
                        </div>

                        <div class="pt-3 flex flex-col gap-2">
                            <a href="{{ route('mobile-app.download') }}" class="w-full py-2 px-3 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-xl text-center transition-all flex items-center justify-center gap-2">
                                <i class="fa-solid fa-download"></i>
                                <span>{{ __('Test APK Download') }}</span>
                            </a>

                            <form action="{{ route('superadmin.app_settings.delete_apk') }}" method="POST" onsubmit="return confirm('আপনি কি নিশ্চিতভাবে আপলোড করা APK ফাইলটি মুছে ফেলতে চান?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full py-2 px-3 bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 border border-rose-500/30 font-bold rounded-xl text-center transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-trash-can"></i>
                                    <span>{{ __('Remove APK File') }}</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
