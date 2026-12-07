<x-layouts.admin title="Roles & Permissions">
    <x-page-header title="Roles & permissions" subtitle="Roles bundle granular permissions. Assign roles to staff on the staff management page."
        :breadcrumbs="['Roles' => null]">
        <x-slot:actions><a href="{{ route('admin.roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> New role</a></x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        @foreach ($roles as $role)
            @php $isSystem = in_array($role->name, $systemRoles, true); $isSuper = $role->name === \App\Models\User::SUPER_ADMIN; @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h2 class="h6 fw-bold mb-0">{{ $role->name }}</h2>
                            @if ($isSystem)<span class="badge badge-soft-secondary">System</span>@endif
                        </div>
                        <div class="d-flex gap-3 small text-muted mb-3">
                            <span><i class="bi bi-people me-1"></i>{{ $role->users_count }} {{ \Illuminate\Support\Str::plural('user', $role->users_count) }}</span>
                            <span><i class="bi bi-key me-1"></i>{{ $isSuper ? 'All' : $role->permissions_count }} permissions</span>
                        </div>
                        @if ($isSuper)
                            <p class="small text-muted mb-0">Has every permission, including any added in future. Cannot be edited.</p>
                        @endif
                    </div>
                    @unless ($isSuper)
                        <div class="card-footer d-flex gap-2">
                            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i> Edit permissions</a>
                            @unless ($isSystem)
                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Delete the role {{ $role->name }}?" class="ms-auto">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                </form>
                            @endunless
                        </div>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
