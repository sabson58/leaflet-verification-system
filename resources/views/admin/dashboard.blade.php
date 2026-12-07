<x-layouts.admin title="Dashboard">
    <x-page-header :title="\App\Services\DashboardService::greeting().', '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')"
        :subtitle="$global ? 'Institution-wide overview of leaflets and public verifications.' : 'Overview of the leaflets you have registered and how often they are verified.'">
        <x-slot:actions>
            @can('leaflets.approve')
                <a href="{{ route('admin.approvals.index') }}" class="btn btn-light"><i class="bi bi-check2-square me-1"></i> Approval queue @if($stats['pending'])<span class="badge bg-warning text-dark ms-1">{{ $stats['pending'] }}</span>@endif</a>
            @endcan
            @can('leaflets.create')
                <a href="{{ route('admin.leaflets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Register leaflet</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @php $idx = route('admin.leaflets.index'); @endphp
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><x-stat-card label="Total leaflets" :value="$stats['total']" icon="bi-files" tone="primary" :href="$idx" /></div>
        <div class="col-6 col-xl-3"><x-stat-card label="Active leaflets" :value="$stats['active']" icon="bi-patch-check" tone="success" :href="$idx.'?status=active'" /></div>
        <div class="col-6 col-xl-3"><x-stat-card label="Pending approval" :value="$stats['pending']" icon="bi-hourglass-split" tone="warning" :href="$idx.'?status=pending'" /></div>
        <div class="col-6 col-xl-3"><x-stat-card label="Rejected" :value="$stats['rejected']" icon="bi-x-octagon" tone="danger" :href="$idx.'?status=rejected'" /></div>
        <div class="col-6 col-xl-3"><x-stat-card label="Expired" :value="$stats['expired']" icon="bi-clock-history" tone="orange" :href="$idx.'?status=expired'" /></div>
        <div class="col-6 col-xl-3"><x-stat-card label="Revoked" :value="$stats['revoked']" icon="bi-slash-circle" tone="dark" :href="$idx.'?status=revoked'" /></div>
        @php $vIdx = auth()->user()->canAny(['verifications.view-any', 'verifications.view-own']) ? route('admin.verifications.index') : null; @endphp
        <div class="col-6 col-xl-2"><x-stat-card label="Verification attempts" :value="$stats['verifications']" icon="bi-shield" tone="info" :href="$vIdx" /></div>
        <div class="col-6 col-xl-2"><x-stat-card label="Successful" :value="$stats['successful']" icon="bi-shield-check" tone="success" :href="$vIdx ? $vIdx.'?result=valid' : null" /></div>
        <div class="col-12 col-xl-2"><x-stat-card label="Invalid attempts" :value="$stats['invalid']" icon="bi-shield-exclamation" tone="danger" :href="$vIdx ? $vIdx.'?result=invalid' : null" /></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2>Verification activity <span class="text-muted fw-normal small">· last 30 days</span></h2>
                    @if ($stats['verifications'])
                        <span class="badge badge-soft-success">{{ round($stats['successful'] / max(1, $stats['verifications']) * 100) }}% valid</span>
                    @endif
                </div>
                <div class="card-body"><div class="chart-box"><canvas id="chart-verification" aria-label="Daily verification attempts chart" role="img"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h2>Leaflet status</h2></div>
                <div class="card-body">
                    @if ($stats['total'])
                        <div class="chart-box"><canvas id="chart-status" aria-label="Leaflets by status chart" role="img"></canvas></div>
                    @else
                        <x-empty-state icon="bi-pie-chart" title="No leaflets yet" />
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header"><h2>Leaflet registrations <span class="text-muted fw-normal small">· last 12 months</span></h2></div>
                <div class="card-body"><div class="chart-box sm"><canvas id="chart-registration" aria-label="Monthly leaflet registrations chart" role="img"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2>Recent leaflets</h2>
                    <a href="{{ route('admin.leaflets.index') }}" class="small">View all <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Leaflet</th><th>Status</th><th class="d-none d-md-table-cell">Registered</th></tr></thead>
                        <tbody>
                        @forelse ($recentLeaflets as $l)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.leaflets.show', $l) }}" class="cell-title d-block text-truncate" style="max-width: 340px">{{ $l->title }}</a>
                                    <span class="cell-sub font-mono">{{ $l->reference_number }}</span>
                                </td>
                                <td><x-status-badge :status="$l->status" /></td>
                                <td class="d-none d-md-table-cell cell-sub">{{ $l->created_at->diffForHumans() }}<br>{{ $l->creator?->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><x-empty-state icon="bi-files" title="No leaflets registered yet" /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if ($pendingQueue->isNotEmpty())
        <div class="card mb-3 border-warning-subtle">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2><i class="bi bi-hourglass-split text-warning me-1"></i> Awaiting your review</h2>
                <a href="{{ route('admin.approvals.index') }}" class="small">Open queue <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($pendingQueue as $p)
                    <a href="{{ route('admin.leaflets.show', $p) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3 py-3">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $p->title }}</div>
                            <div class="small text-muted">{{ $p->reference_number }} · {{ $p->category?->name }} · by {{ $p->creator?->name }}</div>
                        </div>
                        <span class="small text-muted text-nowrap">{{ $p->submitted_at?->diffForHumans() }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2>Recent verification attempts</h2>
                    @if ($vIdx)<a href="{{ $vIdx }}" class="small">View all <i class="bi bi-arrow-right"></i></a>@endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>When</th><th>Reference</th><th>Method</th><th>Result</th></tr></thead>
                        <tbody>
                        @forelse ($recentVerifications as $v)
                            <tr>
                                <td class="cell-sub text-nowrap">{{ $v->created_at->diffForHumans() }}</td>
                                <td class="font-mono small">{{ $v->leaflet?->reference_number ?? $v->submitted_reference ?? '—' }}</td>
                                <td class="small">{{ $v->method->label() }}</td>
                                <td><x-result-badge :result="$v->result" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state icon="bi-shield" title="No verification attempts yet" /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2>{{ auth()->user()->can('audit.view') ? 'Recent administrative activity' : 'My recent activity' }}</h2>
                    @can('audit.view')<a href="{{ route('admin.audit.index') }}" class="small">Audit log <i class="bi bi-arrow-right"></i></a>@endcan
                </div>
                <div class="card-body">
                    @if ($recentActivities->isEmpty())
                        <x-empty-state icon="bi-journal-text" title="No activity recorded yet" />
                    @else
                        <ul class="timeline">
                            @foreach ($recentActivities as $a)
                                <li>
                                    <span class="dot"><i class="bi bi-activity"></i></span>
                                    <div class="fw-medium">{{ $a->description }}</div>
                                    <div class="meta">{{ $a->user?->name ?? 'System' }} · {{ $a->created_at->diffForHumans() }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="chart-verification-data">@json($verificationChart)</script>
    <script type="application/json" id="chart-registration-data">@json($registrationChart)</script>
    @if ($stats['total'])<script type="application/json" id="chart-status-data">@json($statusChart)</script>@endif
</x-layouts.admin>
