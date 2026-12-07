<x-layouts.admin title="Audit Logs">
    <x-page-header title="Audit logs" subtitle="An immutable record of administrative actions. Passwords and tokens are never recorded."
        :breadcrumbs="['Audit Logs' => null]" />

    <div class="card filter-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-lock>
                <div class="col-md-3"><label class="form-label small" for="search">Search</label><input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Description or subject"></div>
                <div class="col-6 col-md-2"><label class="form-label small" for="action">Action</label>
                    <select id="action" name="action" class="form-select form-select-sm"><option value="">All actions</option>@foreach ($actions as $a)<option value="{{ $a }}" @selected(($filters['action'] ?? '') === $a)>{{ $a }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label class="form-label small" for="user">User</label>
                    <select id="user" name="user" class="form-select form-select-sm"><option value="">All users</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected((string) ($filters['user'] ?? '') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label class="form-label small" for="from">From</label><input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-1"><label class="form-label small" for="to">To</label><input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm"></div>
                <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary btn-sm flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button><a href="{{ route('admin.audit.index') }}" class="btn btn-light btn-sm"><i class="bi bi-x-lg"></i></a></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>When</th><th>User</th><th>Action</th><th>Description</th><th class="d-none d-lg-table-cell">IP</th><th></th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="small text-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="small">{{ $log->user?->name ?? 'System' }}</td>
                        <td><code class="small">{{ $log->action }}</code></td>
                        <td class="small">{{ $log->description }}</td>
                        <td class="d-none d-lg-table-cell small text-muted">{{ $log->ip_address }}</td>
                        <td class="text-end"><a href="{{ route('admin.audit.show', $log) }}" class="btn btn-sm btn-light btn-icon" title="Details"><i class="bi bi-chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state icon="bi-journal-text" title="No audit entries found" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
    </div>
</x-layouts.admin>
