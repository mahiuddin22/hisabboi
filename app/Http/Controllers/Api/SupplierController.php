<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('suppliers.view')) {
            return response()->json(['success' => false, 'message' => 'মহাজন তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $query = Supplier::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $suppliers,
            'total_payable' => (float) Supplier::sum('total_payable'),
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('suppliers.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন মহাজন তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'opening_balance' => 'nullable|numeric|min:0',
        ]);

        $supplier = Supplier::create([
            'name' => $request->name,
            'company_name' => $request->company_name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'total_payable' => $request->opening_balance ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'মহাজন/সাপ্লায়ার সফলভাবে যুক্ত হয়েছে।',
            'data' => $supplier,
        ], 201);
    }

    public function show(Request $request, Supplier $supplier)
    {
        if (!$request->user()->hasPermission('suppliers.view')) {
            return response()->json(['success' => false, 'message' => 'মহাজন তথ্য দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $supplier->load(['purchases' => fn ($q) => $q->latest()->take(20)]),
        ]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        if (!$request->user()->hasPermission('suppliers.edit')) {
            return response()->json(['success' => false, 'message' => 'মহাজন তথ্য এডিট করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate(['name' => 'required|string|max:255']);
        $supplier->update($request->only('name', 'company_name', 'phone', 'email', 'address'));

        return response()->json([
            'success' => true,
            'message' => 'সাপ্লায়ার তথ্য আপডেট করা হয়েছে।',
            'data' => $supplier->fresh(),
        ]);
    }

    public function destroy(Request $request, Supplier $supplier)
    {
        if (!$request->user()->hasPermission('suppliers.delete')) {
            return response()->json(['success' => false, 'message' => 'মহাজন মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $supplier->delete();

        return response()->json([
            'success' => true,
            'message' => 'সাপ্লায়ার মুছে ফেলা হয়েছে।',
        ]);
    }
}
