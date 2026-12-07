<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Collection;

class BrandService
{
    public function list(): Collection
    {
        return Brand::withCount('products')->latest()->get();
    }

    public function create(array $data): Brand
    {
        return Brand::create([
            'name' => $data['name'],
        ]);
    }

    public function update(Brand $brand, array $data): Brand
    {
        $brand->update([
            'name' => $data['name'],
        ]);

        return $brand->fresh();
    }

    public function delete(Brand $brand): void
    {
        $brand->delete();
    }
}
