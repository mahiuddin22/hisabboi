<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('categories.view')) {
            return response()->json(['success' => false, 'message' => 'ক্যাটাগরি তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $categories = Category::withCount('products')->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('categories.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন ক্যাটাগরি তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate(['name' => 'required|string|max:255']);

        $category = Category::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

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

        $category->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ক্যাটাগরি আপডেট করা হয়েছে।',
            'data' => $category->fresh(),
        ]);
    }

    public function destroy(Request $request, Category $category)
    {
        if (!$request->user()->hasPermission('categories.delete')) {
            return response()->json(['success' => false, 'message' => 'ক্যাটাগরি মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'ক্যাটাগরি মুছে ফেলা হয়েছে।',
        ]);
    }
}
