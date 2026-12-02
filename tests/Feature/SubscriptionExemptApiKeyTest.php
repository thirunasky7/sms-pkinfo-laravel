<?php

namespace Tests\Feature;

use App\Jobs\PushOutgoingSmsToDeviceJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\WhatsApp\WhatsAppTestHelpers;
use Tests\TestCase;

/**
 * API keys listed in SUBSCRIPTION_EXEMPT_API_KEYS (e.g. the AQIVARA demo sites) can send SMS
 * even when the subscription has expired or the SMS limit is reached. Everyone else is unchanged.
 */
class SubscriptionExemptApiKeyTest extends TestCase
{
    use RefreshDatabase, WhatsAppTestHelpers;

    private function expiredCustomer()
    {
        return $this->makeCustomer([], [
            'starts_at' => now()->subDays(40),
            'expires_at' => now()->subDays(10),
            'status' => 'grace',
            'grace_ends_at' => now()->subDays(7),
        ]);
    }

    public function test_expired_subscription_is_blocked_for_normal_keys(): void
    {
        $user = $this->expiredCustomer();
        $this->makeDevice($user);
        [, $headers] = $this->makeApiKey($user);

        $this->postJson('/api/v1/messages/send', ['to' => '+919812345678', 'body' => 'hi'], $headers)
            ->assertStatus(402)
            ->assertJsonPath('message', 'SMS limit reached or subscription expired');
    }

    public function test_exempt_key_sends_with_expired_subscription_and_usage_is_counted(): void
    {
        Queue::fake();
        $user = $this->expiredCustomer();
        $this->makeDevice($user);
        [$key, $headers] = $this->makeApiKey($user);
        config(['services.subscription_exempt_api_keys' => [$key->key]]);

        $this->postJson('/api/v1/messages/send', ['to' => '+919812345678', 'body' => 'hi'], $headers)
            ->assertStatus(202)
            ->assertJsonPath('message.status', 'queued');

        Queue::assertPushed(PushOutgoingSmsToDeviceJob::class);
        $this->assertSame(1, $user->activeSubscription()->first()->sms_used);
    }

    public function test_exempt_key_sends_when_sms_limit_reached(): void
    {
        Queue::fake();
        $user = $this->makeCustomer(['sms_limit' => 1]);
        $user->activeSubscription()->first()->update(['sms_used' => 1]);
        $this->makeDevice($user);
        [$key, $headers] = $this->makeApiKey($user);

        $this->postJson('/api/v1/messages/send', ['to' => '+919812345678', 'body' => 'hi'], $headers)
            ->assertStatus(402);

        config(['services.subscription_exempt_api_keys' => [$key->key]]);
        $this->postJson('/api/v1/messages/send', ['to' => '+919812345678', 'body' => 'hi'], $headers)
            ->assertStatus(202);
    }

    public function test_exempt_key_without_any_subscription_can_send(): void
    {
        Queue::fake();
        $user = $this->expiredCustomer();
        $user->subscriptions()->delete();
        $this->makeDevice($user);
        [$key, $headers] = $this->makeApiKey($user);
        config(['services.subscription_exempt_api_keys' => [$key->key]]);

        $this->postJson('/api/v1/messages/send', ['to' => '+919812345678', 'body' => 'hi'], $headers)
            ->assertStatus(202);
    }

    public function test_exemption_does_not_bypass_wrong_secret_or_suspended_account(): void
    {
        $user = $this->expiredCustomer();
        $this->makeDevice($user);
        [$key, $headers] = $this->makeApiKey($user);
        config(['services.subscription_exempt_api_keys' => [$key->key]]);

        $this->postJson('/api/v1/messages/send', ['to' => '1', 'body' => 'x'], array_merge($headers, ['X-API-Secret' => 'wrong']))
            ->assertStatus(401);

        $user->update(['status' => 'suspended']);
        $this->postJson('/api/v1/messages/send', ['to' => '1', 'body' => 'x'], $headers)
            ->assertStatus(403);
    }

    public function test_other_keys_stay_limited_when_one_key_is_exempt(): void
    {
        $user = $this->expiredCustomer();
        $this->makeDevice($user);
        [$exempt] = $this->makeApiKey($user);
        [, $otherHeaders] = $this->makeApiKey($user);
        config(['services.subscription_exempt_api_keys' => [$exempt->key]]);

        $this->postJson('/api/v1/messages/send', ['to' => '1', 'body' => 'x'], $otherHeaders)
            ->assertStatus(402);
    }
}
