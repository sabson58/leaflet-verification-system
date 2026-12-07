<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        $this->authorize('roles.manage');

        return view('admin.roles.index', [
            'roles' => Role::query()->withCount(['users', 'permissions'])->orderBy('name')->get(),
            'systemRoles' => Permissions::systemRoles(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('roles.manage');

        return view('admin.roles.form', ['role' => new Role, 'permissionGroups' => Permissions::GROUPS, 'assigned' => []]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $role = Role::create(['name' => $request->validated('name'), 'guard_name' => 'web']);
        $role->syncPermissions($request->validated('permissions', []));
        $this->audit->log('role.created', "Created role {$role->name}", $role, ['permissions' => $request->validated('permissions', [])]);

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} created.");
    }

    public function edit(Role $role): View
    {
        $this->authorize('roles.manage');
        abort_if($role->name === User::SUPER_ADMIN, 403, 'The Super Administrator role always has every permission.');

        return view('admin.roles.form', [
            'role' => $role,
            'permissionGroups' => Permissions::GROUPS,
            'assigned' => $role->permissions->pluck('name')->all(),
            'isSystem' => in_array($role->name, Permissions::systemRoles(), true),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->name === User::SUPER_ADMIN, 403);

        $before = $role->permissions->pluck('name')->all();
        // System roles keep their names so code references stay valid.
        if (! in_array($role->name, Permissions::systemRoles(), true)) {
            $role->update(['name' => $request->validated('name')]);
        }
        $role->syncPermissions($request->validated('permissions', []));

        $this->audit->log('role.updated', "Updated permissions of role {$role->name}", $role, [
            'permissions' => ['old' => $before, 'new' => $request->validated('permissions', [])],
        ]);

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} updated.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('roles.manage');
        abort_if(in_array($role->name, Permissions::systemRoles(), true), 403, 'System roles cannot be deleted.');

        if ($role->users()->exists()) {
            return back()->with('error', 'This role is assigned to users. Reassign them before deleting it.');
        }

        $this->audit->log('role.deleted', "Deleted role {$role->name}", $role);
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }
}
