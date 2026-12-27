<?php

namespace Tests\Feature;

use App\Models\BillingAuditLog;
use App\Models\PlatformStaff;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSubscriptionPlanTest extends TestCase
{
    use RefreshDatabase;

    private function platformAdmin(): PlatformStaff
    {
        return PlatformStaff::create([
            'name' => 'EES Tech GH Admin',
            'email' => 'platform-admin-' . uniqid() . '@example.test',
            'password' => 'test-password',
            'is_active' => true,
        ]);
    }

    private function plan(array $overrides = []): SubscriptionPlan
    {
        return SubscriptionPlan::create(array_merge([
            'name' => 'Standard',
            'slug' => 'standard-' . uniqid(),
            'description' => 'Standard plan',
            'billing_interval' => 'monthly',
            'price' => '100.0000',
            'currency' => 'GHS',
            'trial_days' => 7,
            'features' => ['reports' => true],
            'limits' => ['users' => 5],
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    public function test_platform_admin_can_view_subscription_plan_directory(): void
    {
        $admin = $this->platformAdmin();
        $plan = $this->plan();

        $this->actingAs($admin, 'platform')
            ->get(route('platform.subscription-plans.index'))
            ->assertOk()
            ->assertSee($plan->name)
            ->assertSee('Create Plan');
    }

    public function test_non_platform_user_cannot_access_plan_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.subscription-plans.index'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_create_plan_and_audit_it(): void
    {
        $admin = $this->platformAdmin();

        $response = $this->actingAs($admin, 'platform')->post(
            route('platform.subscription-plans.store'),
            [
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'For growing businesses',
                'billing_interval' => 'monthly',
                'price' => '250.0000',
                'currency' => 'ghs',
                'trial_days' => 14,
                'features_json' => '{"reports":true,"inventory":true}',
                'limits_json' => '{"branches":3,"users":10}',
                'is_active' => 1,
                'sort_order' => 2,
            ]
        );

        $plan = SubscriptionPlan::where('slug', 'professional')->firstOrFail();

        $response->assertRedirect(route('platform.subscription-plans.edit', $plan));

        $this->assertSame('GHS', $plan->currency);
        $this->assertSame(['reports' => true, 'inventory' => true], $plan->features);
        $this->assertSame(['branches' => 3, 'users' => 10], $plan->limits);

        $this->assertDatabaseHas('billing_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'subscription_plan.created',
            'target_type' => SubscriptionPlan::class,
            'target_id' => $plan->id,
        ]);
    }

    public function test_plan_creation_rejects_duplicate_slug_currency_and_interval(): void
    {
        $admin = $this->platformAdmin();
        $this->plan([
            'name' => 'Existing Standard',
            'slug' => 'standard',
            'currency' => 'GHS',
            'billing_interval' => 'monthly',
        ]);

        $this->actingAs($admin, 'platform')
            ->from(route('platform.subscription-plans.create'))
            ->post(route('platform.subscription-plans.store'), [
                'name' => 'Another Standard',
                'slug' => 'standard',
                'billing_interval' => 'monthly',
                'price' => '120.0000',
                'currency' => 'ghs',
                'trial_days' => 0,
                'features_json' => '',
                'limits_json' => '',
                'is_active' => 1,
                'sort_order' => 1,
            ])
            ->assertRedirect(route('platform.subscription-plans.create'))
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('subscription_plans', 1);
    }

    public function test_platform_admin_can_update_plan_and_audit_changes(): void
    {
        $admin = $this->platformAdmin();
        $plan = $this->plan();

        $this->actingAs($admin, 'platform')
            ->put(route('platform.subscription-plans.update', $plan), [
                'name' => 'Premium',
                'slug' => $plan->slug,
                'description' => 'Updated description',
                'billing_interval' => 'yearly',
                'price' => '900.0000',
                'currency' => 'GHS',
                'trial_days' => 10,
                'features_json' => '{"advanced_reports":true}',
                'limits_json' => '{"users":20}',
                'is_active' => 1,
                'sort_order' => 3,
            ])
            ->assertRedirect(route('platform.subscription-plans.index'));

        $plan->refresh();

        $this->assertSame('Premium', $plan->name);
        $this->assertSame('yearly', $plan->billing_interval);
        $this->assertSame('900.0000', $plan->price);
        $this->assertSame(['advanced_reports' => true], $plan->features);

        $this->assertDatabaseHas('billing_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'subscription_plan.updated',
            'target_type' => SubscriptionPlan::class,
            'target_id' => $plan->id,
        ]);
    }

    public function test_plan_directory_filters_by_currency_interval_and_status(): void
    {
        $admin = $this->platformAdmin();

        $matching = $this->plan([
            'name' => 'GHS Yearly Active',
            'slug' => 'ghs-yearly-active',
            'currency' => 'GHS',
            'billing_interval' => 'yearly',
            'is_active' => true,
        ]);

        $this->plan([
            'name' => 'USD Monthly Active',
            'slug' => 'usd-monthly-active',
            'currency' => 'USD',
            'billing_interval' => 'monthly',
            'is_active' => true,
        ]);

        $this->plan([
            'name' => 'GHS Yearly Inactive',
            'slug' => 'ghs-yearly-inactive',
            'currency' => 'GHS',
            'billing_interval' => 'yearly',
            'is_active' => false,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.subscription-plans.index', [
                'currency' => 'GHS',
                'interval' => 'yearly',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertSee($matching->name)
            ->assertDontSee('USD Monthly Active')
            ->assertDontSee('GHS Yearly Inactive');
    }

    public function test_platform_admin_can_deactivate_and_reactivate_a_plan(): void
    {
        $admin = $this->platformAdmin();
        $plan = $this->plan();

        $this->actingAs($admin, 'platform')
            ->patch(route('platform.subscription-plans.status', $plan), [
                'is_active' => 0,
            ])
            ->assertRedirect();

        $this->assertFalse($plan->fresh()->is_active);

        $this->assertDatabaseHas('billing_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'subscription_plan.deactivated',
            'target_type' => SubscriptionPlan::class,
            'target_id' => $plan->id,
        ]);

        $this->actingAs($admin, 'platform')
            ->patch(route('platform.subscription-plans.status', $plan), [
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertTrue($plan->fresh()->is_active);

        $this->assertDatabaseHas('billing_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'subscription_plan.activated',
            'target_type' => SubscriptionPlan::class,
            'target_id' => $plan->id,
        ]);
    }

    public function test_invalid_json_is_rejected_when_creating_a_plan(): void
    {
        $admin = $this->platformAdmin();

        $this->actingAs($admin, 'platform')
            ->from(route('platform.subscription-plans.create'))
            ->post(route('platform.subscription-plans.store'), [
                'name' => 'Bad JSON',
                'slug' => 'bad-json',
                'billing_interval' => 'monthly',
                'price' => '10.0000',
                'currency' => 'GHS',
                'trial_days' => 0,
                'features_json' => '{invalid',
                'limits_json' => '',
                'is_active' => 1,
                'sort_order' => 0,
            ])
            ->assertRedirect(route('platform.subscription-plans.create'))
            ->assertSessionHasErrors('features_json');

        $this->assertDatabaseMissing('subscription_plans', ['slug' => 'bad-json']);
    }
}
