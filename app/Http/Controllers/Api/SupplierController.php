<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\SupplierService;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function __construct(private readonly SupplierService $supplierService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('suppliers.view')) {
            return response()->json(['success' => false, 'message' => 'মহাজন তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $result = $this->supplierService->list(
            $request->input('search'),
            (int) $request->get('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => $result['suppliers'],
            'total_payable' => $result['total_payable'],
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

        $supplier = $this->supplierService->create(
            $request->only('name', 'company_name', 'phone', 'email', 'address', 'opening_balance')
        );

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
        $supplier = $this->supplierService->update(
            $supplier,
            $request->only('name', 'company_name', 'phone', 'email', 'address')
        );

        return response()->json([
            'success' => true,
            'message' => 'সাপ্লায়ার তথ্য আপডেট করা হয়েছে।',
            'data' => $supplier,
        ]);
    }

    public function destroy(Request $request, Supplier $supplier)
    {
        if (!$request->user()->hasPermission('suppliers.delete')) {
            return response()->json(['success' => false, 'message' => 'মহাজন মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $this->supplierService->delete($supplier);

        return response()->json([
            'success' => true,
            'message' => 'সাপ্লায়ার মুছে ফেলা হয়েছে।',
        ]);
    }
}
