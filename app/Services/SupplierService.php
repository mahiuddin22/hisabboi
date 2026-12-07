<?php

namespace App\Services;

use App\Models\Supplier;

class SupplierService
{
    public function list(?string $search = null, int $perPage = 15, bool $withQueryString = false): array
    {
        $query = Supplier::query();

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->latest()->paginate($perPage);
        if ($withQueryString) {
            $suppliers->withQueryString();
        }

        return [
            'suppliers' => $suppliers,
            'total_payable' => (float) Supplier::sum('total_payable'),
        ];
    }

    public function create(array $data): Supplier
    {
        return Supplier::create([
            'name' => $data['name'],
            'company_name' => $data['company_name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'total_payable' => $data['opening_balance'] ?? 0,
        ]);
    }

    public function update(Supplier $supplier, array $data): Supplier
    {
        $fields = array_intersect_key(
            $data,
            array_flip(['name', 'company_name', 'phone', 'email', 'address'])
        );

        $supplier->update($fields);

        return $supplier->fresh();
    }

    public function delete(Supplier $supplier): void
    {
        $supplier->delete();
    }
}
