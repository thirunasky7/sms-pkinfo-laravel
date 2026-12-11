<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DevicePairingToken;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\WhatsApp\WhatsAppTestHelpers;
use Tests\TestCase;

class CustomerDeviceSimTest extends TestCase
{
    use RefreshDatabase, WhatsAppTestHelpers;

    public function test_pairing_stores_the_selected_sim(): void
    {
        $user = $this->makeCustomer();
        DevicePairingToken::create(['user_id' => $user->id, 'token' => 'abc', 'expires_at' => now()->addMinutes(5)]);

        $this->postJson('/api/v1/devices/register', [
            'token' => 'abc', 'sim_number' => '+919812345678', 'sim_slot' => 2, 'sim_carrier' => 'Airtel',
        ])->assertStatus(201)->assertJsonPath('device.sim_slot', 2);

        $this->assertDatabaseHas('devices', [
            'user_id' => $user->id, 'sim_number' => '+919812345678', 'sim_slot' => 2, 'sim_carrier' => 'Airtel',
        ]);
    }

    public function test_customer_can_edit_the_device_number(): void
    {
        $user = $this->makeCustomer();
        $device = $this->makeDevice($user);

        $this->actingAs($user)
            ->patch(route('customer.devices.rename', $device), ['name' => 'Shop phone', 'sim_number' => '+91 98765 43210'])
            ->assertSessionHasNoErrors();

        $this->assertSame('+91 98765 43210', $device->fresh()->sim_number);

        $this->actingAs($user)
            ->patch(route('customer.devices.rename', $device), ['name' => 'Shop phone', 'sim_number' => 'not a number'])
            ->assertSessionHasErrors('sim_number');

        $this->actingAs($user)->get(route('customer.devices'))->assertOk()->assertSee('+91 98765 43210');
    }

    public function test_changing_the_sim_in_the_dashboard_reaches_the_device(): void
    {
        $user = $this->makeCustomer();
        [$device, $headers] = $this->makeDeviceWithToken($user, ['sim_slot' => 1, 'sim_carrier' => 'Airtel']);

        $this->actingAs($user)
            ->patch(route('customer.devices.rename', $device), ['name' => 'Phone', 'sim_number' => '9876543210', 'sim_slot' => 2])
            ->assertSessionHasNoErrors();

        $this->assertNull($device->fresh()->sim_carrier);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/devices/heartbeat', [], $headers)
            ->assertOk()
            ->assertJsonPath('device.sim_slot', 2);
    }

    public function test_customer_cannot_edit_another_accounts_device(): void
    {
        $device = $this->makeDevice($this->makeCustomer());

        $this->actingAs($this->makeCustomer())
            ->patch(route('customer.devices.rename', $device), ['name' => 'x', 'sim_number' => '12345'])
            ->assertForbidden();
    }

    public function test_dashboard_and_message_log_hide_incoming_sms(): void
    {
        $user = $this->makeCustomer();
        $base = ['user_id' => $user->id, 'status' => 'delivered'];
        Message::create($base + ['direction' => 'outgoing', 'recipient' => '5551234', 'body' => 'requested-text']);
        Message::create($base + ['direction' => 'incoming', 'sender' => '5550000', 'body' => 'private-text']);

        foreach (['customer.dashboard', 'customer.messages'] as $page) {
            $this->actingAs($user)->get(route($page, ['direction' => 'incoming']))
                ->assertOk()
                ->assertSee('requested-text')
                ->assertDontSee('private-text');
        }
    }
}
