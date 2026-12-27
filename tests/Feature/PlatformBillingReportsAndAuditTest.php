<?php

namespace Tests\Feature;

use App\Models\BillingAuditLog;
use App\Models\Business;
use App\Models\PlatformStaff;
use App\Models\PlatformAuditLog;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformBillingReportsAndAuditTest extends TestCase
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

    private function business(string $currency = 'GHS', ?string $name = null): Business
    {
        return Business::create([
            'owner_id' => User::factory()->create()->id,
            'name' => $name ?? 'Report Business ' . uniqid(),
            'slug' => 'report-' . uniqid(),
            'business_type' => 'retail',
            'currency' => $currency,
            'is_active' => true,
        ]);
    }

    private function plan(string $currency = 'GHS'): SubscriptionPlan
    {
        return SubscriptionPlan::create([
            'name' => 'Report Plan',
            'slug' => 'report-plan-' . uniqid(),
            'description' => 'Report test plan',
            'billing_interval' => 'monthly',
            'price' => '100.0000',
            'currency' => $currency,
            'trial_days' => 0,
            'features' => ['reports' => true],
            'limits' => ['users' => 5],
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function createPayment(
        Business $business,
        string $reference,
        string $status = 'pending'
    ): SubscriptionPayment {
        $service = app(BillingService::class);
        $subscription = $service->createSubscription($business, $this->plan($business->currency));

        $payment = $service->submitPayment(
            $business,
            $subscription,
            $business->owner,
            [
                'amount' => '100.0000',
                'currency' => $business->currency,
                'payment_method' => 'bank_transfer',
                'provider' => 'Test Bank',
                'reference' => $reference,
                'notes' => 'Report test payment',
            ]
        );

        if ($status === 'approved') {
            $admin = $this->platformAdmin();

            $service->reviewPayment($payment, $admin, 'approved', 'Verified for report test.');
        } elseif ($status === 'rejected') {
            $admin = $this->platformAdmin();

            $service->reviewPayment($payment, $admin, 'rejected', 'Rejected for report test.');
        }

        return $payment->fresh();
    }

    public function test_platform_admin_can_view_billing_report(): void
    {
        $admin = $this->platformAdmin();

        $this->actingAs($admin, 'platform')
            ->get(route('platform.billing-reports.index'))
            ->assertOk()
            ->assertSee('Billing Reports')
            ->assertSee('Approved subscription revenue by currency');
    }

    public function test_non_platform_user_cannot_view_billing_report(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('platform.billing-reports.index'))
            ->assertForbidden();
    }

    public function test_revenue_report_counts_only_approved_payments(): void
    {
        $admin = $this->platformAdmin();

        $approved = $this->createPayment(
            $this->business('GHS', 'Approved Revenue Business'),
            'REVENUE-APPROVED-001',
            'approved'
        );

        $this->createPayment(
            $this->business('GHS', 'Pending Revenue Business'),
            'REVENUE-PENDING-001',
            'pending'
        );

        $this->createPayment(
            $this->business('GHS', 'Rejected Revenue Business'),
            'REVENUE-REJECTED-001',
            'rejected'
        );

        $this->actingAs($admin, 'platform')
            ->get(route('platform.billing-reports.index', [
                'from' => now()->subDay()->toDateString(),
                'to' => now()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('GHS 100.00')
            ->assertSee('REVENUE-APPROVED-001')
            ->assertSee('REVENUE-PENDING-001')
            ->assertSee('REVENUE-REJECTED-001');

        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertSame('100.0000', $approved->fresh()->amount);
    }

    public function test_revenue_is_grouped_separately_by_currency(): void
    {
        $admin = $this->platformAdmin();

        $this->createPayment(
            $this->business('GHS', 'Ghana Revenue Business'),
            'CURRENCY-GHS-001',
            'approved'
        );

        $this->createPayment(
            $this->business('USD', 'Dollar Revenue Business'),
            'CURRENCY-USD-001',
            'approved'
        );

        $response = $this->actingAs($admin, 'platform')
            ->get(route('platform.billing-reports.index', [
                'from' => now()->subDay()->toDateString(),
                'to' => now()->addDay()->toDateString(),
            ]));

        $response->assertOk()
            ->assertSee('GHS 100.00')
            ->assertSee('USD 100.00')
            ->assertSee('CURRENCY-GHS-001')
            ->assertSee('CURRENCY-USD-001');

        $this->assertDatabaseCount('subscription_payments', 2);
    }

    public function test_billing_report_filters_transactions_by_date_and_status(): void
    {
        $admin = $this->platformAdmin();

        $oldBusiness = $this->business('GHS', 'Old Payment Business');
        $oldPayment = $this->createPayment($oldBusiness, 'OLD-PAYMENT-001');

        $oldPayment->forceFill([
            'created_at' => now()->subMonths(2),
            'submitted_at' => now()->subMonths(2),
        ])->save();

        $recentBusiness = $this->business('GHS', 'Recent Payment Business');
        $this->createPayment($recentBusiness, 'RECENT-PENDING-001');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.billing-reports.index', [
                'from' => now()->subDay()->toDateString(),
                'to' => now()->addDay()->toDateString(),
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertSee('RECENT-PENDING-001')
            ->assertDontSee('OLD-PAYMENT-001');
    }

    public function test_platform_admin_can_view_combined_audit_logs(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business('GHS', 'Audit Test Business');

        PlatformAuditLog::create([
            'platform_staff_id' => $admin->id,
            'action' => 'business.suspended',
            'target_type' => Business::class,
            'target_id' => $business->id,
            'before_values' => ['is_active' => true],
            'after_values' => ['is_active' => false],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Platform Audit Test',
        ]);

        BillingAuditLog::create([
            'platform_staff_id' => $admin->id,
            'business_id' => $business->id,
            'action' => 'payment.approved',
            'target_type' => SubscriptionPayment::class,
            'target_id' => 999,
            'before_values' => ['status' => 'pending'],
            'after_values' => ['status' => 'approved'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Billing Audit Test',
        ]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.audit-logs.index'))
            ->assertOk()
            ->assertSee('business.suspended')
            ->assertSee('payment.approved')
            ->assertSee('Audit Test Business')
            ->assertSee('View');
    }

    public function test_audit_log_source_filter_shows_only_selected_source(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business();

        PlatformAuditLog::create([
            'platform_staff_id' => $admin->id,
            'action' => 'platform.unique_action',
            'target_type' => Business::class,
            'target_id' => $business->id,
        ]);

        BillingAuditLog::create([
            'platform_staff_id' => $admin->id,
            'business_id' => $business->id,
            'action' => 'billing.unique_action',
            'target_type' => SubscriptionPayment::class,
            'target_id' => 999,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.audit-logs.index', ['source' => 'platform']))
            ->assertOk()
            ->assertSee('platform.unique_action')
            ->assertDontSee('billing.unique_action');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.audit-logs.index', ['source' => 'billing']))
            ->assertOk()
            ->assertSee('billing.unique_action')
            ->assertDontSee('platform.unique_action');
    }

    public function test_audit_log_search_matches_action_and_business(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business('GHS', 'Searchable Audit Business');

        BillingAuditLog::create([
            'platform_staff_id' => $admin->id,
            'business_id' => $business->id,
            'action' => 'subscription.created',
            'target_type' => 'BusinessSubscription',
            'target_id' => 123,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.audit-logs.index', ['search' => 'Searchable Audit Business']))
            ->assertOk()
            ->assertSee('subscription.created')
            ->assertSee('Searchable Audit Business');
    }

    public function test_non_platform_user_cannot_view_audit_logs(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('platform.audit-logs.index'))
            ->assertForbidden();
    }
}
