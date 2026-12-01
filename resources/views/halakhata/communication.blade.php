@extends('layouts.app')

@section('title', __('Halakhata Communication'))
@section('header_title', __('Communication System (SMS, Email & Call)'))

@section('content')
<div x-data="{
        channel: 'sms',
        selectedTemplateId: '',
        subject: '',
        message: '',
        selectedIds: [],
        templates: @js($templates),
        applyTemplate() {
            const tpl = this.templates.find(t => String(t.id) === String(this.selectedTemplateId));
            if (tpl) {
                this.channel = tpl.type;
                this.subject = tpl.subject || '';
                this.message = tpl.body || '';
            }
        },
        toggleAll(e) {
            if (e.target.checked) {
                this.selectedIds = Array.from(document.querySelectorAll('.cust-checkbox')).map(el => el.value);
            } else {
                this.selectedIds = [];
            }
        }
    }" class="space-y-6">

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- বাম: বার্তা রচনা ও প্রিভিউ -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-extrabold text-slate-800">একক / বাল্ক বার্তা পাঠান</h3>
                <div class="flex gap-2">
                    <button type="button" @click="channel = 'sms'" :class="channel === 'sms' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-xl text-xs font-bold">
                        <i class="fa-solid fa-comment-sms mr-1"></i> SMS
                    </button>
                    <button type="button" @click="channel = 'email'" :class="channel === 'email' ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-700'" class="px-3 py-1.5 rounded-xl text-xs font-bold">
                        <i class="fa-solid fa-envelope mr-1"></i> ইমেইল
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('halakhata.communication.send') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="channel" x-model="channel">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">টেমপ্লেট নির্বাচন করুন</label>
                        <select name="template_id" x-model="selectedTemplateId" @change="applyTemplate()" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="">কাস্টম বার্তা লিখুন...</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">[{{ strtoupper($tpl->type) }}] {{ $tpl->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">হালখাতা ইভেন্ট (ঐচ্ছিক)</label>
                        <select name="halakhata_event_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <option value="">কোনো ইভেন্ট নয়</option>
                            @foreach($events as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->name }} ({{ $ev->event_date->format('d M') }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="channel === 'email'" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইমেইল বিষয় (Subject)</label>
                    <input type="text" name="subject" x-model="subject" placeholder="যেমন: {দোকান} - শুভ হালখাতা আমন্ত্রণ" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-700">বার্তা *</label>
                        <span class="text-[11px] text-slate-400">ভেরিয়েবল: {নাম}, {বাকি}, {তারিখ}, {ইভেন্ট}, {দোকান}</span>
                    </div>
                    <textarea name="message" x-model="message" rows="4" required placeholder="আপনার বার্তা লিখুন..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                </div>

                <!-- লাইভ প্রিভিউ -->
                <div x-show="message.length > 0" class="bg-slate-50 rounded-2xl p-3 border border-slate-100">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block mb-1">লাইভ প্রিভিউ (উদাহরণ)</span>
                    <p class="text-xs text-slate-700 whitespace-pre-line" x-text="message.replaceAll('{নাম}', 'রহিম মিয়া').replaceAll('{বাকি}', '২,৫০০').replaceAll('{তারিখ}', '{{ now()->format('d/m/Y') }}').replaceAll('{ইভেন্ট}', 'পহেলা বৈশাখ হালখাতা').replaceAll('{দোকান}', '{{ auth()->user()->business->name ?? config('app.name') }}')"></p>
                </div>

                <!-- গ্রাহক নির্বাচন -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-bold text-slate-700">গ্রাহক নির্বাচন করুন (<span x-text="selectedIds.length"></span> জন নির্বাচিত)</label>
                        <label class="text-xs font-bold text-emerald-600 flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" @change="toggleAll($event)" class="rounded text-emerald-600"> সব সিলেক্ট
                        </label>
                    </div>
                    <div class="max-h-52 overflow-y-auto border border-slate-200 rounded-2xl divide-y divide-slate-100">
                        @foreach($customers as $cust)
                            <label class="flex items-center justify-between px-3 py-2 hover:bg-slate-50 cursor-pointer text-xs">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="customer_ids[]" value="{{ $cust->id }}" x-model="selectedIds" class="cust-checkbox rounded text-emerald-600">
                                    <span class="font-bold text-slate-800">{{ $cust->name }}</span>
                                    <span class="text-slate-400">{{ $cust->phone }} {{ $cust->email ? '• ' . $cust->email : '' }}</span>
                                </span>
                                <span class="font-bold {{ $cust->total_due > 0 ? 'text-rose-600' : 'text-emerald-600' }}">৳{{ number_format($cust->total_due, 0) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                        <i class="fa-solid fa-paper-plane mr-1"></i> বার্তা পাঠান
                    </button>
                </div>
            </form>
        </div>

        <!-- ডান: দ্রুত কল লগ -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs space-y-4">
            <h3 class="font-extrabold text-slate-800 border-b border-slate-100 pb-3">কল লগ সংরক্ষণ (Click-to-Call)</h3>
            <form method="POST" action="{{ route('halakhata.communication.call') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">গ্রাহক *</label>
                    <select name="customer_id" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @foreach($customers as $cust)
                            <option value="{{ $cust->id }}">{{ $cust->name }} ({{ $cust->phone }}) — ৳{{ number_format($cust->total_due, 0) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইভেন্ট (ঐচ্ছিক)</label>
                    <select name="halakhata_event_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        <option value="">সাধারণ</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">কলের ফলাফল</label>
                    <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        <option value="completed">কথা হয়েছে</option>
                        <option value="queued">রিমাইন্ডার / পরে কল</option>
                        <option value="failed">রিসিভ করেনি</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">নোট</label>
                    <textarea name="note" rows="3" placeholder="কথা বলার সারাংশ বা প্রতিশ্রুতির তারিখ..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">
                    <i class="fa-solid fa-phone mr-1"></i> কল লগ সেভ করুন
                </button>
            </form>
        </div>
    </div>

    <!-- যোগাযোগ হিস্ট্রি -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
        <h3 class="font-bold text-slate-800 mb-4">যোগাযোগ হিস্ট্রি ও ডেলিভারি স্ট্যাটাস</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="py-2">সময়</th>
                        <th class="py-2">গ্রাহক</th>
                        <th class="py-2">মাধ্যম</th>
                        <th class="py-2">বার্তা / নোট</th>
                        <th class="py-2">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="py-2.5 text-xs text-slate-500">{{ $log->sent_at?->format('d M, h:i A') ?? $log->created_at->format('d M, h:i A') }}</td>
                            <td class="py-2.5 font-bold text-slate-800">{{ $log->customer?->name }} <span class="text-xs font-normal text-slate-400">({{ $log->recipient }})</span></td>
                            <td class="py-2.5 text-xs font-bold uppercase">{{ $log->channel }}</td>
                            <td class="py-2.5 text-xs text-slate-600 max-w-md truncate">{{ $log->message }}</td>
                            <td class="py-2.5">
                                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase
                                    {{ in_array($log->status, ['sent', 'delivered', 'completed']) ? 'bg-emerald-100 text-emerald-700' : ($log->status === 'queued' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ $log->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-xs text-slate-400">এখনো কোনো যোগাযোগ হিস্ট্রি নেই।</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
