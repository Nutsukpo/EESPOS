<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessSubscriptionPortalTest extends TestCase
{
    use RefreshDatabase;

    private function business(?User $owner = null, array $overrides = []): Business
    {
        $owner ??= User::factory()->create();

        return Business::create(array_merge([
            'owner_id' => $owner->id,
            'name' => 'Portal Test Business',
            'slug' => 'portal-test-' . uniqid(),
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ], $overrides));
    }

    private function plan(array $overrides = []): SubscriptionPlan
    {
        return SubscriptionPlan::create(array_merge([
            'name' => 'Portal Standard',
            'slug' => 'portal-standard-' . uniqid(),
            'description' => 'Standard subscription plan',
            'billing_interval' => 'monthly',
            'price' => '100.0000',
            'currency' => 'GHS',
            'trial_days' => 0,
            'features' => ['reports' => true],
            'limits' => ['users' => 5],
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    private function subscription(Business $business): BusinessSubscription
    {
        return $business->subscriptions()->create([
            'plan_name' => 'Portal Standard',
            'status' => BusinessSubscription::STATUS_PENDING,
            'price' => '100.0000',
            'currency' => 'GHS',
            'billing_interval' => 'monthly',
        ]);
    }

    public function test_business_owner_can_view_subscription_portal_and_matching_plans(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);

        $this->plan(['name' => 'GHS Standard']);
        $this->plan([
            'name' => 'USD Standard',
            'currency' => 'USD',
        ]);

        $this->actingAs($owner)
            ->get(route('business.subscription.index', ['business' => $business->slug]))
            ->assertOk()
            ->assertSee('Subscription &amp; Billing', false)
            ->assertSee('GHS Standard')
            ->assertDontSee('USD Standard');
    }

    public function test_business_owner_can_select_a_plan_and_subscription_starts_pending(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $plan = $this->plan();

        $this->actingAs($owner)
            ->post(route('business.subscription.select-plan', [
                'business' => $business->slug,
                'subscriptionPlan' => $plan->id,
            ]))
            ->assertRedirect(route('business.subscription.index', ['business' => $business->slug]));

        $this->assertDatabaseHas('business_subscriptions', [
            'business_id' => $business->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'pending',
        ]);
    }

    public function test_staff_member_cannot_view_or_manage_business_billing(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $business = $this->business($owner);

        $business->users()->attach($staff->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $plan = $this->plan();

        $this->actingAs($staff)
            ->get(route('business.subscription.index', ['business' => $business->slug]))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('business.subscription.select-plan', [
                'business' => $business->slug,
                'subscriptionPlan' => $plan->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('business_subscriptions', 0);
    }

    public function test_user_from_another_business_cannot_access_subscription_portal(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();

        $businessA = $this->business($ownerA);
        $businessB = $this->business($ownerB);

        $this->actingAs($ownerB)
            ->get(route('business.subscription.index', ['business' => $businessA->slug]))
            ->assertForbidden();

        $this->assertNotSame($businessA->id, $businessB->id);
    }

    public function test_owner_can_submit_payment_and_evidence_is_stored_privately(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);

        $this->actingAs($owner)
            ->post(route('business.subscription.payment.store', [
                'business' => $business->slug,
                'businessSubscription' => $subscription->id,
            ]), [
                // A forged amount must be ignored; the subscription snapshot is authoritative.
                'amount' => '1.0000',
                'payment_method' => 'Bank Transfer',
                'provider' => 'Test Bank',
                'reference' => 'PORTAL-REF-001',
                'notes' => 'Test portal payment',
                'proof_of_payment' => UploadedFile::fake()->create(
                    'receipt.pdf',
                    100,
                    'application/pdf'
                ),
            ])
            ->assertRedirect(route('business.subscription.index', ['business' => $business->slug]));

        $payment = SubscriptionPayment::query()
            ->where('business_id', $business->id)
            ->where('reference', 'PORTAL-REF-001')
            ->firstOrFail();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('100.0000', $payment->amount);
        $this->assertNotNull($payment->proof_of_payment_path);

        Storage::disk('local')->assertExists($payment->proof_of_payment_path);
        Storage::disk('public')->assertMissing($payment->proof_of_payment_path);

        $this->assertSame('pending', $subscription->fresh()->status);
    }

    public function test_payment_history_is_visible_to_business_owner(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);

        $business->subscriptionPayments()->create([
            'business_subscription_id' => $subscription->id,
            'amount' => '100.0000',
            'currency' => 'GHS',
            'payment_method' => 'Bank Transfer',
            'reference' => 'HISTORY-REF-001',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('business.subscription.index', ['business' => $business->slug]))
            ->assertOk()
            ->assertSee('HISTORY-REF-001')
            ->assertSee('Bank Transfer');
    }

    public function test_existing_business_without_subscription_requirement_can_still_access_profile(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);

        $this->assertFalse($business->fresh()->subscription_required);

        $this->actingAs($owner)
            ->get(route('business.profile.show', ['business' => $business->slug]))
            ->assertOk();
    }
}
