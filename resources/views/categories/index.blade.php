@extends('layouts.app')

@section('title', __('Categories'))
@section('header_title', __('Category Management'))

@section('content')
<div class="grid grid-cols-1 {{ auth()->user()->hasPermission('categories.create') ? 'md:grid-cols-3' : '' }} gap-6">
    @if(auth()->user()->hasPermission('categories.create'))
        <!-- বাম পাশ: নতুন ক্যাটাগরি তৈরি -->
        <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm h-fit">
            <h3 class="font-bold text-gray-800 text-sm mb-4 flex items-center gap-2">
                <i class="fa-solid fa-plus-circle text-emerald-600"></i>
                {{ __('Add New Category') }}
            </h3>
            <form action="{{ route('categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Category Name') }} *</label>
                    <input type="text" name="name" placeholder="{{ __('Category Name') }}..." required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">{{ __('Description (Optional)') }}</label>
                    <textarea name="description" rows="2" placeholder="{{ __('Description') }}..." 
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow transition-colors">
                    {{ __('Save') }}
                </button>
            </form>
        </div>
    @endif

    <!-- ডান পাশ: ক্যাটাগরি তালিকা -->
    <div class="{{ auth()->user()->hasPermission('categories.create') ? 'md:col-span-2' : 'w-full' }} bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 text-sm">{{ __('All Categories') }} ({{ $categories->count() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 uppercase font-bold">
                    <tr>
                        <th class="py-3 px-4">{{ __('Category Name') }}</th>
                        <th class="py-3 px-4">{{ __('Total Products') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($categories as $category)
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4 font-bold text-gray-900">{{ $category->name }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                    {{ $category->products_count }} {{ __('Total Products') }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if(auth()->user()->hasPermission('categories.delete'))
                                    <form id="del-cat-{{ $category->id }}" action="{{ route('categories.destroy', $category->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" 
                                                data-title="{{ __('Do you want to delete?') }}"
                                                data-message="{{ $category->name }} {{ __('This data will be permanently deleted.') }}"
                                                data-form="del-cat-{{ $category->id }}"
                                                class="confirm-delete p-1.5 text-rose-600 hover:bg-rose-50 rounded" title="{{ __('Delete') }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-slate-400 text-[10px]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center py-8 text-gray-400">{{ __('No categories found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
