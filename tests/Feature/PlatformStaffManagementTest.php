<?php

namespace Tests\Feature;

use App\Models\PlatformAuditLog;
use App\Models\PlatformStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformStaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(array $attributes = []): PlatformStaff
    {
        return PlatformStaff::create(array_merge([
            'name' => 'Platform Administrator',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'Password123!',
            'is_active' => true,
        ], $attributes));
    }

    private function signInAs(PlatformStaff $staff): static
    {
        return $this->actingAs($staff, 'platform');
    }

    public function test_staff_directory_is_only_accessible_to_platform_staff(): void
    {
        $this->get(route('platform.users.index'))
            ->assertRedirect(route('platform.login'));

        $posUser = User::factory()->create();

        $this->actingAs($posUser, 'web')
            ->get(route('platform.users.index'))
            ->assertForbidden();
    }

    public function test_platform_staff_can_view_and_filter_internal_administrators(): void
    {
        $admin = $this->makeStaff(['name' => 'Directory Admin', 'email' => 'directory@example.com']);
        $this->makeStaff(['name' => 'Other Admin', 'email' => 'other@example.com', 'is_active' => false]);

        $this->signInAs($admin)
            ->get(route('platform.users.index', ['search' => 'directory', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Directory Admin')
            ->assertDontSee('Other Admin');
    }

    public function test_platform_staff_can_create_an_independent_internal_administrator(): void
    {
        $actor = $this->makeStaff(['email' => 'actor@example.com']);
        $posUserCount = User::count();

        $this->signInAs($actor)
            ->post(route('platform.users.store'), [
                'name' => 'New Internal Admin',
                'email' => ' NEW.ADMIN@EXAMPLE.COM ',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect();

        $created = PlatformStaff::where('email', 'new.admin@example.com')->first();

        $this->assertNotNull($created);
        $this->assertSame('New Internal Admin', $created->name);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('NewPassword123!', $created->password));
        $this->assertSame($posUserCount, User::count());

        $this->assertDatabaseHas('platform_audit_logs', [
            'platform_staff_id' => $actor->id,
            'action' => 'platform_staff.created',
            'target_type' => PlatformStaff::class,
            'target_id' => $created->id,
        ]);

        $audit = PlatformAuditLog::where('action', 'platform_staff.created')->firstOrFail();
        $this->assertArrayNotHasKey('password', $audit->after_values ?? []);
    }

    public function test_duplicate_staff_email_is_rejected(): void
    {
        $actor = $this->makeStaff(['email' => 'existing@example.com']);

        $this->signInAs($actor)
            ->from(route('platform.users.create'))
            ->post(route('platform.users.store'), [
                'name' => 'Duplicate Admin',
                'email' => 'existing@example.com',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame(1, PlatformStaff::where('email', 'existing@example.com')->count());
    }

    public function test_platform_staff_can_update_another_administrators_details(): void
    {
        $actor = $this->makeStaff(['email' => 'actor@example.com']);
        $target = $this->makeStaff(['name' => 'Old Name', 'email' => 'old@example.com']);

        $this->signInAs($actor)
            ->put(route('platform.users.update', $target), [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('platform_staff', [
            'id' => $target->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);

        $this->assertDatabaseHas('platform_audit_logs', [
            'platform_staff_id' => $actor->id,
            'action' => 'platform_staff.updated',
            'target_id' => $target->id,
        ]);
    }

    public function test_platform_staff_can_change_another_administrators_password(): void
    {
        $actor = $this->makeStaff(['email' => 'actor@example.com']);
        $target = $this->makeStaff(['email' => 'target@example.com']);

        $this->signInAs($actor)
            ->put(route('platform.users.password', $target), [
                'password' => 'Replacement123!',
                'password_confirmation' => 'Replacement123!',
            ])
            ->assertRedirect();

        $target->refresh();
        $this->assertTrue(Hash::check('Replacement123!', $target->password));

        $audit = PlatformAuditLog::where('action', 'platform_staff.password_changed')->firstOrFail();
        $this->assertSame($actor->id, $audit->platform_staff_id);
        $this->assertArrayNotHasKey('password', $audit->before_values ?? []);
        $this->assertArrayNotHasKey('password', $audit->after_values ?? []);
    }

    public function test_platform_staff_can_deactivate_another_administrator(): void
    {
        $actor = $this->makeStaff(['email' => 'actor@example.com']);
        $target = $this->makeStaff(['email' => 'target@example.com']);

        $this->signInAs($actor)
            ->patch(route('platform.users.status', $target), ['is_active' => 0])
            ->assertRedirect();

        $this->assertDatabaseHas('platform_staff', [
            'id' => $target->id,
            'is_active' => 0,
        ]);

        $this->assertDatabaseHas('platform_audit_logs', [
            'platform_staff_id' => $actor->id,
            'action' => 'platform_staff.deactivated',
            'target_id' => $target->id,
        ]);
    }

    public function test_platform_staff_cannot_deactivate_themselves(): void
    {
        $actor = $this->makeStaff();

        $this->signInAs($actor)
            ->from(route('platform.users.edit', $actor))
            ->patch(route('platform.users.status', $actor), ['is_active' => 0])
            ->assertSessionHasErrors('status');

        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_last_active_administrator_cannot_be_deactivated(): void
    {
        $actor = $this->makeStaff();

        $this->signInAs($actor)
            ->from(route('platform.users.edit', $actor))
            ->patch(route('platform.users.status', $actor), ['is_active' => 0])
            ->assertSessionHasErrors('status');

        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_inactive_administrator_can_be_reactivated(): void
    {
        $actor = $this->makeStaff(['email' => 'actor@example.com']);
        $target = $this->makeStaff(['email' => 'inactive@example.com', 'is_active' => false]);

        $this->signInAs($actor)
            ->patch(route('platform.users.status', $target), ['is_active' => 1])
            ->assertRedirect();

        $this->assertTrue($target->fresh()->is_active);

        $this->assertDatabaseHas('platform_audit_logs', [
            'platform_staff_id' => $actor->id,
            'action' => 'platform_staff.activated',
            'target_id' => $target->id,
        ]);
    }
}
