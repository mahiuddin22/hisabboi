<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function list(array $filters = [], int $perPage = 15, bool $withQueryString = false): array
    {
        $query = Customer::query();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['due_status'])) {
            if ($filters['due_status'] === 'with_due') {
                $query->where('total_due', '>', 0);
            } elseif ($filters['due_status'] === 'no_due') {
                $query->where('total_due', '<=', 0);
            }
        } elseif (!empty($filters['due_only'])) {
            $query->where('total_due', '>', 0);
        }

        if (isset($filters['min_due']) && $filters['min_due'] !== '') {
            $query->where('total_due', '>=', (float) $filters['min_due']);
        }

        if (isset($filters['max_due']) && $filters['max_due'] !== '') {
            $query->where('total_due', '<=', (float) $filters['max_due']);
        }

        $sort = $filters['sort'] ?? 'due_desc';
        if ($sort === 'due_asc') {
            $query->orderBy('total_due', 'asc');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('name', 'asc');
        } elseif ($sort === 'latest') {
            $query->latest();
        } else {
            $query->orderBy('total_due', 'desc');
        }

        $customers = $query->paginate($perPage);
        if ($withQueryString) {
            $customers->withQueryString();
        }

        return [
            'customers' => $customers,
            'total_due' => (float) Customer::sum('total_due'),
            'total_customers' => Customer::count(),
        ];
    }

    public function create(array $data): Customer
    {
        return Customer::create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? 'N/A',
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'total_due' => $data['opening_due'] ?? 0,
        ]);
    }

    public function show(Customer $customer): Customer
    {
        return $customer->load([
            'sales' => fn ($q) => $q->latest()->take(20),
            'payments' => fn ($q) => $q->latest()->take(20),
        ]);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? $customer->phone,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        return $customer->fresh();
    }

    public function payDue(Customer $customer, User $user, array $data): CustomerPayment
    {
        $amount = (float) $data['amount'];

        if ($amount > $customer->total_due) {
            throw new \RuntimeException(
                'পরিশোধের পরিমাণ বর্তমান মোট বাকির (৳ ' . number_format($customer->total_due, 2) . ') চেয়ে বেশি হতে পারে না।'
            );
        }

        return DB::transaction(function () use ($customer, $user, $data, $amount) {
            $payment = CustomerPayment::create([
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'amount' => $amount,
                'payment_date' => $data['payment_date'] ?? now()->format('Y-m-d'),
                'payment_method' => $data['payment_method'],
                'transaction_id' => $data['transaction_id'] ?? null,
                'note' => $data['note'] ?? 'বাকি আদায়',
            ]);

            $customer->decrement('total_due', $amount);

            return $payment;
        });
    }

    public function delete(Customer $customer): bool
    {
        if ($customer->sales()->count() > 0) {
            return false;
        }

        $customer->delete();

        return true;
    }
}
