@extends('layouts.app')

@section('title', __('Halakhata Event Management'))
@section('header_title', __('Halakhata Event Management'))

@section('content')
<div x-data="{ createModal: false, editModal: false, editEvent: {} }" class="space-y-6">
    <!-- হেডার বার -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-extrabold text-slate-800">{{ __('All Halakhata Events') }}</h2>
            <p class="text-xs text-slate-500">নতুন হালখাতা অনুষ্ঠান তৈরি করুন, লক্ষ্য নির্ধারণ করুন এবং গ্রাহকদের বাকি তালিকা যুক্ত করুন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('halakhata.events') }}" class="flex items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="">{{ __('All Status') }}</option>
                    <option value="upcoming" {{ request('status') === 'upcoming' ? 'selected' : '' }}>Upcoming</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </form>
            <button @click="createModal = true" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> {{ __('Create New Event') }}
            </button>
        </div>
    </div>

    <!-- ইভেন্ট গ্রিড -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($events as $event)
            @php
                $due = (float) ($event->total_initial_due ?? 0);
                $collected = (float) ($event->total_collected ?? 0);
                $rate = $due > 0 ? round(($collected / $due) * 100, 1) : 0;
            @endphp
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-extrabold text-slate-800 text-base">{{ $event->name }}</h3>
                            <p class="text-xs text-slate-500 mt-0.5"><i class="fa-regular fa-calendar mr-1"></i> {{ $event->event_date->format('d M, Y') }}</p>
                        </div>
                        <span class="text-[11px] px-2.5 py-1 rounded-full font-bold uppercase
                            {{ $event->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($event->status === 'upcoming' ? 'bg-amber-100 text-amber-700' : ($event->status === 'completed' ? 'bg-sky-100 text-sky-700' : 'bg-rose-100 text-rose-700')) }}">
                            {{ $event->status }}
                        </span>
                    </div>
                    @if($event->description)
                        <p class="text-xs text-slate-600 mt-2 line-clamp-2">{{ $event->description }}</p>
                    @endif

                    <div class="grid grid-cols-3 gap-2 mt-4 bg-slate-50 rounded-2xl p-3 text-center">
                        <div>
                            <span class="text-[10px] text-slate-500 block">গ্রাহক</span>
                            <span class="font-extrabold text-slate-800 text-sm">{{ $event->event_customers_count }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-500 block">বাকি</span>
                            <span class="font-extrabold text-amber-600 text-sm">৳{{ number_format($due, 0) }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-500 block">আদায়</span>
                            <span class="font-extrabold text-emerald-600 text-sm">৳{{ number_format($collected, 0) }}</span>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="flex justify-between text-[11px] text-slate-500 mb-1">
                            <span>আদায়ের হার</span>
                            <span class="font-bold text-slate-700">{{ $rate }}%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min(100, $rate) }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <a href="{{ route('halakhata.events.show', $event) }}" class="text-xs font-bold text-emerald-600 hover:underline flex items-center gap-1">
                        <i class="fa-solid fa-eye"></i> বিস্তারিত ও গ্রাহক
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="editEvent = { id: {{ $event->id }}, name: @js($event->name), event_date: '{{ $event->event_date->format('Y-m-d') }}', target_amount: '{{ $event->target_amount }}', status: '{{ $event->status }}', description: @js($event->description) }; editModal = true"
                                class="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <form method="POST" action="{{ route('halakhata.events.destroy', $event) }}" onsubmit="return confirm('আপনি কি নিশ্চিতভাবে এই ইভেন্টটি মুছে ফেলতে চান?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-3xl border border-slate-200/80 p-12 text-center">
                <i class="fa-solid fa-calendar-xmark text-4xl text-slate-300 mb-3"></i>
                <p class="text-sm font-bold text-slate-600">কোনো হালখাতা ইভেন্ট পাওয়া যায়নি।</p>
                <button @click="createModal = true" class="mt-3 px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">প্রথম ইভেন্ট তৈরি করুন</button>
            </div>
        @endforelse
    </div>

    <div>{{ $events->links() }}</div>

    <!-- নতুন ইভেন্ট মডাল -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="createModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-extrabold text-slate-800">নতুন হালখাতা ইভেন্ট তৈরি</h3>
                <button @click="createModal = false" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('halakhata.events.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইভেন্টের নাম *</label>
                    <input type="text" name="name" required placeholder="যেমন: পহেলা বৈশাখ হালখাতা ১৪৩৪" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">তারিখ *</label>
                        <input type="date" name="event_date" required value="{{ now()->format('Y-m-d') }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">আদায়ের লক্ষ্য (টাকা)</label>
                        <input type="number" step="0.01" name="target_amount" value="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">স্ট্যাটাস</label>
                    <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="upcoming">Upcoming</option>
                        <option value="active" selected>Active</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">বিবরণ</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" placeholder="অনুষ্ঠান সম্পর্কিত নোট..."></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 bg-emerald-50 p-3 rounded-xl">
                    <input type="checkbox" name="attach_all_due" value="1" checked class="rounded text-emerald-600">
                    <span>বাকি থাকা সকল গ্রাহককে ({{ $dueCustomers->count() }} জন) স্বয়ংক্রিয়ভাবে এই ইভেন্টে যুক্ত করুন</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700">বাতিল</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">সংরক্ষণ করুন</button>
                </div>
            </form>
        </div>
    </div>

    <!-- এডিট ইভেন্ট মডাল -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="editModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-extrabold text-slate-800">ইভেন্ট আপডেট করুন</h3>
                <button @click="editModal = false" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" :action="'/halakhata/events/' + editEvent.id" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইভেন্টের নাম *</label>
                    <input type="text" name="name" x-model="editEvent.name" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">তারিখ *</label>
                        <input type="date" name="event_date" x-model="editEvent.event_date" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">লক্ষ্য (টাকা)</label>
                        <input type="number" step="0.01" name="target_amount" x-model="editEvent.target_amount" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">স্ট্যাটাস</label>
                    <select name="status" x-model="editEvent.status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="upcoming">Upcoming</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">বিবরণ</label>
                    <textarea name="description" rows="2" x-model="editEvent.description" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700">বাতিল</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">আপডেট করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
