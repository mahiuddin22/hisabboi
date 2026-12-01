<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('suppliers.view')) {
            abort(403, 'মহাজন তালিকা দেখার অনুমতি আপনার নেই।');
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

        $suppliers = $query->latest()->paginate(15)->withQueryString();
        $totalPayable = Supplier::sum('total_payable');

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

        Supplier::create([
            'name' => $request->name,
            'company_name' => $request->company_name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'total_payable' => $request->opening_balance ?? 0,
        ]);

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

        $supplier->update($request->only('name', 'company_name', 'phone', 'email', 'address'));

        return back()->with('success', 'সাপ্লায়ার তথ্য আপডেট করা হয়েছে।');
    }

    public function destroy(Supplier $supplier)
    {
        if (!auth()->user()->hasPermission('suppliers.delete')) {
            abort(403, 'মহাজন মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $supplier->delete();
        return back()->with('success', 'সাপ্লায়ার মুছে ফেলা হয়েছে।');
    }
}
