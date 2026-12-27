<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\PlatformStaff;
use App\Models\PlatformAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function business(User $owner, string $status = 'pending', array $overrides = []): Business
    {
        $business = Business::create(array_merge([
            'owner_id' => $owner->id,
            'name' => 'Approval Test Business',
            'slug' => 'approval-test-' . uniqid(),
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
            'subscription_required' => true,
            'approval_status' => $status,
        ], $overrides));

        $business->users()->attach($owner->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return $business;
    }

    private function platformAdmin(): PlatformStaff
    {
        static $number = 0;
        $number++;

        return PlatformStaff::create([
            'name' => 'EES Tech GH Admin',
            'email' => 'approval-admin' . $number . '@eespos.test',
            'password' => 'password',
            'is_active' => true,
        ]);
    }

    public function test_new_business_registration_submits_application_for_approval(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('business.store'), [
                'name' => 'New Approval Test Business',
                'business_type' => 'retail',
                'phone' => '0240000000',
                'email' => 'business@example.com',
                'currency' => 'GHS',
                'address' => '12 Market Road, Accra',
                'tax_number' => 'TIN-123',
            ])
            ->assertRedirect();

        $business = Business::query()
            ->where('name', 'New Approval Test Business')
            ->firstOrFail();

        $this->assertSame('pending', $business->approval_status);
        $this->assertTrue($business->subscription_required);
        $this->assertTrue($business->is_active);

        $this->assertDatabaseHas('business_user', [
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('branches', [
            'business_id' => $business->id,
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'is_main' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('business.approval.show', [
                'business' => $business->slug,
            ]))
            ->assertOk()
            ->assertSee('Application pending review');
    }

    public function test_pending_business_owner_can_only_access_application_status(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner, 'pending');

        $this->actingAs($owner)
            ->get(route('business.dashboard', ['business' => $business->slug]))
            ->assertRedirect(route('business.approval.show', ['business' => $business->slug]));

        $this->actingAs($owner)
            ->get(route('business.subscription.index', ['business' => $business->slug]))
            ->assertRedirect(route('business.approval.show', ['business' => $business->slug]));

        $this->actingAs($owner)
            ->get(route('business.approval.show', ['business' => $business->slug]))
            ->assertOk()
            ->assertSee('Application pending review');
    }

    public function test_rejected_owner_can_edit_details_but_cannot_access_workspace_or_billing(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner, 'rejected', [
            'approval_rejection_reason' => 'Please provide a valid business address.',
        ]);

        $this->actingAs($owner)
            ->get(route('business.profile.edit', ['business' => $business->slug]))
            ->assertOk();

        $this->actingAs($owner)
            ->put(route('business.profile.update', ['business' => $business->slug]), [
                'name' => 'Corrected Business Name',
                'business_type' => 'retail',
                'phone' => '0240000000',
                'email' => 'owner@example.com',
                'currency' => 'GHS',
                'address' => '12 Market Road, Accra',
                'tax_number' => 'TIN-123',
            ])
            ->assertRedirect(route('business.profile.show', ['business' => $business->slug]));

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'name' => 'Corrected Business Name',
            'approval_status' => 'rejected',
        ]);

        // Following the profile redirect must return the owner to approval status.
        $this->actingAs($owner)
            ->get(route('business.profile.show', ['business' => $business->slug]))
            ->assertRedirect(route('business.approval.show', ['business' => $business->slug]));

        $this->actingAs($owner)
            ->get(route('business.subscription.index', ['business' => $business->slug]))
            ->assertRedirect(route('business.approval.show', ['business' => $business->slug]));
    }

    public function test_rejected_owner_can_resubmit_and_action_is_audited(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner, 'rejected', [
            'approval_rejection_reason' => 'Please provide a valid business address.',
            'rejected_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post(route('business.approval.resubmit', ['business' => $business->slug]))
            ->assertRedirect(route('business.approval.show', ['business' => $business->slug]));

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'approval_status' => 'pending',
            'approval_rejection_reason' => null,
            'rejected_at' => null,
        ]);

        $this->assertNotNull($business->fresh()->resubmitted_at);

        $log = PlatformAuditLog::query()
            ->where('action', 'business.resubmitted')
            ->where('target_id', $business->id)
            ->firstOrFail();

        $this->assertSame($owner->id, $log->actor_id);
        $this->assertSame('rejected', $log->before_values['approval_status']);
        $this->assertSame('pending', $log->after_values['approval_status']);
    }

    public function test_business_staff_cannot_view_or_resubmit_owner_application(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $business = $this->business($owner, 'pending');

        $business->users()->attach($staff->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('business.approval.show', ['business' => $business->slug]))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('business.approval.resubmit', ['business' => $business->slug]))
            ->assertForbidden();
    }

    public function test_approved_business_owner_can_access_subscription_portal(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner, 'approved');

        $this->actingAs($owner)
            ->get(route('business.subscription.index', ['business' => $business->slug]))
            ->assertOk();
    }

    public function test_platform_admin_can_approve_business_and_action_is_audited(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business(User::factory()->create());

        $this->actingAs($admin, 'platform')
            ->post(route('platform.businesses.approve', $business))
            ->assertRedirect(route('platform.businesses.show', $business));

        $fresh = $business->fresh();

        $this->assertSame('approved', $fresh->approval_status);
        $this->assertNotNull($fresh->approved_at);
        $this->assertTrue($fresh->is_active);

        $log = PlatformAuditLog::query()
            ->where('action', 'business.approved')
            ->where('target_id', $business->id)
            ->firstOrFail();

        $this->assertSame($admin->id, $log->platform_staff_id);
        $this->assertSame('pending', $log->before_values['approval_status']);
        $this->assertSame('approved', $log->after_values['approval_status']);
    }

    public function test_platform_admin_must_give_a_reason_when_rejecting_business(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business(User::factory()->create());

        $this->actingAs($admin, 'platform')
            ->post(route('platform.businesses.reject', $business), [
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending', $business->fresh()->approval_status);
        $this->assertDatabaseCount('platform_audit_logs', 0);
    }

    public function test_platform_admin_can_reject_business_and_action_is_audited(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business(User::factory()->create());

        $reason = 'Please provide a verifiable business address.';

        $this->actingAs($admin, 'platform')
            ->post(route('platform.businesses.reject', $business), [
                'reason' => $reason,
            ])
            ->assertRedirect(route('platform.businesses.show', $business));

        $fresh = $business->fresh();

        $this->assertSame('rejected', $fresh->approval_status);
        $this->assertSame($reason, $fresh->approval_rejection_reason);
        $this->assertNotNull($fresh->rejected_at);
        $this->assertNull($fresh->approved_at);

        // Approval status is separate from suspension status.
        $this->assertTrue($fresh->is_active);

        $log = PlatformAuditLog::query()
            ->where('action', 'business.rejected')
            ->where('target_id', $business->id)
            ->firstOrFail();

        $this->assertSame($admin->id, $log->platform_staff_id);
        $this->assertSame('pending', $log->before_values['approval_status']);
        $this->assertSame('rejected', $log->after_values['approval_status']);
        $this->assertSame($reason, $log->after_values['reason']);
    }

    public function test_non_platform_admin_cannot_approve_or_reject_business(): void
    {
        $user = User::factory()->create();
        $business = $this->business(User::factory()->create());

        $this->actingAs($user)
            ->post(route('platform.businesses.approve', $business))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('platform.businesses.reject', $business), [
                'reason' => 'Please correct the business information.',
            ])
            ->assertForbidden();

        $this->assertSame('pending', $business->fresh()->approval_status);
    }
}
