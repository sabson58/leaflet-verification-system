<x-layouts.admin title="Leaflets">
    <x-page-header :title="auth()->user()->can('leaflets.view-any') ? 'Leaflets' : 'My Leaflets'"
        subtitle="Search, filter and manage registered institutional leaflets."
        :breadcrumbs="['Leaflets' => null]">
        <x-slot:actions>
            @can('create', \App\Models\Leaflet::class)
                <a href="{{ route('admin.leaflets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Register leaflet</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <ul class="nav nav-underline mb-3">
        @if (auth()->user()->can('leaflets.view-any'))
            <li class="nav-item"><a class="nav-link {{ $scope === 'all' ? 'active' : '' }}" href="{{ route('admin.leaflets.index', ['scope' => 'all']) }}">All leaflets</a></li>
        @endif
        <li class="nav-item"><a class="nav-link {{ $scope === 'mine' ? 'active' : '' }}" href="{{ route('admin.leaflets.index', ['scope' => 'mine']) }}">Registered by me</a></li>
        @can('leaflets.restore')
            <li class="nav-item"><a class="nav-link {{ $scope === 'archived' ? 'active' : '' }}" href="{{ route('admin.leaflets.index', ['scope' => 'archived']) }}"><i class="bi bi-archive me-1"></i>Archived</a></li>
        @endcan
    </ul>

    <div class="card filter-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-lock>
                <input type="hidden" name="scope" value="{{ $scope }}">
                <div class="col-12 col-lg-3">
                    <label class="form-label small" for="search">Search</label>
                    <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Title, reference or office">
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small" for="status">Status</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        @foreach (\App\Enums\LeafletStatus::options() as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small" for="category">Category</label>
                    <select id="category" name="category" class="form-select form-select-sm">
                        <option value="">All categories</option>
                        @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(($filters['category'] ?? '') === $c->slug)>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small" for="department">Department</label>
                    <select id="department" name="department" class="form-select form-select-sm">
                        <option value="">All departments</option>
                        @foreach ($departments as $d)<option value="{{ $d }}" @selected(($filters['department'] ?? '') === $d)>{{ $d }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-1">
                    <label class="form-label small" for="from">Issued from</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-3 col-lg-1">
                    <label class="form-label small" for="to">Issued to</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-6 col-lg-1 d-flex gap-1">
                    <button class="btn btn-primary btn-sm flex-fill" type="submit"><i class="bi bi-funnel"></i><span class="d-lg-none ms-1">Filter</span></button>
                    <a href="{{ route('admin.leaflets.index', ['scope' => $scope]) }}" class="btn btn-light btn-sm" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2>{{ number_format($leaflets->total()) }} {{ \Illuminate\Support\Str::plural('leaflet', $leaflets->total()) }}</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Leaflet</th>
                        <th class="d-none d-lg-table-cell">Category</th>
                        <th class="d-none d-xl-table-cell">Department</th>
                        <th class="d-none d-md-table-cell">Issue / Expiry</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($leaflets as $l)
                    <tr>
                        <td style="min-width: 240px">
                            @if ($l->trashed())
                                <span class="cell-title">{{ $l->title }}</span>
                            @else
                                <a href="{{ route('admin.leaflets.show', $l) }}" class="cell-title">{{ $l->title }}</a>
                            @endif
                            <div class="cell-sub"><span class="font-mono">{{ $l->reference_number }}</span> · {{ $l->creator?->name }}</div>
                        </td>
                        <td class="d-none d-lg-table-cell small">{{ $l->category?->name }}</td>
                        <td class="d-none d-xl-table-cell small">{{ $l->department ?: '—' }}</td>
                        <td class="d-none d-md-table-cell small text-nowrap">{{ $l->issue_date->format('d M Y') }}<br><span class="text-muted">{{ $l->expiry_date?->format('d M Y') ?? 'No expiry' }}</span></td>
                        <td>
                            @if ($l->trashed())<span class="badge badge-soft-secondary"><i class="bi bi-archive me-1"></i>Archived</span>
                            @else <x-status-badge :status="$l->status" /> @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($l->trashed())
                                @can('unarchive', $l)
                                    <form method="POST" action="{{ route('admin.leaflets.unarchive', $l->uuid) }}" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore</button>
                                    </form>
                                @endcan
                            @else
                                <a href="{{ route('admin.leaflets.show', $l) }}" class="btn btn-sm btn-light btn-icon" title="View" data-bs-toggle="tooltip"><i class="bi bi-eye"></i></a>
                                @can('update', $l)
                                    <a href="{{ route('admin.leaflets.edit', $l) }}" class="btn btn-sm btn-light btn-icon" title="Edit" data-bs-toggle="tooltip"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('viewQr', $l)
                                    @if ($l->status !== \App\Enums\LeafletStatus::Revoked)
                                        <a href="{{ route('admin.leaflets.show', $l) }}#qr" class="btn btn-sm btn-light btn-icon" title="QR code" data-bs-toggle="tooltip"><i class="bi bi-qr-code"></i></a>
                                    @endif
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">
                        <x-empty-state icon="bi-files" title="No leaflets found" message="Try adjusting the filters, or register a new leaflet.">
                            @can('create', \App\Models\Leaflet::class)
                                <a href="{{ route('admin.leaflets.create') }}" class="btn btn-primary btn-sm mt-3"><i class="bi bi-plus-lg me-1"></i> Register leaflet</a>
                            @endcan
                        </x-empty-state>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($leaflets->hasPages())<div class="card-footer">{{ $leaflets->links() }}</div>@endif
    </div>
</x-layouts.admin>
