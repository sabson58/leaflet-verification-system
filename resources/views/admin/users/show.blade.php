<x-layouts.admin :title="$user->name">
    <x-page-header :title="$user->name" :breadcrumbs="['Staff' => route('admin.users.index'), $user->name => null]">
        <x-slot:actions>
            @can('update', $user)<a href="{{ route('admin.users.edit', $user) }}" class="btn btn-light"><i class="bi bi-pencil me-1"></i> Edit</a>@endcan
            @can('resetPassword', $user)<button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#pwModal"><i class="bi bi-key me-1"></i> Reset password</button>@endcan
            @can('toggleActive', $user)
                <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" data-confirm="{{ $user->is_active ? 'Deactivate this account? The user will be signed out immediately.' : 'Activate this account?' }}">@csrf @method('PATCH')
                    <button class="btn {{ $user->is_active ? 'btn-outline-danger' : 'btn-success' }}" type="submit"><i class="bi {{ $user->is_active ? 'bi-person-dash' : 'bi-person-check' }} me-1"></i>{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <span class="avatar avatar-lg mb-3">{{ $user->initials() }}</span>
                    <h2 class="h5 fw-bold mb-0">{{ $user->name }}</h2>
                    <div class="text-muted small mb-2">{{ $user->job_title ?: '—' }}</div>
                    <span class="badge badge-soft-primary">{{ $user->primaryRoleName() }}</span>
                    {!! $user->is_active ? '<span class="badge badge-soft-success">Active</span>' : '<span class="badge badge-soft-danger">Inactive</span>' !!}
                </div>
                <div class="card-footer small">
                    <dl class="detail-list" style="grid-template-columns: 110px 1fr">
                        <dt>Email</dt><dd>{{ $user->email }}</dd>
                        <dt>Phone</dt><dd>{{ $user->phone ?: '—' }}</dd>
                        <dt>Leaflets</dt><dd>{{ $leafletCount }}</dd>
                        <dt>Last login</dt><dd>{{ $user->last_login_at?->format('d M Y H:i') ?? 'Never' }}</dd>
                        <dt>Created</dt><dd>{{ $user->created_at->format('d M Y') }}@if($user->creator) by {{ $user->creator->name }}@endif</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-header"><h2>Effective permissions</h2></div>
                <div class="card-body">
                    @if ($user->isSuperAdmin())
                        <div class="alert alert-info small mb-0"><i class="bi bi-stars me-1"></i>Super Administrators hold every permission.</div>
                    @else
                        @php
                            $viaRole = $user->getPermissionsViaRoles()->pluck('name')->all();
                            $directP = $user->getDirectPermissions()->pluck('name')->all();
                        @endphp
                        <div class="row g-3">
                            @foreach (\App\Support\Permissions::GROUPS as $group => $perms)
                                <div class="col-md-6">
                                    <div class="perm-group">
                                        <h3>{{ $group }}</h3>
                                        @foreach ($perms as $perm => $desc)
                                            @php $has = in_array($perm, $viaRole, true) || in_array($perm, $directP, true); @endphp
                                            <div class="small {{ $has ? '' : 'text-muted opacity-50' }}">
                                                <i class="bi {{ $has ? 'bi-check-circle-fill text-success' : 'bi-dash-circle' }} me-1"></i>{{ $desc }}
                                                @if (in_array($perm, $directP, true))<span class="badge badge-soft-warning">direct</span>@endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2>Recent activity</h2></div>
                <div class="card-body">
                    @if ($activities->isEmpty())
                        <x-empty-state icon="bi-activity" title="No activity recorded" />
                    @else
                        <ul class="timeline">
                            @foreach ($activities as $a)
                                <li><span class="dot"><i class="bi bi-activity"></i></span><div class="fw-medium">{{ $a->description }}</div><div class="meta">{{ $a->created_at->format('d M Y H:i') }} · {{ $a->ip_address }}</div></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @can('resetPassword', $user)
        <div class="modal fade" id="pwModal" tabindex="-1" aria-labelledby="pwModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.users.password', $user) }}" class="modal-content border-0 shadow">@csrf @method('PUT')
                    <div class="modal-header"><h2 class="modal-title fs-5" id="pwModalLabel">Reset password for {{ $user->name }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body">
                        <p class="small text-muted">The user's existing sessions will be ended. Share the new password with them securely and ask them to change it after signing in.</p>
                        <label for="pw" class="form-label required">New password</label>
                        <input type="password" id="pw" name="password" class="form-control mb-3" required autocomplete="new-password">
                        <label for="pw2" class="form-label required">Confirm password</label>
                        <input type="password" id="pw2" name="password_confirmation" class="form-control" required autocomplete="new-password">
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Reset password</button></div>
                </form>
            </div>
        </div>
    @endcan
</x-layouts.admin>
