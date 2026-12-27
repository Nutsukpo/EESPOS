<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    private function business(bool $subscriptionRequired = true): array
    {
        $owner = User::factory()->create();

        $business = Business::create([
            'owner_id' => $owner->id,
            'name' => 'Enforcement Test Business',
            'slug' => 'enforcement-' . uniqid(),
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
            'subscription_required' => $subscriptionRequired,
        ]);

        return [$owner, $business];
    }

    private function subscription(Business $business, string $status, array $overrides = []): BusinessSubscription
    {
        return $business->subscriptions()->create(array_merge([
            'plan_name' => 'Enforcement Standard',
            'status' => $status,
            'price' => '100.0000',
            'currency' => 'GHS',
            'billing_interval' => 'monthly',
        ], $overrides));
    }

    public function test_existing_business_without_subscription_requirement_remains_unaffected(): void
    {
        [$owner, $business] = $this->business(false);

        $this->assertFalse($business->fresh()->subscription_required);

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();
    }

    public function test_new_business_without_subscription_is_restricted_but_can_open_billing(): void
    {
        [$owner, $business] = $this->business(true);

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('business.subscription.index', $business->slug))
            ->assertOk();
    }

    public function test_pending_subscription_is_restricted_but_billing_portal_remains_available(): void
    {
        [$owner, $business] = $this->business();
        $this->subscription($business, 'pending');

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('business.subscription.index', $business->slug))
            ->assertOk();
    }

    public function test_active_and_trialing_subscriptions_have_full_access(): void
    {
        foreach (['active', 'trialing'] as $status) {
            [$owner, $business] = $this->business();
            $this->subscription($business, $status);

            $this->actingAs($owner)
                ->get(route('business.profile.show', $business->slug))
                ->assertOk();
        }
    }

    public function test_overdue_subscription_with_future_grace_deadline_has_full_access(): void
    {
        [$owner, $business] = $this->business();

        $this->subscription($business, 'overdue', [
            'grace_ends_at' => now()->addDays(3),
        ]);

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();
    }

    public function test_overdue_subscription_after_grace_deadline_is_read_only(): void
    {
        [$owner, $business] = $this->business();

        $this->subscription($business, 'overdue', [
            'grace_ends_at' => now()->subSecond(),
        ]);

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();

        $this->actingAs($owner)
            ->put(route('business.profile.update', $business->slug), [])
            ->assertForbidden();
    }

    public function test_overdue_subscription_without_grace_deadline_is_read_only(): void
    {
        [$owner, $business] = $this->business();
        $this->subscription($business, 'overdue');

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();

        $this->actingAs($owner)
            ->put(route('business.profile.update', $business->slug), [])
            ->assertForbidden();
    }

    public function test_expired_subscription_is_read_only(): void
    {
        [$owner, $business] = $this->business();
        $this->subscription($business, 'expired');

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();

        $this->actingAs($owner)
            ->put(route('business.profile.update', $business->slug), [])
            ->assertForbidden();
    }

    public function test_cancelled_subscription_has_full_access_until_paid_period_ends(): void
    {
        [$owner, $business] = $this->business();

        $this->subscription($business, 'cancelled', [
            'current_period_ends_at' => now()->addDays(2),
        ]);

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();
    }

    public function test_cancelled_subscription_after_paid_period_is_read_only(): void
    {
        [$owner, $business] = $this->business();

        $this->subscription($business, 'cancelled', [
            'current_period_ends_at' => now()->subSecond(),
        ]);

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();

        $this->actingAs($owner)
            ->put(route('business.profile.update', $business->slug), [])
            ->assertForbidden();
    }

    public function test_cancelled_subscription_without_period_end_is_read_only(): void
    {
        [$owner, $business] = $this->business();
        $this->subscription($business, 'cancelled');

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertOk();

        $this->actingAs($owner)
            ->put(route('business.profile.update', $business->slug), [])
            ->assertForbidden();
    }

    public function test_suspended_subscription_is_restricted(): void
    {
        [$owner, $business] = $this->business();
        $this->subscription($business, 'suspended');

        $this->actingAs($owner)
            ->get(route('business.profile.show', $business->slug))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('business.subscription.index', $business->slug))
            ->assertOk();
    }

    public function test_restricted_business_owner_can_still_select_a_plan(): void
    {
        [$owner, $business] = $this->business();

        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter-' . uniqid(),
            'description' => 'Starter plan',
            'billing_interval' => 'monthly',
            'price' => '100.0000',
            'currency' => 'GHS',
            'trial_days' => 0,
            'features' => [],
            'limits' => [],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($owner)
            ->post(route('business.subscription.select-plan', [
                'business' => $business->slug,
                'subscriptionPlan' => $plan->id,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('business_subscriptions', [
            'business_id' => $business->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'pending',
        ]);
    }
}
