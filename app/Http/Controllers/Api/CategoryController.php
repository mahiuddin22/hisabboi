<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('categories.view')) {
            return response()->json(['success' => false, 'message' => 'ক্যাটাগরি তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->categoryService->list(),
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('categories.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন ক্যাটাগরি তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate(['name' => 'required|string|max:255']);
        $category = $this->categoryService->create($request->only('name', 'description'));

        return response()->json([
            'success' => true,
            'message' => 'ক্যাটাগরি সফলভাবে তৈরি হয়েছে।',
            'data' => $category,
        ], 201);
    }

    public function show(Request $request, Category $category)
    {
        if (!$request->user()->hasPermission('categories.view')) {
            return response()->json(['success' => false, 'message' => 'ক্যাটাগরি দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $category->loadCount('products'),
        ]);
    }

    public function update(Request $request, Category $category)
    {
        if (!$request->user()->hasPermission('categories.edit')) {
            return response()->json(['success' => false, 'message' => 'ক্যাটাগরি পরিবর্তন করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate(['name' => 'required|string|max:255']);
        $category = $this->categoryService->update($category, $request->only('name', 'description'));

        return response()->json([
            'success' => true,
            'message' => 'ক্যাটাগরি আপডেট করা হয়েছে।',
            'data' => $category,
        ]);
    }

    public function destroy(Request $request, Category $category)
    {
        if (!$request->user()->hasPermission('categories.delete')) {
            return response()->json(['success' => false, 'message' => 'ক্যাটাগরি মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $this->categoryService->delete($category);

        return response()->json([
            'success' => true,
            'message' => 'ক্যাটাগরি মুছে ফেলা হয়েছে।',
        ]);
    }
}
