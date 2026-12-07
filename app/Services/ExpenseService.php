<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Collection;

class ExpenseService
{
    public function list(array $filters = [], int $perPage = 15, bool $withQueryString = false): array
    {
        $query = Expense::with(['category', 'user']);

        if (!empty($filters['search'])) {
            $query->where('title', 'like', "%{$filters['search']}%");
        }

        if (!empty($filters['date'])) {
            $query->where('date', $filters['date']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('date', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('date', '<=', $filters['to_date']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('expense_category_id', $filters['category_id']);
        }

        if (!empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (isset($filters['min_amount']) && $filters['min_amount'] !== '') {
            $query->where('amount', '>=', (float) $filters['min_amount']);
        }

        if (isset($filters['max_amount']) && $filters['max_amount'] !== '') {
            $query->where('amount', '<=', (float) $filters['max_amount']);
        }

        $filteredTotal = (float) (clone $query)->sum('amount');
        $expenses = $query->latest('date')->paginate($perPage);
        if ($withQueryString) {
            $expenses->withQueryString();
        }

        return [
            'expenses' => $expenses,
            'today_expense' => (float) Expense::where('date', now()->format('Y-m-d'))->sum('amount'),
            'month_expense' => (float) Expense::where('date', '>=', now()->startOfMonth()->format('Y-m-d'))->sum('amount'),
            'filtered_total' => $filteredTotal,
        ];
    }

    public function create(array $data, int $userId): Expense
    {
        return Expense::create([
            'expense_category_id' => $data['expense_category_id'] ?? null,
            'user_id' => $userId,
            'title' => $data['title'],
            'amount' => $data['amount'],
            'date' => $data['date'] ?? now()->format('Y-m-d'),
            'payment_method' => $data['payment_method'] ?? 'cash',
            'note' => $data['note'] ?? null,
        ]);
    }

    public function categories(): Collection
    {
        return ExpenseCategory::all();
    }

    public function createCategory(string $name): ExpenseCategory
    {
        return ExpenseCategory::create(['name' => $name]);
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }
}
