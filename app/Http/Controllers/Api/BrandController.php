<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(private readonly BrandService $brandService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('categories.view')) {
            return response()->json(['success' => false, 'message' => 'ব্র্যান্ড তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->brandService->list(),
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('categories.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন ব্র্যান্ড তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $brand = $this->brandService->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'ব্র্যান্ড সফলভাবে তৈরি হয়েছে।',
            'data' => $brand,
        ], 201);
    }

    public function show(Request $request, Brand $brand)
    {
        if (!$request->user()->hasPermission('categories.view')) {
            return response()->json(['success' => false, 'message' => 'ব্র্যান্ড দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $brand->loadCount('products'),
        ]);
    }

    public function update(Request $request, Brand $brand)
    {
        if (!$request->user()->hasPermission('categories.edit')) {
            return response()->json(['success' => false, 'message' => 'ব্র্যান্ড পরিবর্তন করার অনুমতি আপনার নেই।'], 403);
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $brand = $this->brandService->update($brand, $validated);

        return response()->json([
            'success' => true,
            'message' => 'ব্র্যান্ড আপডেট করা হয়েছে।',
            'data' => $brand,
        ]);
    }

    public function destroy(Request $request, Brand $brand)
    {
        if (!$request->user()->hasPermission('categories.delete')) {
            return response()->json(['success' => false, 'message' => 'ব্র্যান্ড মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $this->brandService->delete($brand);

        return response()->json([
            'success' => true,
            'message' => 'ব্র্যান্ড মুছে ফেলা হয়েছে।',
        ]);
    }
}
