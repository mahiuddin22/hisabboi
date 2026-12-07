<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
        if (!$request->user()->hasPermission('customers.view')) {
            return response()->json(['success' => false, 'message' => 'কাস্টমার তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $filters = $request->only('search', 'due_status', 'min_due', 'max_due', 'sort');
        $filters['due_only'] = $request->boolean('due_only', false);

        $result = $this->customerService->list($filters, (int) $request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $result['customers'],
            'total_due' => $result['total_due'],
            'total_customers' => $result['total_customers'],
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('customers.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন গ্রাহক যোগ করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'opening_due' => 'nullable|numeric|min:0',
        ]);

        $customer = $this->customerService->create($request->only('name', 'phone', 'email', 'address', 'opening_due'));

        return response()->json([
            'success' => true,
            'message' => 'নতুন গ্রাহক সফলভাবে যুক্ত করা হয়েছে।',
            'data' => $customer,
        ], 201);
    }

    public function show(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.view')) {
            return response()->json(['success' => false, 'message' => 'কাস্টমারের তথ্য দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->customerService->show($customer),
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.edit')) {
            return response()->json(['success' => false, 'message' => 'গ্রাহকের তথ্য এডিট করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
        ]);

        $customer = $this->customerService->update($customer, $request->only('name', 'phone', 'email', 'address'));

        return response()->json([
            'success' => true,
            'message' => 'কাস্টমার তথ্য আপডেট করা হয়েছে।',
            'data' => $customer,
        ]);
    }

    public function payDue(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.payment')) {
            return response()->json(['success' => false, 'message' => 'বকেয়া টাকা আদায়ের অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
            'payment_date' => 'nullable|date',
        ]);

        try {
            $data = $request->only('amount', 'payment_date', 'payment_method', 'transaction_id', 'note');
            $data['note'] = $data['note'] ?? 'API থেকে বাকি আদায়';

            $payment = $this->customerService->payDue($customer, $request->user(), $data);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'বাকি আদায় সফল হয়েছে।',
            'new_due_balance' => (float) $customer->fresh()->total_due,
            'payment' => $payment,
        ]);
    }

    public function destroy(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.delete')) {
            return response()->json(['success' => false, 'message' => 'গ্রাহক মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        if (!$this->customerService->delete($customer)) {
            return response()->json([
                'success' => false,
                'message' => 'এই গ্রাহকের বিক্রয় চালান থাকায় মুছে ফেলা যাবে না।',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'গ্রাহকের তথ্য সফলভাবে মুছে ফেলা হয়েছে।',
        ]);
    }
}
