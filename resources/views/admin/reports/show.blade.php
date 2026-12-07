@php $type = $definition['type']; $f = $definition['filters']; $query = array_filter($filters); @endphp
<x-layouts.admin :title="$definition['title']">
    <x-page-header :title="$definition['title']" :subtitle="$definition['description']" :breadcrumbs="['Reports' => route('admin.reports.index'), $definition['title'] => null]">
        <x-slot:actions>
            <a href="{{ route('admin.reports.csv', ['type' => $type] + $query) }}" class="btn btn-light"><i class="bi bi-filetype-csv me-1"></i> Export CSV</a>
            <a href="{{ route('admin.reports.pdf', ['type' => $type] + $query) }}" class="btn btn-primary"><i class="bi bi-filetype-pdf me-1"></i> Export PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card filter-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-lock>
                @if (in_array('from', $f))
                    <div class="col-6 col-md-2"><label class="form-label small" for="from">{{ $type === 'expired' ? 'Expired from' : ($type === 'revoked' ? 'Revoked from' : 'From') }}</label><input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm"></div>
                    <div class="col-6 col-md-2"><label class="form-label small" for="to">To</label><input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm"></div>
                @endif
                @if (in_array('category', $f))
                    <div class="col-6 col-md-2"><label class="form-label small" for="category">Category</label>
                        <select id="category" name="category" class="form-select form-select-sm"><option value="">All</option>@foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(($filters['category'] ?? '') === $c->slug)>{{ $c->name }}</option>@endforeach</select></div>
                @endif
                @if (in_array('status', $f))
                    <div class="col-6 col-md-2"><label class="form-label small" for="status">Status</label>
                        <select id="status" name="status" class="form-select form-select-sm"><option value="">All</option>@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                @endif
                @if (in_array('department', $f))
                    <div class="col-6 col-md-2"><label class="form-label small" for="department">Department</label>
                        <select id="department" name="department" class="form-select form-select-sm"><option value="">All</option>@foreach ($departments as $d)<option value="{{ $d }}" @selected(($filters['department'] ?? '') === $d)>{{ $d }}</option>@endforeach</select></div>
                @endif
                @if (in_array('result', $f))
                    <div class="col-6 col-md-2"><label class="form-label small" for="result">Result</label>
                        <select id="result" name="result" class="form-select form-select-sm"><option value="">All</option>@foreach ($results as $k => $v)<option value="{{ $k }}" @selected(($filters['result'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                @endif
                @if (in_array('method', $f))
                    <div class="col-6 col-md-2"><label class="form-label small" for="method">Method</label>
                        <select id="method" name="method" class="form-select form-select-sm"><option value="">All</option>@foreach ($methods as $k => $v)<option value="{{ $k }}" @selected(($filters['method'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                @endif
                @if (in_array('action', $f))
                    <div class="col-6 col-md-2"><label class="form-label small" for="action">Decision</label>
                        <select id="action" name="action" class="form-select form-select-sm"><option value="">All</option>@foreach ($actions as $k => $v)<option value="{{ $k }}" @selected(($filters['action'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                @endif
                <div class="col-12 col-md-2 d-flex gap-1"><button class="btn btn-primary btn-sm flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Apply</button><a href="{{ route('admin.reports.show', $type) }}" class="btn btn-light btn-sm"><i class="bi bi-x-lg"></i></a></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2>{{ number_format($records->total()) }} {{ \Illuminate\Support\Str::plural('record', $records->total()) }}</h2>
            @if ($query)<span class="small text-muted"><i class="bi bi-funnel-fill me-1"></i>Filters applied — exports use the same filters</span>@endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead><tr>@foreach ($definition['columns'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>@foreach ($row as $cell)<td class="small">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($definition['columns']) }}"><x-empty-state icon="bi-table" title="No records match these filters" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())<div class="card-footer">{{ $records->links() }}</div>@endif
    </div>
</x-layouts.admin>
