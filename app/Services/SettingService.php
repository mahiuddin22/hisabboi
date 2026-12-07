<?php

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

class SettingService
{
    public function updateBusiness(Business $business, array $data, ?UploadedFile $logo = null): Business
    {
        $payload = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'currency' => $data['currency'],
            'invoice_footer' => $data['invoice_footer'] ?? null,
        ];

        if ($logo) {
            $payload['logo'] = $logo->store('logos', 'public');
        }

        $business->update($payload);

        return $business->fresh();
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->update([
            'password' => Hash::make($password),
        ]);
    }
}
