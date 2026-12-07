<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthService
{
    public function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    public function getRedirectUri(): string
    {
        $redirect = (string) config('services.google.redirect', '/auth/google/callback');

        return Str::startsWith($redirect, ['http://', 'https://'])
            ? $redirect
            : url($redirect);
    }

    public function getAuthorizationUrl(string $state): string
    {
        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->getRedirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $query;
    }

    /**
     * Exchange an OAuth2 authorization code for a normalized Google user profile.
     */
    public function getUserFromCode(string $code): ?array
    {
        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->getRedirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (!$tokenResponse->successful()) {
            return null;
        }

        $accessToken = $tokenResponse->json('access_token');
        if (!$accessToken) {
            return null;
        }

        return $this->getUserFromAccessToken($accessToken);
    }

    /**
     * Verify a Google ID token (from mobile/SPA SDKs) and return normalized user profile.
     */
    public function getUserFromIdToken(string $idToken): ?array
    {
        $response = Http::get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $idToken,
        ]);

        if (!$response->successful()) {
            return null;
        }

        $payload = $response->json();
        $configuredClientId = config('services.google.client_id');

        if ($configuredClientId && ($payload['aud'] ?? null) !== $configuredClientId) {
            return null;
        }

        $emailVerified = $payload['email_verified'] ?? true;
        if ($emailVerified === false || $emailVerified === 'false') {
            return null;
        }

        return $this->normalizeProfile($payload);
    }

    /**
     * Fetch and normalize Google user profile using an OAuth2 access token.
     */
    public function getUserFromAccessToken(string $accessToken): ?array
    {
        $response = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (!$response->successful()) {
            return null;
        }

        return $this->normalizeProfile($response->json());
    }

    /**
     * Find an existing user by google_id or email, or create a new shop owner with a 14-day trial.
     */
    public function findOrCreateUser(array $googleUser, ?string $shopName = null): User
    {
        $user = User::where('google_id', $googleUser['id'])
            ->orWhere('email', $googleUser['email'])
            ->first();

        if ($user) {
            $updates = [];
            if (!$user->google_id) {
                $updates['google_id'] = $googleUser['id'];
            }
            if (!empty($googleUser['avatar']) && $user->avatar !== $googleUser['avatar']) {
                $updates['avatar'] = $googleUser['avatar'];
            }
            if (!$user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if (!empty($updates)) {
                $user->update($updates);
            }

            return $user->fresh();
        }

        return DB::transaction(function () use ($googleUser, $shopName) {
            $resolvedShopName = $shopName ?: ($googleUser['name'] . ' Store');

            $business = Business::create([
                'name' => $resolvedShopName,
                'slug' => Str::slug($resolvedShopName) . '-' . rand(100, 999),
                'phone' => null,
                'email' => $googleUser['email'],
                'address' => 'বাংলাদেশ',
                'currency' => '৳',
                'invoice_footer' => 'আমাদের সাথে কেনাকাটা করার জন্য ধন্যবাদ!',
                'is_active' => true,
            ]);

            $trialPlan = Plan::where('slug', 'trial')->first() ?? Plan::first();
            if ($trialPlan) {
                $trialDays = max(1, (int) ($trialPlan->trial_days ?? 14));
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
                'name' => $googleUser['name'],
                'email' => $googleUser['email'],
                'google_id' => $googleUser['id'],
                'avatar' => $googleUser['avatar'],
                'phone' => null,
                'password' => null,
                'role' => 'owner',
                'is_active' => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        });
    }

    private function normalizeProfile(mixed $payload): ?array
    {
        if (!is_array($payload) || empty($payload['sub']) || empty($payload['email'])) {
            return null;
        }

        return [
            'id' => (string) $payload['sub'],
            'email' => (string) $payload['email'],
            'name' => (string) ($payload['name'] ?? Str::before((string) $payload['email'], '@')),
            'avatar' => $payload['picture'] ?? null,
        ];
    }
}
