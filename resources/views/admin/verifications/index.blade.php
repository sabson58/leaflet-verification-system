<x-layouts.admin title="Verification History">
    <x-page-header title="Verification history"
        :subtitle="auth()->user()->can('verifications.view-any') ? 'Every public verification attempt, including unknown references.' : 'Verification attempts for leaflets you registered.'"
        :breadcrumbs="['Verification History' => null]" />

    <div class="row g-3 mb-3">
        @foreach (\App\Enums\VerificationResult::cases() as $r)
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ request()->fullUrlWithQuery(['result' => $r->value, 'page' => null]) }}" class="stat-link">
                    <div class="card h-100 {{ ($filters['result'] ?? '') === $r->value ? 'border-primary' : '' }}">
                        <div class="card-body py-3">
                            <div class="d-flex justify-content-between align-items-center"><x-result-badge :result="$r" /></div>
                            <div class="fs-4 fw-bold mt-2">{{ number_format($summary[$r->value] ?? 0) }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card filter-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end" data-no-lock>
                <div class="col-md-4"><label class="form-label small" for="search">Reference number</label><input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Search submitted or matched reference"></div>
                <div class="col-6 col-md-2"><label class="form-label small" for="result">Result</label>
                    <select id="result" name="result" class="form-select form-select-sm"><option value="">All</option>@foreach (\App\Enums\VerificationResult::options() as $k => $v)<option value="{{ $k }}" @selected(($filters['result'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label class="form-label small" for="method">Method</label>
                    <select id="method" name="method" class="form-select form-select-sm"><option value="">All</option>@foreach (\App\Enums\VerificationMethod::options() as $k => $v)<option value="{{ $k }}" @selected(($filters['method'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                <div class="col-6 col-md-1"><label class="form-label small" for="from">From</label><input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-1"><label class="form-label small" for="to">To</label><input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm"></div>
                <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary btn-sm flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button><a href="{{ route('admin.verifications.index') }}" class="btn btn-light btn-sm"><i class="bi bi-x-lg"></i></a></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Date &amp; time</th><th>Reference</th><th class="d-none d-lg-table-cell">Leaflet</th><th>Method</th><th>Result</th><th class="d-none d-md-table-cell">IP address</th><th></th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="small text-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="font-mono small">{{ $log->submitted_reference ?? ($log->method === \App\Enums\VerificationMethod::Qr ? 'QR token' : '—') }}</td>
                        <td class="d-none d-lg-table-cell small">
                            @if ($log->leaflet && ! $log->leaflet->trashed())<a href="{{ route('admin.leaflets.show', $log->leaflet) }}">{{ \Illuminate\Support\Str::limit($log->leaflet->title, 40) }}</a>
                            @else <span class="text-muted">Not identified</span> @endif
                        </td>
                        <td class="small">{{ $log->method->label() }}</td>
                        <td><x-result-badge :result="$log->result" /></td>
                        <td class="d-none d-md-table-cell small text-muted">{{ $log->ip_address }}</td>
                        <td class="text-end"><a href="{{ route('admin.verifications.show', $log) }}" class="btn btn-sm btn-light btn-icon" title="Details"><i class="bi bi-chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state icon="bi-shield" title="No verification attempts found" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
    </div>
</x-layouts.admin>
