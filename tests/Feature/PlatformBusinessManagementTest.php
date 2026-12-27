<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\PlatformStaff;
use App\Models\PlatformAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformBusinessManagementTest extends TestCase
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

    private function business(User $owner, string $name = 'Test Business', bool $active = true): Business
    {
        return Business::create([
            'owner_id' => $owner->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => $active,
        ]);
    }

    public function test_platform_admin_can_view_business_directory(): void
    {
        $admin = $this->platformAdmin();
        $owner = User::factory()->create();

        $this->business($owner, 'Accra Retail');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.businesses.index'))
            ->assertOk()
            ->assertSee('Accra Retail')
            ->assertSee('Business Management');
    }

    public function test_business_directory_searches_business_and_owner(): void
    {
        $admin = $this->platformAdmin();
        $owner = User::factory()->create(['name' => 'Kwame Mensah']);

        $this->business($owner, 'Accra Retail');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.businesses.index', ['search' => 'Kwame']))
            ->assertOk()
            ->assertSee('Accra Retail');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.businesses.index', ['search' => 'No Matching Business']))
            ->assertOk()
            ->assertDontSee('Accra Retail');
    }

    public function test_business_directory_filters_suspended_businesses(): void
    {
        $admin = $this->platformAdmin();

        $this->business(User::factory()->create(), 'Active Shop', true);
        $this->business(User::factory()->create(), 'Suspended Shop', false);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.businesses.index', ['status' => 'suspended']))
            ->assertOk()
            ->assertSee('Suspended Shop')
            ->assertDontSee('Active Shop');
    }

    public function test_non_platform_admin_cannot_view_business_directory(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.businesses.index'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_suspend_business_and_audit_is_created(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business(User::factory()->create());

        $this->actingAs($admin, 'platform')
            ->patch(route('platform.businesses.status', $business), [
                'is_active' => 0,
                'reason' => 'Payment outstanding',
            ])
            ->assertRedirect(route('platform.businesses.show', $business));

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('platform_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'business.suspended',
            'target_type' => Business::class,
            'target_id' => $business->id,
        ]);

        $log = PlatformAuditLog::firstOrFail();

        $this->assertSame(true, $log->before_values['is_active']);
        $this->assertSame(false, $log->after_values['is_active']);
        $this->assertSame('Payment outstanding', $log->after_values['reason']);
    }

    public function test_platform_admin_can_reactivate_business_and_audit_is_created(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business(User::factory()->create(), 'Suspended Shop', false);

        $this->actingAs($admin, 'platform')
            ->patch(route('platform.businesses.status', $business), [
                'is_active' => 1,
                'reason' => 'Payment received',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('platform_audit_logs', [
            'platform_staff_id' => $admin->id,
            'action' => 'business.activated',
            'target_id' => $business->id,
        ]);
    }

    public function test_business_owner_cannot_access_suspended_business(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner, 'Suspended Shop', false);

        $this->actingAs($owner)
            ->get(route('business.dashboard', ['business' => $business->slug]))
            ->assertForbidden();
    }

    public function test_active_business_owner_can_still_pass_business_access_middleware(): void
    {
        $owner = User::factory()->create();
        $business = $this->business($owner, 'Active Shop', true);

        $response = $this->actingAs($owner)
            ->get(route('business.dashboard', ['business' => $business->slug]));

        // The dashboard itself uses MySQL-specific GREATEST() SQL.
        // A 500 here confirms the request passed business.access and reached
        // the controller; the suspended-business test separately verifies 403.
        $this->assertNotSame(403, $response->getStatusCode());
    }

    public function test_repeating_same_business_status_does_not_create_duplicate_audit(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business(User::factory()->create());

        $this->actingAs($admin, 'platform')
            ->patch(route('platform.businesses.status', $business), [
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('platform_audit_logs', 0);
    }
}
