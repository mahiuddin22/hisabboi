<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenseService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.view')) {
            return response()->json(['success' => false, 'message' => 'দৈনন্দিন খরচের তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $result = $this->expenseService->list(
            $request->only('search', 'date', 'from_date', 'to_date', 'category_id', 'payment_method', 'min_amount', 'max_amount'),
            (int) $request->get('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'data' => $result['expenses'],
            'today_expense' => $result['today_expense'],
            'month_expense' => $result['month_expense'],
            'filtered_total' => $result['filtered_total'],
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.create')) {
            return response()->json(['success' => false, 'message' => 'খরচ এন্ট্রি করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_category_id' => 'nullable|exists:expense_categories,id',
            'date' => 'nullable|date',
        ]);

        $expense = $this->expenseService->create(
            $request->only('expense_category_id', 'title', 'amount', 'date', 'payment_method', 'note'),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'খরচ এন্ট্রি সফল হয়েছে।',
            'data' => $expense->load('category'),
        ], 201);
    }

    public function show(Request $request, Expense $expense)
    {
        if (!$request->user()->hasPermission('expenses.view')) {
            return response()->json(['success' => false, 'message' => 'খরচ দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $expense->load(['category', 'user']),
        ]);
    }

    public function destroy(Request $request, Expense $expense)
    {
        if (!$request->user()->hasPermission('expenses.delete')) {
            return response()->json(['success' => false, 'message' => 'খরচ মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $this->expenseService->delete($expense);

        return response()->json([
            'success' => true,
            'message' => 'খরচটি মুছে ফেলা হয়েছে।',
        ]);
    }

    public function categories(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.view')) {
            return response()->json(['success' => false, 'message' => 'খরচের খাত দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->expenseService->categories(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.create')) {
            return response()->json(['success' => false, 'message' => 'খরচের নতুন খাত তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $category = $this->expenseService->createCategory($validated['name']);

        return response()->json([
            'success' => true,
            'message' => 'খরচের নতুন খাত তৈরি করা হয়েছে।',
            'data' => $category,
        ], 201);
    }
}
