<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Plan;
use App\Models\StaffActivity;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthService
{
    public function attemptCredentialsLogin(string $identifier, string $password): ?User
    {
        $identifier = trim($identifier);
        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->orWhere('email', $identifier)->first();

        if ($user && $user->password && Hash::check($password, $user->password)) {
            return $user;
        }

        return null;
    }

    public function recordLoginActivity(User $user, ?string $ip, ?string $userAgent): void
    {
        if ($user->isSuperAdmin() || !$user->business_id) {
            return;
        }

        StaffActivity::create([
            'user_id' => $user->id,
            'business_id' => $user->business_id,
            'logged_in_at' => now(),
            'last_seen_at' => now(),
            'ip_address' => $ip,
            'user_agent' => $userAgent,
        ]);
    }

    public function recordLogoutActivity(?User $user): void
    {
        if (!$user || $user->isSuperAdmin() || !$user->business_id) {
            return;
        }

        $activity = StaffActivity::where('user_id', $user->id)
            ->whereNull('logged_out_at')
            ->latest('logged_in_at')
            ->first();

        if ($activity) {
            $activity->update([
                'logged_out_at' => now(),
                'last_seen_at' => now(),
            ]);
        }
    }

    public function registerBusinessOwner(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $business = Business::create([
                'name' => $data['shop_name'],
                'slug' => Str::slug($data['shop_name']) . '-' . rand(100, 999),
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'] ?? 'বাংলাদেশ',
                'currency' => '৳',
                'invoice_footer' => 'আমাদের সাথে কেনাকাটা করার জন্য ধন্যবাদ!',
                'is_active' => true,
            ]);

            $trialPlan = Plan::where('slug', 'trial')->first() ?? Plan::first();
            $trialDays = $trialPlan ? max(1, (int) ($trialPlan->trial_days ?? 14)) : 14;
            if ($trialPlan) {
                Subscription::create([
                    'business_id' => $business->id,
                    'plan_id' => $trialPlan->id,
                    'billing_cycle' => 'trial',
                    'price' => 0,
                    'starts_at' => now(),
                    'ends_at' => now()->addDays($trialDays),
                    'status' => 'active',
                    'notes' => "{$trialDays} দিনের বিনামূল্যে ট্রায়াল প্যাকেজ",
                ]);
            }

            $user = User::create([
                'business_id' => $business->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'owner',
                'is_active' => true,
            ]);

            return [
                'business' => $business,
                'user' => $user,
                'trial_days' => $trialDays,
            ];
        });
    }

    public function sendPasswordResetLink(string $email): ?array
    {
        $user = User::where('email', $email)->first();
        if (!$user) {
            return null;
        }

        $rawToken = Str::random(64);
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($rawToken),
            'created_at' => now(),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $rawToken,
            'email' => $user->email,
        ]);

        try {
            Mail::send('emails.password-reset', [
                'user' => $user,
                'resetUrl' => $resetUrl,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject('পাসওয়ার্ড রিসেট লিংক - HisabBoi (হিসাববই)');
            });
        } catch (\Throwable $e) {
            Log::warning('Password reset mail failed: ' . $e->getMessage());
        }

        return [
            'raw_token' => $rawToken,
            'reset_url' => $resetUrl,
        ];
    }

    public function resetPassword(string $email, string $token, string $newPassword): void
    {
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record) {
            throw new \RuntimeException('পাসওয়ার্ড রিসেটের অনুরোধটি খুঁজে পাওয়া যায়নি অথবা ইতোমধ্যে ব্যবহৃত হয়েছে।', 422);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            throw new \RuntimeException('রিসেট টোকেনের মেয়াদ শেষ হয়ে গেছে। দয়া করে পুনরায় চেষ্টা করুন।', 422);
        }

        if (!Hash::check($token, $record->token)) {
            throw new \RuntimeException('অবৈধ বা অকার্যকর পাসওয়ার্ড রিসেট টোকেন।', 422);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            throw new \RuntimeException('কোনো ব্যবহারকারী খুঁজে পাওয়া যায়নি।', 404);
        }

        $user->update(['password' => Hash::make($newPassword)]);
        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }
}
