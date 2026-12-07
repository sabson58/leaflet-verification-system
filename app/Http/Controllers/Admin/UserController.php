<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $users = User::query()->with('roles')->withCount('leaflets')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($filters['role'] ?? null, fn ($q, $r) => $q->role($r))
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters, 'roles' => Role::orderBy('name')->pluck('name')]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.form', $this->formData($request, new User(['is_active' => true])));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = new User($request->safe()->only(['name', 'email', 'phone', 'job_title', 'password']));
            $user->is_active = $request->boolean('is_active', true);
            $user->created_by = $request->user()->id;
            $user->email_verified_at = now();
            $user->save();
            $user->syncRoles([$request->validated('role')]);
            $user->syncPermissions($request->validated('permissions', []));

            $this->audit->log('user.created', "Created staff account {$user->email}", $user, [
                'role' => $request->validated('role'),
                'direct_permissions' => $request->validated('permissions', []),
            ]);

            return $user;
        });

        return redirect()->route('admin.users.show', $user)->with('success', "Account for {$user->name} created.");
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);
        $user->load(['roles.permissions', 'permissions', 'creator']);

        return view('admin.users.show', [
            'user' => $user,
            'leafletCount' => $user->leaflets()->count(),
            'activities' => $user->activities()->latest('created_at')->latest('id')->limit(15)->get(),
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.form', $this->formData($request, $user->load('roles', 'permissions')));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user) {
            $user->fill($request->safe()->only(['name', 'email', 'phone', 'job_title']));
            $changes = $this->audit->diff($user);
            $user->save();

            $roleChanges = [];
            if ($request->user()->can('assignRoles', $user)) {
                $beforeRoles = $user->getRoleNames()->all();
                $beforePerms = $user->getDirectPermissions()->pluck('name')->all();
                $newPerms = $request->validated('permissions', []);
                if (! $request->user()->isSuperAdmin()) {
                    // Privileged grants made by a Super Administrator are locked in the form; keep them.
                    $newPerms = array_values(array_unique(array_merge($newPerms, array_intersect($beforePerms, Permissions::PRIVILEGED))));
                }
                $user->syncRoles([$request->validated('role')]);
                $user->syncPermissions($newPerms);
                $roleChanges = [
                    'roles' => ['old' => $beforeRoles, 'new' => [$request->validated('role')]],
                    'direct_permissions' => ['old' => $beforePerms, 'new' => $newPerms],
                ];
            }

            $this->audit->log('user.updated', "Updated staff account {$user->email}", $user, ['changes' => $changes] + $roleChanges);
        });

        return redirect()->route('admin.users.show', $user)->with('success', 'Account updated.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->authorize('toggleActive', $user);
        $user->forceFill(['is_active' => ! $user->is_active])->save();

        if (! $user->is_active) {
            // End any active sessions of the deactivated account.
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $state = $user->is_active ? 'activated' : 'deactivated';
        $this->audit->log("user.{$state}", ucfirst($state)." account {$user->email}", $user);

        return back()->with('success', "Account {$state}.");
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->forceFill(['password' => $request->validated('password')])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->audit->log('user.password_reset', "Reset password for {$user->email}", $user);

        return back()->with('success', "Password for {$user->name} has been reset. Share it with them securely.");
    }

    private function formData(Request $request, User $user): array
    {
        $actor = $request->user();
        $roles = Role::query()->orderBy('name')->get()
            ->reject(fn ($r) => $r->name === User::SUPER_ADMIN && ! $actor->isSuperAdmin());

        return [
            'user' => $user,
            'roles' => $roles,
            'permissionGroups' => Permissions::GROUPS,
            'privileged' => $actor->isSuperAdmin() ? [] : Permissions::PRIVILEGED,
            'canAssign' => ! $user->exists || $actor->can('assignRoles', $user),
            'rolePermissions' => Role::with('permissions')->get()->mapWithKeys(fn ($r) => [$r->name => $r->permissions->pluck('name')]),
        ];
    }
}
