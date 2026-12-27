<?php

namespace Tests\Feature;

use App\Models\BillingAuditLog;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\PlatformStaff;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPaymentReview;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function business(?User $owner = null): Business
    {
        $owner ??= User::factory()->create();

        return Business::create([
            'owner_id' => $owner->id,
            'name' => 'Billing Test Business',
            'slug' => 'billing-test-' . uniqid(),
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);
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

    private function platformAdmin(): PlatformStaff
    {
        return PlatformStaff::create([
            'name' => 'EES Tech GH Admin',
            'email' => 'platform-admin-' . uniqid() . '@example.test',
            'password' => 'test-password',
            'is_active' => true,
        ]);
    }

    private function subscription(
        Business $business,
        ?SubscriptionPlan $plan = null
    ): BusinessSubscription {
        $plan ??= $this->plan();

        return app(BillingService::class)->createSubscription(
            $business,
            $plan
        );
    }

    private function submitPayment(
        Business $business,
        BusinessSubscription $subscription,
        ?User $owner = null,
        array $overrides = []
    ): SubscriptionPayment {
        $owner ??= $business->owner;

        return app(BillingService::class)->submitPayment(
            $business,
            $subscription,
            $owner,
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

    public function test_subscription_uses_a_snapshot_of_the_plan(): void
    {
        $business = $this->business();
        $plan = $this->plan();

        $subscription = $this->subscription($business, $plan);

        $this->assertSame('Standard', $subscription->plan_name);
        $this->assertSame('100.0000', $subscription->price);
        $this->assertSame('GHS', $subscription->currency);
        $this->assertSame('pending', $subscription->status);
        $this->assertSame(['reports' => true], $subscription->features_snapshot);
        $this->assertSame(['users' => 5], $subscription->limits_snapshot);

        $plan->update(['name' => 'Renamed Plan', 'price' => '150.0000']);

        $subscription->refresh();

        $this->assertSame('Standard', $subscription->plan_name);
        $this->assertSame('100.0000', $subscription->price);
    }

    public function test_business_cannot_receive_a_second_current_subscription(): void
    {
        $business = $this->business();
        $firstPlan = $this->plan();
        $secondPlan = $this->plan();

        $this->subscription($business, $firstPlan);

        $this->expectException(ValidationException::class);

        $this->subscription($business, $secondPlan);
    }

    public function test_payment_submission_does_not_activate_subscription(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);

        $payment = $this->submitPayment(
            $business,
            $subscription,
            $owner
        );

        $subscription->refresh();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending', $subscription->status);
        $this->assertNull($subscription->current_period_starts_at);
        $this->assertNull($subscription->current_period_ends_at);

        $this->assertDatabaseHas('billing_audit_logs', [
            'action' => 'payment.submitted',
            'target_type' => SubscriptionPayment::class,
            'target_id' => $payment->id,
        ]);
    }

    public function test_payment_with_wrong_currency_cannot_be_submitted(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);

        $this->expectException(ValidationException::class);

        $this->submitPayment(
            $business,
            $subscription,
            $owner,
            ['currency' => 'USD']
        );
    }

    public function test_platform_admin_can_approve_payment_and_activate_subscription(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);
        $admin = $this->platformAdmin();

        $this->travelTo(now()->startOfDay());

        $reviewedPayment = app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'approved',
            'Bank transfer verified'
        );

        $subscription->refresh();

        $this->assertSame('approved', $reviewedPayment->status);
        $this->assertSame('active', $subscription->status);
        $this->assertNotNull($subscription->starts_at);
        $this->assertNotNull($subscription->current_period_starts_at);
        $this->assertNotNull($subscription->current_period_ends_at);
        $this->assertNotNull($subscription->next_billing_at);

        $this->assertSame(
            $subscription->current_period_starts_at->copy()
                ->addMonthNoOverflow()->toDateString(),
            $subscription->current_period_ends_at->toDateString()
        );

        $this->assertDatabaseHas('subscription_payment_reviews', [
            'subscription_payment_id' => $payment->id,
            'reviewed_by_platform_staff_id' => $admin->id,
            'decision' => 'approved',
            'previous_status' => 'pending',
            'new_status' => 'approved',
        ]);

        $this->assertDatabaseHas('billing_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'payment.approved',
            'target_type' => SubscriptionPayment::class,
            'target_id' => $payment->id,
        ]);
    }

    public function test_payment_with_wrong_amount_cannot_be_approved(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);

        $payment = $this->submitPayment(
            $business,
            $subscription,
            $owner,
            ['amount' => '50.0000']
        );

        $admin = $this->platformAdmin();

        try {
            app(BillingService::class)->reviewPayment(
                $payment,
                $admin,
                'approved'
            );

            $this->fail('A payment with the wrong amount was approved.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $payment->refresh();
        $subscription->refresh();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending', $subscription->status);
        $this->assertDatabaseCount('subscription_payment_reviews', 0);
    }

    public function test_platform_admin_can_reject_payment_without_activating_subscription(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);
        $admin = $this->platformAdmin();

        $reviewedPayment = app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'rejected',
            'Payment evidence could not be verified'
        );

        $subscription->refresh();

        $this->assertSame('rejected', $reviewedPayment->status);
        $this->assertSame('pending', $subscription->status);
        $this->assertNull($subscription->current_period_starts_at);
        $this->assertNull($subscription->current_period_ends_at);

        $this->assertDatabaseHas('subscription_payment_reviews', [
            'subscription_payment_id' => $payment->id,
            'decision' => 'rejected',
            'previous_status' => 'pending',
            'new_status' => 'rejected',
        ]);

        $this->assertDatabaseHas('billing_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'payment.rejected',
            'target_id' => $payment->id,
        ]);
    }

    public function test_already_reviewed_payment_cannot_be_reviewed_twice(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);
        $admin = $this->platformAdmin();

        app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'approved'
        );

        $this->expectException(ValidationException::class);

        app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'approved'
        );
    }

    public function test_multiple_payments_without_references_are_allowed_for_the_same_business(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);

        $firstPayment = $this->submitPayment(
            $business,
            $subscription,
            $owner,
            ['reference' => null]
        );

        $secondPayment = $this->submitPayment(
            $business,
            $subscription,
            $owner,
            ['reference' => null]
        );

        $this->assertNull($firstPayment->reference);
        $this->assertNull($secondPayment->reference);
        $this->assertNotSame($firstPayment->id, $secondPayment->id);

        $this->assertDatabaseCount('subscription_payments', 2);
    }

    public function test_duplicate_payment_reference_is_rejected_within_the_same_business(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);

        $this->submitPayment(
            $business,
            $subscription,
            $owner,
            ['reference' => 'SHARED-REFERENCE-001']
        );

        try {
            $this->submitPayment(
                $business,
                $subscription,
                $owner,
                ['reference' => 'SHARED-REFERENCE-001']
            );

            $this->fail('A duplicate payment reference was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reference', $exception->errors());
        }

        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_same_payment_reference_is_allowed_for_different_businesses(): void
    {
        $firstOwner = User::factory()->create();
        $firstBusiness = $this->business($firstOwner);
        $firstSubscription = $this->subscription($firstBusiness);

        $secondOwner = User::factory()->create();
        $secondBusiness = $this->business($secondOwner);
        $secondSubscription = $this->subscription($secondBusiness);

        $reference = 'SHARED-REFERENCE-002';

        $firstPayment = $this->submitPayment(
            $firstBusiness,
            $firstSubscription,
            $firstOwner,
            ['reference' => $reference]
        );

        $secondPayment = $this->submitPayment(
            $secondBusiness,
            $secondSubscription,
            $secondOwner,
            ['reference' => $reference]
        );

        $this->assertNotSame($firstPayment->business_id, $secondPayment->business_id);
        $this->assertSame($firstPayment->reference, $secondPayment->reference);
        $this->assertDatabaseCount('subscription_payments', 2);
    }

    public function test_inactive_platform_admin_cannot_review_payment(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);
        $admin = $this->platformAdmin();

        $admin->update(['is_active' => false]);

        $this->expectException(ValidationException::class);

        app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'approved'
        );
    }

    public function test_revoked_platform_admin_cannot_review_payment(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);
        $admin = $this->platformAdmin();

        $admin->update(['is_active' => false]);

        $this->expectException(ValidationException::class);

        app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'approved'
        );
    }

    public function test_pos_user_cannot_be_used_as_platform_staff_reviewer(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);

        $this->expectException(\TypeError::class);

        app(BillingService::class)->reviewPayment(
            $payment,
            $owner,
            'approved'
        );
    }


    public function test_soft_deleting_business_preserves_subscription_payment_and_review_history(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);
        $admin = $this->platformAdmin();

        app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'rejected',
            'Evidence retained for audit testing'
        );

        $business->delete();

        $this->assertSoftDeleted('businesses', ['id' => $business->id]);

        $this->assertDatabaseHas('business_subscriptions', [
            'id' => $subscription->id,
            'business_id' => $business->id,
        ]);

        $this->assertDatabaseHas('subscription_payments', [
            'id' => $payment->id,
            'business_id' => $business->id,
        ]);

        $this->assertDatabaseHas('subscription_payment_reviews', [
            'subscription_payment_id' => $payment->id,
            'decision' => 'rejected',
        ]);
    }

    public function test_business_with_subscription_history_cannot_be_permanently_deleted(): void
    {
        $business = $this->business();
        $subscription = $this->subscription($business);

        try {
            $business->forceDelete();
            $this->fail('A business with subscription history was permanently deleted.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertDatabaseHas('businesses', ['id' => $business->id]);
            $this->assertDatabaseHas('business_subscriptions', ['id' => $subscription->id]);
        }
    }

    public function test_subscription_with_payment_history_cannot_be_deleted(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);

        try {
            $subscription->delete();
            $this->fail('A subscription with payment history was deleted.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertDatabaseHas('business_subscriptions', ['id' => $subscription->id]);
            $this->assertDatabaseHas('subscription_payments', ['id' => $payment->id]);
        }
    }

    public function test_payment_model_deletion_is_blocked(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Subscription payment records are retained and cannot be deleted.');

        $payment->delete();
    }

    public function test_database_prevents_deleting_payment_with_review_history(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner);
        $subscription = $this->subscription($business);
        $payment = $this->submitPayment($business, $subscription, $owner);
        $admin = $this->platformAdmin();

        app(BillingService::class)->reviewPayment(
            $payment,
            $admin,
            'rejected',
            'Retain this review'
        );

        try {
            \Illuminate\Support\Facades\DB::table('subscription_payments')
                ->where('id', $payment->id)
                ->delete();

            $this->fail('A payment with review history was deleted directly.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertDatabaseHas('subscription_payments', ['id' => $payment->id]);
            $this->assertDatabaseHas('subscription_payment_reviews', [
                'subscription_payment_id' => $payment->id,
            ]);
        }
    }

}
