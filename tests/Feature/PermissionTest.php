<?php

namespace Tests\Feature;

use App\Enums\LeafletStatus;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    public function test_staff_cannot_access_privileged_modules(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff);

        foreach (['admin.users.index', 'admin.roles.index', 'admin.settings.edit', 'admin.audit.index', 'admin.reports.index', 'admin.categories.index', 'admin.approvals.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_super_admin_can_access_every_module(): void
    {
        $this->actingAs($this->superAdmin());

        foreach (['admin.dashboard', 'admin.leaflets.index', 'admin.users.index', 'admin.roles.index', 'admin.settings.edit', 'admin.audit.index', 'admin.reports.index', 'admin.categories.index', 'admin.approvals.index', 'admin.verifications.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_administrator_cannot_manage_settings_or_roles_by_default(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.reports.index'))->assertOk();
    }

    public function test_permissions_are_granular_not_role_names(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff)->get(route('admin.reports.index'))->assertForbidden();

        // Granting one permission directly unlocks exactly that module.
        $staff->givePermissionTo('reports.view');
        $this->actingAs($staff->fresh())->get(route('admin.reports.index'))->assertOk();
        $this->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_custom_role_permissions_are_enforced(): void
    {
        $role = Role::create(['name' => 'Auditor', 'guard_name' => 'web']);
        $role->syncPermissions(['dashboard.view', 'audit.view']);
        $user = User::factory()->create();
        $user->assignRole('Auditor');

        $this->actingAs($user)->get(route('admin.audit.index'))->assertOk();
        $this->get(route('admin.leaflets.create'))->assertForbidden();
    }

    public function test_user_without_dashboard_permission_is_blocked(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_staff_only_sees_own_leaflets(): void
    {
        $owner = $this->staff();
        $other = $this->staff();
        $leaflet = $this->makeLeaflet(LeafletStatus::Draft, [], $owner);

        $this->actingAs($other)->get(route('admin.leaflets.show', $leaflet))->assertForbidden();
        $this->actingAs($other)->get(route('admin.leaflets.index'))->assertDontSee($leaflet->reference_number);
        $this->actingAs($owner)->get(route('admin.leaflets.show', $leaflet))->assertOk();
    }

    public function test_staff_cannot_approve_leaflets(): void
    {
        $leaflet = $this->makeLeaflet(LeafletStatus::Pending);

        $this->actingAs($this->staff())->post(route('admin.leaflets.approve', $leaflet))->assertForbidden();
        $this->assertSame(LeafletStatus::Pending, $leaflet->fresh()->status);
    }

    public function test_non_super_admin_cannot_assign_super_admin_role(): void
    {
        $manager = $this->admin();
        $manager->givePermissionTo('users.manage');

        $this->actingAs($manager)->post(route('admin.users.store'), [
            'name' => 'Escalated', 'email' => 'esc@test.edu', 'role' => User::SUPER_ADMIN,
            'password' => 'Secret1234', 'password_confirmation' => 'Secret1234',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'esc@test.edu']);
    }

    public function test_non_super_admin_cannot_grant_privileged_permissions(): void
    {
        $manager = $this->admin();
        $manager->givePermissionTo('users.manage');

        $this->actingAs($manager)->post(route('admin.users.store'), [
            'name' => 'Escalated', 'email' => 'esc@test.edu', 'role' => User::STAFF, 'permissions' => ['settings.manage'],
            'password' => 'Secret1234', 'password_confirmation' => 'Secret1234',
        ])->assertSessionHasErrors('permissions');
    }

    public function test_super_admin_can_create_staff_and_assign_permissions(): void
    {
        $this->actingAs($this->superAdmin())->post(route('admin.users.store'), [
            'name' => 'New Officer', 'email' => 'new@test.edu', 'role' => User::STAFF,
            'permissions' => ['reports.view'], 'password' => 'Secret1234', 'password_confirmation' => 'Secret1234', 'is_active' => 1,
        ])->assertRedirect();

        $user = User::where('email', 'new@test.edu')->firstOrFail();
        $this->assertTrue($user->hasRole(User::STAFF));
        $this->assertTrue($user->can('reports.view'));
        $this->assertFalse($user->can('settings.manage'));
    }

    public function test_admin_can_deactivate_but_not_self(): void
    {
        $super = $this->superAdmin();
        $staff = $this->staff();

        $this->actingAs($super)->patch(route('admin.users.toggle-active', $staff))->assertRedirect();
        $this->assertFalse($staff->fresh()->is_active);

        $this->patch(route('admin.users.toggle-active', $super))->assertForbidden();
    }

    public function test_admin_can_reset_staff_password(): void
    {
        $staff = $this->staff();
        $this->actingAs($this->superAdmin())->put(route('admin.users.password', $staff), [
            'password' => 'Brand1New2', 'password_confirmation' => 'Brand1New2',
        ])->assertRedirect();

        $this->assertTrue(password_verify('Brand1New2', $staff->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.password_reset']);
    }

    public function test_system_roles_cannot_be_deleted(): void
    {
        $role = Role::findByName(User::STAFF);
        $this->actingAs($this->superAdmin())->delete(route('admin.roles.destroy', $role))->assertForbidden();
    }
}
