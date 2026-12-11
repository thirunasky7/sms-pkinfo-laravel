<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\WhatsApp\WhatsAppTestHelpers;
use Tests\TestCase;

class SuperAdminPlanTest extends TestCase
{
    use RefreshDatabase, WhatsAppTestHelpers;

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
    }

    private function plan(array $attrs = []): SubscriptionPlan
    {
        return SubscriptionPlan::create($attrs + ['name' => 'Growth', 'sms_limit' => 5000, 'price' => 10, 'duration_days' => 60]);
    }

    public function test_super_admin_can_edit_a_plan(): void
    {
        $plan = $this->plan(['whatsapp_limit' => 100]);
        $this->actingAs($this->superAdmin());

        $this->get(route('super.plans'))->assertOk()->assertSee(route('super.plans.edit', $plan));
        $this->get(route('super.plans.edit', $plan))->assertOk()->assertSee('value="5000"', false);

        $this->patch(route('super.plans.update', $plan), [
            'name' => 'Growth Plus', 'sms_limit' => 9000, 'whatsapp_limit' => '', 'price' => 20,
            'duration_days' => 90, 'is_active' => 0,
        ])->assertRedirect(route('super.plans'))->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame(['Growth Plus', 9000, null, 90, false], [
            $plan->name, (int) $plan->sms_limit, $plan->whatsapp_limit, (int) $plan->duration_days, $plan->is_active,
        ]);
    }

    public function test_super_admin_can_change_a_customers_plan(): void
    {
        $customer = $this->makeCustomer([], ['sms_used' => 40]);
        $old = $customer->activeSubscription()->first();
        $plan = $this->plan();

        $this->actingAs($this->superAdmin())
            ->patch(route('super.users.plan', $customer), ['plan_id' => $plan->id])
            ->assertSessionHasNoErrors();

        $new = $customer->activeSubscription()->first();
        $this->assertSame($plan->id, (int) $new->plan_id);
        $this->assertSame(0, (int) $new->sms_used);
        $this->assertTrue($new->expires_at->isSameDay(now()->addDays(60)));
        $this->assertSame('cancelled', $old->fresh()->status);

        $this->get(route('super.users'))->assertOk()->assertSee('Change plan');
    }

    public function test_inactive_plan_cannot_be_assigned_and_customers_cannot_manage_plans(): void
    {
        $customer = $this->makeCustomer();
        $inactive = $this->plan(['is_active' => false]);

        $this->actingAs($this->superAdmin())
            ->patch(route('super.users.plan', $customer), ['plan_id' => $inactive->id])
            ->assertSessionHasErrors('plan_id');

        $this->actingAs($customer)
            ->patch(route('super.users.plan', $customer), ['plan_id' => $this->plan()->id])
            ->assertForbidden();
        $this->actingAs($customer)->get(route('super.plans.edit', $inactive))->assertForbidden();
    }
}
