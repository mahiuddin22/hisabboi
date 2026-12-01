@extends('layouts.app')

@section('title', __('Language & Translation Management'))
@section('header_title', __('Language & Translation Management'))

@section('content')
<div class="space-y-6" x-data="languageManager()">

    <!-- শীর্ষ হেডার ও অ্যাকশন -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-black text-slate-800 tracking-tight">{{ __('Language & Translation Management') }}</h2>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    {{ $totalKeys }} {{ __('Total Keys') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">সিস্টেমের ইংরেজি (en.json) এবং বাংলা (bn.json) অনুবাদের টেক্সটসমূহ এখান থেকে সরাসরি এডিট ও সংরক্ষণ করুন।</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>{{ __('Back to Dashboard') }}</span>
            </a>
            <button @click="openAddModal()" type="button" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>{{ __('Add New Key') }}</span>
            </button>
        </div>
    </div>

    <!-- স্ট্যাটাস মেট্রিক্স -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Translation Keys') }}</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-font"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-slate-800 mt-2">{{ $totalKeys }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">মোট সিস্টেম অনুবাদ শব্দগুচ্ছ</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-purple-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-purple-700 uppercase">বাংলা অনুবাদ (bn.json)</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-language"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-purple-700 mt-2">{{ $totalBn }}</h3>
            <p class="text-[11px] text-purple-500 mt-1">বাংলা ভাষায় অনুদিত টেক্সট</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-blue-200 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-blue-700 uppercase">ইংরেজি অনুবাদ (en.json)</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-globe"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-blue-700 mt-2">{{ $totalEn }}</h3>
            <p class="text-[11px] text-blue-500 mt-1">ইংরেজি ভাষায় কনফিগার করা টেক্সট</p>
        </div>
    </div>

    <!-- ফিল্টার ও সার্চ বার -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form action="{{ route('superadmin.languages') }}" method="GET" class="flex flex-col md:flex-row items-center justify-between gap-3">
            <div class="relative flex-1 w-full">
                <input type="text" name="search" value="{{ $search }}" placeholder="যেকোনো ইংরেজি শব্দ, বাংলা অর্থ বা কি (Key) সার্চ করুন..."
                       class="w-full pl-9 pr-4 py-2.5 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-emerald-500">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-3.5 text-slate-400 text-xs"></i>
            </div>

            <div class="flex items-center gap-2 w-full md:w-auto">
                <select name="locale" class="py-2.5 px-3 border border-slate-200 rounded-xl text-xs outline-none bg-white font-medium">
                    <option value="all" {{ $localeFilter === 'all' ? 'selected' : '' }}>উভয় ভাষা (English & Bangla)</option>
                    <option value="bn" {{ $localeFilter === 'bn' ? 'selected' : '' }}>বাংলা ফিল্টার (bn.json)</option>
                    <option value="en" {{ $localeFilter === 'en' ? 'selected' : '' }}>ইংরেজি ফিল্টার (en.json)</option>
                </select>

                <button type="submit" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold transition-colors shrink-0">
                    {{ __('Filter') }}
                </button>

                @if($search || $localeFilter !== 'all')
                    <a href="{{ route('superadmin.languages') }}" class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors shrink-0" title="{{ __('Reset') }}">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- অনুবাদ তালিকা টেবিল -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-spell-check text-emerald-600"></i>
                <h3 class="font-bold text-slate-800 text-sm">অনুবাদ তালিকা ও সরাসরি এডিট</h3>
            </div>
            <span class="text-xs text-slate-400 font-medium">
                {{ __('Showing') }} {{ $translations->firstItem() ?? 0 }}-{{ $translations->lastItem() ?? 0 }} {{ __('of') }} {{ $translations->total() }} {{ __('items') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4 w-1/4">সিস্টেম কি (Original Key)</th>
                        <th class="py-3 px-4 w-1/3">English Text (en.json)</th>
                        <th class="py-3 px-4 w-1/3">বাংলা অনুবাদ (bn.json)</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($translations as $item)
                        <tr class="hover:bg-slate-50/70 transition-colors" x-data="{
                            key: '{{ addslashes($item['key']) }}',
                            en: '{{ addslashes($item['en']) }}',
                            bn: '{{ addslashes($item['bn']) }}',
                            saving: false,
                            saved: false,
                            saveTranslation() {
                                this.saving = true;
                                this.saved = false;
                                fetch('{{ route('superadmin.languages.update_single') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                        'Accept': 'application/json'
                                    },
                                    body: JSON.stringify({ key: this.key, en: this.en, bn: this.bn })
                                })
                                .then(res => res.json())
                                .then(data => {
                                    this.saving = false;
                                    if(data.success) {
                                        this.saved = true;
                                        setTimeout(() => { this.saved = false; }, 2500);
                                    }
                                })
                                .catch(() => { this.saving = false; });
                            }
                        }">
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-700 align-top">
                                <div class="bg-slate-100 rounded-lg p-2 font-bold break-all border border-slate-200/80 text-slate-800">
                                    {{ $item['key'] }}
                                </div>
                            </td>

                            <td class="py-3.5 px-4 align-top">
                                <textarea x-model="en" rows="2"
                                          class="w-full px-3 py-1.5 border border-slate-200 rounded-xl text-xs outline-none focus:border-blue-500 font-medium bg-white focus:ring-1 focus:ring-blue-400"></textarea>
                            </td>

                            <td class="py-3.5 px-4 align-top">
                                <textarea x-model="bn" rows="2"
                                          class="w-full px-3 py-1.5 border border-slate-200 rounded-xl text-xs outline-none focus:border-emerald-500 font-medium bg-white focus:ring-1 focus:ring-emerald-400 text-slate-900"></textarea>
                            </td>

                            <td class="py-3.5 px-4 text-right align-middle whitespace-nowrap">
                                <button type="button" @click="saveTranslation()"
                                        :disabled="saving"
                                        class="px-3 py-1.5 rounded-xl font-bold text-xs transition-all shadow-xs flex items-center gap-1.5 ml-auto"
                                        :class="saved ? 'bg-emerald-600 text-white' : 'bg-slate-100 hover:bg-emerald-600 hover:text-white text-slate-700'">
                                    <template x-if="saving">
                                        <i class="fa-solid fa-spinner fa-spin"></i>
                                    </template>
                                    <template x-if="!saving && saved">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </template>
                                    <template x-if="!saving && !saved">
                                        <i class="fa-solid fa-floppy-disk"></i>
                                    </template>
                                    <span x-text="saved ? 'সংরক্ষিত!' : 'সেভ'"></span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-language text-3xl mb-2 text-slate-300"></i>
                                <p>কোনো অনুবাদের কি খুঁজে পাওয়া যায়নি।</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($translations->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $translations->links() }}
            </div>
        @endif
    </div>

    <!-- নতুন অনুবাদ কি যোগ করার মডাল -->
    <div x-show="showAddModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden my-8"
             @click.away="showAddModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-base">নতুন অনুবাদের শব্দ / কি যোগ করুন</h3>
                </div>
                <button @click="showAddModal = false" type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('superadmin.languages.add_key') }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">সিস্টেম কি (Key) *</label>
                    <input type="text" name="key" required placeholder="উদাঃ Welcome Back বা Customer Phone"
                           class="w-full px-3 py-2.5 border border-slate-300 rounded-xl outline-none focus:border-emerald-500 font-mono font-semibold">
                    <p class="text-[10px] text-slate-400 mt-1">এটি কোডে `__('Key')` হিসেবে ব্যবহৃত মূল টেক্সট বা আইডি।</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">English Text (en.json)</label>
                    <input type="text" name="en" placeholder="English version..."
                           class="w-full px-3 py-2.5 border border-slate-300 rounded-xl outline-none focus:border-emerald-500 font-medium">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">বাংলা অনুবাদ (bn.json) *</label>
                    <input type="text" name="bn" required placeholder="বাংলা অনুবাদ লিখুন..."
                           class="w-full px-3 py-2.5 border border-slate-300 rounded-xl outline-none focus:border-emerald-500 font-medium text-slate-900">
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" @click="showAddModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-slate-700 font-bold hover:bg-slate-50 transition-colors">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-sm transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>অনুবাদ যোগ করুন</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
function languageManager() {
    return {
        showAddModal: false,
        openAddModal() {
            this.showAddModal = true;
        }
    };
}
</script>
@endsection
