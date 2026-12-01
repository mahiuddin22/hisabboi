@extends('layouts.app')

@section('title', __('Template Management'))
@section('header_title', __('SMS & Email Template Management'))

@section('content')
<div x-data="{ createModal: false }" class="space-y-6">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-extrabold text-slate-800">বার্তা টেমপ্লেটসমূহ</h2>
            <p class="text-xs text-slate-500">সমর্থিত ভেরিয়েবল: <code class="bg-slate-100 px-1.5 py-0.5 rounded">{নাম}</code>, <code class="bg-slate-100 px-1.5 py-0.5 rounded">{বাকি}</code>, <code class="bg-slate-100 px-1.5 py-0.5 rounded">{পরিশোধ}</code>, <code class="bg-slate-100 px-1.5 py-0.5 rounded">{তারিখ}</code>, <code class="bg-slate-100 px-1.5 py-0.5 rounded">{ইভেন্ট}</code>, <code class="bg-slate-100 px-1.5 py-0.5 rounded">{দোকান}</code></p>
        </div>
        <button @click="createModal = true" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shrink-0">
            <i class="fa-solid fa-plus mr-1"></i> নতুন টেমপ্লেট
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach($templates as $tpl)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-slate-800">{{ $tpl->title }}</h3>
                        <span class="text-[10px] px-2.5 py-1 rounded-full font-bold uppercase {{ $tpl->type === 'sms' ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-sky-700' }}">
                            {{ $tpl->type }}
                        </span>
                    </div>
                    @if($tpl->subject)
                        <p class="text-xs font-bold text-slate-600 mt-1">বিষয়: {{ $tpl->subject }}</p>
                    @endif
                    <p class="text-xs text-slate-600 mt-2 bg-slate-50 p-3 rounded-2xl whitespace-pre-line">{{ $tpl->body }}</p>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <form method="POST" action="{{ route('halakhata.templates.destroy', $tpl) }}" onsubmit="return confirm('টেমপ্লেটটি মুছে ফেলবেন?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold">
                            <i class="fa-solid fa-trash mr-1"></i> মুছুন
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="createModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-extrabold text-slate-800">নতুন টেমপ্লেট তৈরি</h3>
                <button @click="createModal = false" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('halakhata.templates.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ধরন *</label>
                        <select name="type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="sms">SMS</option>
                            <option value="email">Email</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">শিরোনাম *</label>
                        <input type="text" name="title" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইমেইল বিষয় (শুধু ইমেইলের জন্য)</label>
                    <input type="text" name="subject" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">বার্তা *</label>
                    <textarea name="body" rows="4" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" placeholder="প্রিয় {নাম}, আপনার বাকি {বাকি} টাকা..."></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold">বাতিল</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">সংরক্ষণ করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
