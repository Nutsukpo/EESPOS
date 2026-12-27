<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\PlatformStaff;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformBillingManagementTest extends TestCase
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

    private function business(?User $owner = null, array $overrides = []): Business
    {
        $owner ??= User::factory()->create();

        return Business::create(array_merge([
            'owner_id' => $owner->id,
            'name' => 'Billing Test Business',
            'slug' => 'billing-test-' . uniqid(),
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ], $overrides));
    }

    private function plan(array $overrides = []): SubscriptionPlan
    {
        return SubscriptionPlan::create(array_merge([
            'name' => 'Standard',
            'slug' => 'standard-' . uniqid(),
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

    private function subscription(
        Business $business,
        ?SubscriptionPlan $plan = null
    ): BusinessSubscription {
        return app(BillingService::class)->createSubscription(
            $business,
            $plan ?? $this->plan()
        );
    }

    private function payment(
        Business $business,
        BusinessSubscription $subscription,
        array $overrides = []
    ): SubscriptionPayment {
        return app(BillingService::class)->submitPayment(
            $business,
            $subscription,
            $business->owner,
            array_merge([
                'amount' => '100.0000',
                'currency' => 'GHS',
                'payment_method' => 'bank_transfer',
                'provider' => 'Test Bank',
                'reference' => 'REF-' . uniqid(),
                'notes' => 'Test payment',
            ], $overrides)
        );
    }

    public function test_platform_admin_can_view_subscription_directory_and_search(): void
    {
        $admin = $this->platformAdmin();

        $matchingBusiness = $this->business(null, [
            'name' => 'Accra Foods',
            'slug' => 'accra-foods-' . uniqid(),
        ]);
        $matchingSubscription = $this->subscription(
            $matchingBusiness,
            $this->plan(['name' => 'Premium'])
        );

        $otherBusiness = $this->business(null, [
            'name' => 'Coastal Supplies',
            'slug' => 'coastal-supplies-' . uniqid(),
        ]);
        $this->subscription(
            $otherBusiness,
            $this->plan(['name' => 'Starter'])
        );

        $this->actingAs($admin, 'platform')
            ->get(route('platform.subscriptions.index'))
            ->assertOk()
            ->assertSee('Accra Foods')
            ->assertSee('Coastal Supplies');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.subscriptions.index', ['search' => 'Accra Foods']))
            ->assertOk()
            ->assertSee('Accra Foods')
            ->assertDontSee('Coastal Supplies');

        $this->assertDatabaseHas('business_subscriptions', [
            'id' => $matchingSubscription->id,
            'status' => 'pending',
        ]);
    }

    public function test_subscription_directory_filters_by_status_and_currency(): void
    {
        $admin = $this->platformAdmin();

        $pendingBusiness = $this->business(null, [
            'name' => 'Pending Business',
            'slug' => 'pending-' . uniqid(),
        ]);
        $pending = $this->subscription($pendingBusiness);

        $activeBusiness = $this->business(null, [
            'name' => 'Active Business',
            'slug' => 'active-' . uniqid(),
        ]);
        $active = $this->subscription($activeBusiness);
        $active->update(['status' => 'active']);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.subscriptions.index', [
                'status' => 'pending',
                'currency' => 'GHS',
            ]))
            ->assertOk()
            ->assertSee('Pending Business')
            ->assertDontSee('Active Business');

        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_non_platform_user_cannot_view_subscriptions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.subscriptions.index'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_view_subscription_details(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.subscriptions.show', $subscription))
            ->assertOk()
            ->assertSee($business->name)
            ->assertSee($subscription->plan_name)
            ->assertSee($subscription->currency . ' ' . number_format((float) $subscription->price, 2));
    }

    public function test_platform_admin_can_view_payment_queue_and_filter_pending_payments(): void
    {
        $admin = $this->platformAdmin();

        $pendingBusiness = $this->business(null, [
            'name' => 'Pending Payment Business',
            'slug' => 'pending-payment-' . uniqid(),
        ]);
        $pendingSubscription = $this->subscription($pendingBusiness);
        $pendingPayment = $this->payment($pendingBusiness, $pendingSubscription, [
            'reference' => 'PENDING-REF-001',
        ]);

        $rejectedBusiness = $this->business(null, [
            'name' => 'Rejected Payment Business',
            'slug' => 'rejected-payment-' . uniqid(),
        ]);
        $rejectedSubscription = $this->subscription($rejectedBusiness);
        $rejectedPayment = $this->payment($rejectedBusiness, $rejectedSubscription, [
            'reference' => 'REJECTED-REF-001',
        ]);
        $rejectedPayment->update(['status' => 'rejected']);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.payments.index'))
            ->assertOk()
            ->assertSee('PENDING-REF-001')
            ->assertSee('REJECTED-REF-001');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.payments.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('PENDING-REF-001')
            ->assertDontSee('REJECTED-REF-001');
    }

    public function test_non_platform_user_cannot_view_payment_queue(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.payments.index'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_view_payment_details(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription, [
            'reference' => 'DETAIL-REF-001',
        ]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.payments.show', $payment))
            ->assertOk()
            ->assertSee($business->name)
            ->assertSee('DETAIL-REF-001')
            ->assertSee($payment->currency . ' ' . number_format((float) $payment->amount, 2));
    }

    public function test_platform_admin_can_approve_payment_through_review_route(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $this->actingAs($admin, 'platform')
            ->post(route('platform.payments.review', $payment), [
                'decision' => 'approved',
                'reason' => 'Transfer verified',
            ])
            ->assertRedirect(route('platform.payments.show', $payment))
            ->assertSessionHas('success');

        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);

        $this->assertDatabaseHas('subscription_payment_reviews', [
            'subscription_payment_id' => $payment->id,
            'reviewed_by_platform_staff_id' => $admin->id,
            'decision' => 'approved',
        ]);
    }

    public function test_platform_admin_can_reject_payment_through_review_route(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $this->actingAs($admin, 'platform')
            ->post(route('platform.payments.review', $payment), [
                'decision' => 'rejected',
                'reason' => 'Evidence could not be verified',
            ])
            ->assertRedirect(route('platform.payments.show', $payment))
            ->assertSessionHas('success');

        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertSame('pending', $subscription->fresh()->status);

        $this->assertDatabaseHas('subscription_payment_reviews', [
            'subscription_payment_id' => $payment->id,
            'reviewed_by_platform_staff_id' => $admin->id,
            'decision' => 'rejected',
            'reason' => 'Evidence could not be verified',
        ]);
    }

    public function test_rejecting_payment_requires_a_reason(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $this->actingAs($admin, 'platform')
            ->from(route('platform.payments.show', $payment))
            ->post(route('platform.payments.review', $payment), [
                'decision' => 'rejected',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending', $subscription->fresh()->status);
        $this->assertDatabaseCount('subscription_payment_reviews', 0);
    }

    public function test_platform_admin_can_download_payment_evidence_from_private_storage(): void
    {
        Storage::fake('local');

        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $path = 'subscription-payments/' . $business->id . '/receipt.pdf';
        Storage::disk('local')->put($path, 'private test receipt');

        $payment->update(['proof_of_payment_path' => $path]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.payments.evidence', $payment))
            ->assertDownload('payment-evidence-' . $payment->id . '.pdf')
            ->assertStreamedContent('private test receipt');
    }

    public function test_non_platform_user_cannot_download_payment_evidence(): void
    {
        Storage::fake('local');

        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $path = 'subscription-payments/' . $business->id . '/receipt.pdf';
        Storage::disk('local')->put($path, 'private test receipt');
        $payment->update(['proof_of_payment_path' => $path]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.payments.evidence', $payment))
            ->assertForbidden();
    }

    public function test_guest_cannot_download_payment_evidence(): void
    {
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $this->get(route('platform.payments.evidence', $payment))
            ->assertRedirect(route('platform.login'));
    }

    public function test_missing_payment_evidence_returns_not_found(): void
    {
        Storage::fake('local');

        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $path = 'subscription-payments/' . $business->id . '/missing.pdf';
        $payment->update(['proof_of_payment_path' => $path]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.payments.evidence', $payment))
            ->assertNotFound();
    }

    public function test_payment_evidence_path_cannot_escape_its_business_folder(): void
    {
        Storage::fake('local');

        $admin = $this->platformAdmin();
        $business = $this->business();
        $subscription = $this->subscription($business);
        $payment = $this->payment($business, $subscription);

        $outsidePath = 'subscription-payments/another-business/receipt.pdf';
        Storage::disk('local')->put($outsidePath, 'should not be accessible');

        $payment->update(['proof_of_payment_path' => $outsidePath]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.payments.evidence', $payment))
            ->assertNotFound();
    }

}
