<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('categories.view')) {
            abort(403, 'ক্যাটাগরি তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $categories = $this->categoryService->list();
        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('categories.create')) {
            abort(403, 'নতুন ক্যাটাগরি তৈরি করার অনুমতি আপনার নেই।');
        }

        $request->validate(['name' => 'required|string|max:255']);
        $this->categoryService->create($request->only('name', 'description'));

        return back()->with('success', 'ক্যাটাগরি সফলভাবে তৈরি হয়েছে।');
    }

    public function update(Request $request, Category $category)
    {
        if (!auth()->user()->hasPermission('categories.edit')) {
            abort(403, 'ক্যাটাগরি পরিবর্তন করার অনুমতি আপনার নেই।');
        }

        $request->validate(['name' => 'required|string|max:255']);
        $this->categoryService->update($category, $request->only('name', 'description'));

        return back()->with('success', 'ক্যাটাগরি আপডেট করা হয়েছে।');
    }

    public function destroy(Category $category)
    {
        if (!auth()->user()->hasPermission('categories.delete')) {
            abort(403, 'ক্যাটাগরি মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $this->categoryService->delete($category);
        return back()->with('success', 'ক্যাটাগরি মুছে ফেলা হয়েছে।');
    }
}
