<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(private readonly BrandService $brandService)
    {
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('categories.view')) {
            abort(403, 'ব্র্যান্ড তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $brands = $this->brandService->list();
        return view('brands.index', compact('brands'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('categories.create')) {
            abort(403, 'নতুন ব্র্যান্ড তৈরি করার অনুমতি আপনার নেই।');
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $this->brandService->create($validated);

        return back()->with('success', 'ব্র্যান্ড সফলভাবে তৈরি হয়েছে।');
    }

    public function update(Request $request, Brand $brand)
    {
        if (!auth()->user()->hasPermission('categories.edit')) {
            abort(403, 'ব্র্যান্ড পরিবর্তন করার অনুমতি আপনার নেই।');
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $this->brandService->update($brand, $validated);

        return back()->with('success', 'ব্র্যান্ড আপডেট করা হয়েছে।');
    }

    public function destroy(Brand $brand)
    {
        if (!auth()->user()->hasPermission('categories.delete')) {
            abort(403, 'ব্র্যান্ড মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $this->brandService->delete($brand);
        return back()->with('success', 'ব্র্যান্ড মুছে ফেলা হয়েছে।');
    }
}
