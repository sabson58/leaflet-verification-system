<x-layouts.admin title="Staff Management">
    <x-page-header title="Staff management" subtitle="Create accounts, assign roles and control access." :breadcrumbs="['Staff' => null]">
        <x-slot:actions>
            @can('create', \App\Models\User::class)
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Add staff</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card filter-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-lock>
                <div class="col-md-5"><label class="form-label small" for="search">Search</label><input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Name or email"></div>
                <div class="col-6 col-md-3"><label class="form-label small" for="role">Role</label>
                    <select id="role" name="role" class="form-select form-select-sm"><option value="">All roles</option>@foreach ($roles as $r)<option value="{{ $r }}" @selected(($filters['role'] ?? '') === $r)>{{ $r }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label class="form-label small" for="status">Status</label>
                    <select id="status" name="status" class="form-select form-select-sm"><option value="">All</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option></select></div>
                <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary btn-sm flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button><a href="{{ route('admin.users.index') }}" class="btn btn-light btn-sm"><i class="bi bi-x-lg"></i></a></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Staff member</th><th>Role</th><th class="d-none d-md-table-cell">Leaflets</th><th class="d-none d-lg-table-cell">Last login</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar">{{ $u->initials() }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.show', $u) }}" class="cell-title">{{ $u->name }}</a>
                                    <div class="cell-sub">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-soft-primary">{{ $u->primaryRoleName() }}</span></td>
                        <td class="d-none d-md-table-cell">{{ $u->leaflets_count }}</td>
                        <td class="d-none d-lg-table-cell small text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td>{!! $u->is_active ? '<span class="badge badge-soft-success">Active</span>' : '<span class="badge badge-soft-danger">Inactive</span>' !!}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-light btn-icon" title="View"><i class="bi bi-eye"></i></a>
                            @can('update', $u)<a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-light btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>@endcan
                            @can('toggleActive', $u)
                                <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}" class="d-inline" data-confirm="{{ $u->is_active ? 'Deactivate this account? The user will be signed out immediately.' : 'Activate this account?' }}">@csrf @method('PATCH')
                                    <button class="btn btn-sm btn-light btn-icon" type="submit" title="{{ $u->is_active ? 'Deactivate' : 'Activate' }}"><i class="bi {{ $u->is_active ? 'bi-person-dash text-danger' : 'bi-person-check text-success' }}"></i></button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state icon="bi-people" title="No staff accounts match your filters" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
    </div>
</x-layouts.admin>
