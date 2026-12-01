<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        if (!auth()->user()->hasPermission('categories.view')) {
            abort(403, 'ক্যাটাগরি তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $categories = Category::withCount('products')->latest()->get();
        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('categories.create')) {
            abort(403, 'নতুন ক্যাটাগরি তৈরি করার অনুমতি আপনার নেই।');
        }

        $request->validate(['name' => 'required|string|max:255']);

        Category::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return back()->with('success', 'ক্যাটাগরি সফলভাবে তৈরি হয়েছে।');
    }

    public function update(Request $request, Category $category)
    {
        if (!auth()->user()->hasPermission('categories.edit')) {
            abort(403, 'ক্যাটাগরি পরিবর্তন করার অনুমতি আপনার নেই।');
        }

        $request->validate(['name' => 'required|string|max:255']);
        $category->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return back()->with('success', 'ক্যাটাগরি আপডেট করা হয়েছে।');
    }

    public function destroy(Category $category)
    {
        if (!auth()->user()->hasPermission('categories.delete')) {
            abort(403, 'ক্যাটাগরি মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $category->delete();
        return back()->with('success', 'ক্যাটাগরি মুছে ফেলা হয়েছে।');
    }
}
