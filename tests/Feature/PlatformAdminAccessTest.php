<?php

namespace Tests\Feature;

use App\Models\PlatformAdmin;
use App\Models\PlatformStaff;
use App\Models\Sale;
use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function platformStaff(array $overrides = []): PlatformStaff
    {
        static $number = 0;
        $number++;

        return PlatformStaff::create(array_merge([
            'name' => 'EES Tech GH Admin',
            'email' => 'admin' . $number . '@eespos.test',
            'password' => 'password',
            'is_active' => true,
        ], $overrides));
    }

    public function test_active_platform_staff_can_open_platform_dashboard(): void
    {
        $admin = $this->platformStaff();

        $this->actingAs($admin, 'platform')
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('Platform Administration');
    }

    public function test_inactive_platform_staff_cannot_open_platform_dashboard(): void
    {
        $admin = $this->platformStaff(['is_active' => false]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.dashboard'))
            ->assertForbidden();
    }

    public function test_business_user_without_platform_access_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get(route('platform.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_login_page_is_separate_from_pos_login(): void
    {
        $this->get(route('platform.login'))
            ->assertOk()
            ->assertSee('EES Tech GH')
            ->assertSee('email')
            ->assertSee('password');

        $this->get(route('login'))
            ->assertOk();
    }

    public function test_platform_staff_can_log_in_with_email_and_password(): void
    {
        $admin = $this->platformStaff([
            'email' => 'login-admin@eespos.test',
            'password' => 'correct-password',
        ]);

        $this->post(route('platform.login.store'), [
            'email' => 'LOGIN-ADMIN@EESPOS.TEST',
            'password' => 'correct-password',
        ])
            ->assertRedirect(route('platform.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin, 'platform');
        $this->assertNotNull($admin->fresh()->last_login_at);
    }

    public function test_platform_staff_cannot_log_in_with_invalid_password(): void
    {
        $this->platformStaff([
            'email' => 'invalid-login@eespos.test',
            'password' => 'correct-password',
        ]);

        $this->post(route('platform.login.store'), [
            'email' => 'invalid-login@eespos.test',
            'password' => 'wrong-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest('platform');
    }

    public function test_inactive_platform_staff_cannot_log_in(): void
    {
        $this->platformStaff([
            'email' => 'inactive-login@eespos.test',
            'password' => 'correct-password',
            'is_active' => false,
        ]);

        $this->post(route('platform.login.store'), [
            'email' => 'inactive-login@eespos.test',
            'password' => 'correct-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest('platform');
    }

    public function test_platform_logout_preserves_existing_pos_login(): void
    {
        $posUser = User::factory()->create();
        $admin = $this->platformStaff();

        $this->actingAs($posUser, 'web')
            ->actingAs($admin, 'platform')
            ->post(route('platform.logout'))
            ->assertRedirect(route('platform.login'));

        $this->assertGuest('platform');
        $this->assertAuthenticatedAs($posUser, 'web');
    }

    public function test_transfer_command_requires_an_existing_pos_user(): void
    {
        $this->artisan('app:transfer-platform-admin', [
            'email' => 'missing@example.test',
        ])->assertExitCode(1);

        $this->assertDatabaseCount('platform_staff', 0);
    }

    public function test_transfer_command_creates_independent_staff_and_preserves_pos_account(): void
    {
        $user = User::factory()->create([
            'name' => 'EES Tech GH Admin',
            'email' => 'e.nutsukpo@gmail.com',
        ]);
        $originalPasswordHash = $user->getAuthPassword();

        PlatformAdmin::create([
            'user_id' => $user->id,
            'is_active' => true,
            'granted_at' => now(),
        ]);

        $this->artisan('app:transfer-platform-admin', [
            'email' => 'E.NUTSUKPO@GMAIL.COM',
        ])->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'e.nutsukpo@gmail.com',
        ]);

        $this->assertDatabaseHas('platform_admins', [
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $staff = PlatformStaff::where('email', 'e.nutsukpo@gmail.com')->firstOrFail();

        $this->assertSame($user->name, $staff->name);
        $this->assertTrue($staff->is_active);
        $this->assertSame($originalPasswordHash, $staff->password);
    }

    public function test_legacy_platform_admin_record_does_not_grant_independent_admin_access(): void
    {
        $user = User::factory()->create();

        PlatformAdmin::create([
            'user_id' => $user->id,
            'is_active' => true,
            'granted_at' => now(),
        ]);

        $this->actingAs($user, 'web')
            ->get(route('platform.dashboard'))
            ->assertForbidden();
    }

    public function test_platform_dashboard_displays_business_user_and_sales_statistics(): void
    {
        $ownerOne = User::factory()->create(['name' => 'Owner One']);
        $ownerTwo = User::factory()->create(['name' => 'Owner Two']);

        $businessOne = Business::create([
            'owner_id' => $ownerOne->id,
            'name' => 'Accra Retail',
            'slug' => 'accra-retail',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $businessTwo = Business::create([
            'owner_id' => $ownerTwo->id,
            'name' => 'Lagos Store',
            'slug' => 'lagos-store',
            'business_type' => 'retail',
            'currency' => 'NGN',
            'is_active' => false,
        ]);

        $branchOne = Branch::create([
            'business_id' => $businessOne->id,
            'name' => 'Accra Main',
            'code' => 'ACM',
            'is_main' => true,
            'is_active' => true,
        ]);

        $branchTwo = Branch::create([
            'business_id' => $businessTwo->id,
            'name' => 'Lagos Main',
            'code' => 'LGM',
            'is_main' => true,
            'is_active' => true,
        ]);

        Sale::create([
            'business_id' => $businessOne->id,
            'branch_id' => $branchOne->id,
            'cashier_id' => $ownerOne->id,
            'receipt_number' => 'ACC-001',
            'subtotal' => 150,
            'total_amount' => 150,
            'amount_paid' => 150,
            'status' => 'completed',
            'payment_status' => 'paid',
            'sold_at' => now(),
        ]);

        Sale::create([
            'business_id' => $businessTwo->id,
            'branch_id' => $branchTwo->id,
            'cashier_id' => $ownerTwo->id,
            'receipt_number' => 'LAG-001',
            'subtotal' => 250,
            'total_amount' => 250,
            'amount_paid' => 250,
            'status' => 'completed',
            'payment_status' => 'paid',
            'sold_at' => now(),
        ]);

        $admin = $this->platformStaff();

        $this->actingAs($admin, 'platform')
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('Accra Retail')
            ->assertSee('Lagos Store')
            ->assertSee('Owner One')
            ->assertSee('Owner Two')
            ->assertSee('GHS')
            ->assertSee('NGN')
            ->assertSee('150.00')
            ->assertSee('250.00')
            ->assertSee('Completed Sales');
    }

    public function test_platform_dashboard_excludes_soft_deleted_businesses_and_their_sales(): void
    {
        $owner = User::factory()->create();

        $business = Business::create([
            'owner_id' => $owner->id,
            'name' => 'Deleted Test Business',
            'slug' => 'deleted-test-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $branch = Branch::create([
            'business_id' => $business->id,
            'name' => 'Deleted Main',
            'code' => 'DEL',
            'is_main' => true,
            'is_active' => true,
        ]);

        Sale::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'cashier_id' => $owner->id,
            'receipt_number' => 'DEL-001',
            'subtotal' => 999,
            'total_amount' => 999,
            'amount_paid' => 999,
            'status' => 'completed',
            'payment_status' => 'paid',
            'sold_at' => now(),
        ]);

        $business->delete();

        $admin = $this->platformStaff();

        $this->actingAs($admin, 'platform')
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertDontSee('Deleted Test Business')
            ->assertDontSee('999.00')
            ->assertDontSee('999');
    }
}
