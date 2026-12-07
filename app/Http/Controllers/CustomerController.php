<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customerService)
    {
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('customers.view')) {
            abort(403, 'কাস্টমার তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $result = $this->customerService->list(
            $request->only('search', 'due_status', 'due_only', 'min_due', 'max_due', 'sort'),
            15,
            true
        );

        $customers = $result['customers'];
        $totalCustomerDue = $result['total_due'];
        $totalCustomers = $result['total_customers'];

        return view('customers.index', compact('customers', 'totalCustomerDue', 'totalCustomers'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('customers.create')) {
            abort(403, 'নতুন গ্রাহক যোগ করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'opening_due' => 'nullable|numeric|min:0',
        ]);

        $this->customerService->create($request->only('name', 'phone', 'email', 'address', 'opening_due'));

        return back()->with('success', 'নতুন গ্রাহক সফলভাবে যুক্ত করা হয়েছে।');
    }

    public function show(Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.view')) {
            abort(403, 'কাস্টমারের তথ্য দেখার অনুমতি আপনার নেই।');
        }

        $customer = $this->customerService->show($customer);

        return view('customers.show', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.edit')) {
            abort(403, 'গ্রাহকের তথ্য এডিট করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        $this->customerService->update($customer, $request->only('name', 'phone', 'email', 'address'));

        return back()->with('success', 'কাস্টমার তথ্য আপডেট করা হয়েছে।');
    }

    public function payDue(Request $request, Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.payment')) {
            abort(403, 'বকেয়া টাকা আদায়ের অনুমতি আপনার নেই।');
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
        ], [
            'amount.required' => 'পরিশোধের টাকার পরিমাণ দিন।',
            'payment_date.required' => 'তারিখ দিন।',
        ]);

        try {
            $payment = $this->customerService->payDue(
                $customer,
                auth()->user(),
                $request->only('amount', 'payment_date', 'payment_method', 'transaction_id', 'note')
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $customer->refresh();
        return back()->with('success', '৳ ' . number_format($payment->amount, 2) . ' টাকা বাকি আদায় সফল হয়েছে। বর্তমান বাকি: ৳ ' . number_format($customer->total_due, 2));
    }

    public function destroy(Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.delete')) {
            abort(403, 'গ্রাহক মুছে ফেলার অনুমতি আপনার নেই।');
        }

        if (!$this->customerService->delete($customer)) {
            return back()->with('error', 'এই গ্রাহকের বিক্রয় চালান থাকায় মুছে ফেলা যাবে না।');
        }

        return back()->with('success', 'গ্রাহকের তথ্য সফলভাবে মুছে ফেলা হয়েছে।');
    }
}