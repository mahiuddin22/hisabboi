<?php

namespace App\Http\Controllers;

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
        if (!auth()->user()->hasPermission('suppliers.view')) {
            abort(403, 'মহাজন তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $result = $this->supplierService->list($request->input('search'), 15, true);
        $suppliers = $result['suppliers'];
        $totalPayable = $result['total_payable'];

        return view('suppliers.index', compact('suppliers', 'totalPayable'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('suppliers.create')) {
            abort(403, 'নতুন মহাজন তৈরি করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'opening_balance' => 'nullable|numeric|min:0',
        ]);

        $this->supplierService->create(
            $request->only('name', 'company_name', 'phone', 'email', 'address', 'opening_balance')
        );

        return back()->with('success', 'মহাজন/সাপ্লায়ার সফলভাবে যুক্ত হয়েছে।');
    }

    public function update(Request $request, Supplier $supplier)
    {
        if (!auth()->user()->hasPermission('suppliers.edit')) {
            abort(403, 'মহাজন তথ্য এডিট করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $this->supplierService->update(
            $supplier,
            $request->only('name', 'company_name', 'phone', 'email', 'address')
        );

        return back()->with('success', 'সাপ্লায়ার তথ্য আপডেট করা হয়েছে।');
    }

    public function destroy(Supplier $supplier)
    {
        if (!auth()->user()->hasPermission('suppliers.delete')) {
            abort(403, 'মহাজন মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $this->supplierService->delete($supplier);
        return back()->with('success', 'সাপ্লায়ার মুছে ফেলা হয়েছে।');
    }
}
