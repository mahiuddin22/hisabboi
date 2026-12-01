<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthLoginAndGoogleTest extends TestCase
{
    use DatabaseTransactions;

    private function ensureTrialPlan(): Plan
    {
        return Plan::firstOrCreate(
            ['slug' => 'trial'],
            [
                'name' => 'Free Trial',
                'monthly_price' => 0,
                'yearly_price' => 0,
                'is_active' => true,
            ]
        );
    }

    private function createActiveShopOwner(array $userOverrides = []): array
    {
        $plan = $this->ensureTrialPlan();

        $unique = uniqid();

        $business = Business::create([
            'name' => 'Test Store ' . $unique,
            'slug' => 'test-store-' . $unique,
            'phone' => '017' . rand(10000000, 99999999),
            'email' => "store-{$unique}@example.com",
            'is_active' => true,
        ]);

        Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
            'price' => 0,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(13),
            'status' => 'active',
        ]);

        $user = User::create(array_merge([
            'business_id' => $business->id,
            'name' => 'Shop Owner',
            'email' => "owner-{$unique}@example.com",
            'phone' => '018' . rand(10000000, 99999999),
            'password' => Hash::make('secret123'),
            'role' => 'owner',
            'is_active' => true,
        ], $userOverrides));

        return compact('plan', 'business', 'user');
    }

    public function test_web_login_works_with_email_and_password(): void
    {
        ['user' => $user] = $this->createActiveShopOwner();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_web_login_works_with_phone_and_password(): void
    {
        ['user' => $user] = $this->createActiveShopOwner();

        $response = $this->post('/login', [
            'login' => $user->phone,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_web_login_rejects_wrong_password(): void
    {
        ['user' => $user] = $this->createActiveShopOwner();

        $response = $this->post('/login', [
            'login' => $user->phone,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_web_google_redirect_redirects_to_google_oauth(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        $response = $this->get('/auth/google');

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('client_id=test-client-id', $location);
    }

    public function test_web_google_callback_creates_new_owner_with_trial_and_logs_in(): void
    {
        $this->ensureTrialPlan();

        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        $unique = uniqid();
        $googleId = 'google-uid-' . $unique;
        $googleEmail = "newgoogle-{$unique}@example.com";

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
            ], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => $googleId,
                'email' => $googleEmail,
                'name' => 'Google Owner',
                'picture' => 'https://example.com/avatar.png',
            ], 200),
        ]);

        $response = $this->withSession(['google_oauth_state' => 'valid-state'])
            ->get('/auth/google/callback?state=valid-state&code=auth-code-123');

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', $googleEmail)->first();
        $this->assertNotNull($user);
        $this->assertSame($googleId, $user->google_id);
        $this->assertSame('owner', $user->role);
        $this->assertNotNull($user->business);
        $this->assertTrue($user->business->hasActiveSubscription());
    }

    public function test_api_login_works_with_email_or_phone(): void
    {
        ['user' => $user] = $this->createActiveShopOwner();

        $emailResponse = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);
        $emailResponse->assertOk()->assertJsonPath('success', true)->assertJsonStructure(['token']);

        $phoneResponse = $this->postJson('/api/v1/login', [
            'phone' => $user->phone,
            'password' => 'secret123',
        ]);
        $phoneResponse->assertOk()->assertJsonPath('success', true)->assertJsonStructure(['token']);

        $loginFieldResponse = $this->postJson('/api/v1/login', [
            'login' => $user->phone,
            'password' => 'secret123',
        ]);
        $loginFieldResponse->assertOk()->assertJsonPath('success', true)->assertJsonStructure(['token']);
    }

    public function test_api_google_login_works_with_id_token_for_existing_and_new_users(): void
    {
        ['user' => $existingUser] = $this->createActiveShopOwner();
        $googleId = 'google-uid-existing-' . uniqid();

        config(['services.google.client_id' => 'test-client-id']);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'sub' => $googleId,
                'email' => $existingUser->email,
                'name' => $existingUser->name,
                'picture' => 'https://example.com/pic.jpg',
                'aud' => 'test-client-id',
                'email_verified' => 'true',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/login/google', [
            'id_token' => 'valid-id-token',
            'device_name' => 'Android App',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', $existingUser->email)
            ->assertJsonStructure(['token', 'user', 'business']);

        $this->assertSame($googleId, $existingUser->fresh()->google_id);
    }

    public function test_api_google_login_works_with_access_token_and_creates_new_user(): void
    {
        $this->ensureTrialPlan();

        $unique = uniqid();
        $googleEmail = "apigoogle-{$unique}@example.com";

        Http::fake([
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-uid-api-' . $unique,
                'email' => $googleEmail,
                'name' => 'API Google User',
                'picture' => 'https://example.com/api-avatar.png',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/login/google', [
            'access_token' => 'valid-access-token',
            'shop_name' => 'API Google Shop',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', $googleEmail)
            ->assertJsonPath('business.name', 'API Google Shop')
            ->assertJsonStructure(['token', 'user', 'business']);
    }

    public function test_api_google_login_rejects_invalid_token(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response(['error' => 'invalid_token'], 400),
        ]);

        $response = $this->postJson('/api/v1/login/google', [
            'id_token' => 'invalid-token',
        ]);

        $response->assertStatus(401)->assertJsonPath('success', false);
    }
}
