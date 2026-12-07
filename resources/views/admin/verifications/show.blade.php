<x-layouts.admin title="Verification Details">
    <x-page-header title="Verification attempt" :subtitle="'ID '.strtoupper(substr($log->uuid, 0, 8))"
        :breadcrumbs="['Verification History' => route('admin.verifications.index'), 'Details' => null]" />

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center"><h2>Attempt details</h2><x-result-badge :result="$log->result" /></div>
                <div class="card-body">
                    <dl class="detail-list">
                        <dt>Verification ID</dt><dd><code>{{ $log->uuid }}</code></dd>
                        <dt>Date &amp; time</dt><dd>{{ $log->created_at->format('l, d F Y H:i:s') }}</dd>
                        <dt>Method</dt><dd>{{ $log->method->label() }}</dd>
                        <dt>Result</dt><dd>{{ $log->result->label() }}</dd>
                        <dt>Reason code</dt><dd>{{ $log->reasonLabel() ?? '—' }}</dd>
                        <dt>Submitted reference</dt><dd class="font-mono">{{ $log->submitted_reference ?? '—' }}</dd>
                        @if ($log->qrCode)<dt>QR credential</dt><dd>Version {{ $log->qrCode->version }} {!! $log->qrCode->is_current ? '<span class="badge badge-soft-success">current</span>' : '<span class="badge badge-soft-secondary">invalidated</span>' !!}</dd>@endif
                        <dt>IP address</dt><dd>{{ $log->ip_address ?? '—' }}</dd>
                        <dt>User agent</dt><dd class="small fw-normal text-break">{{ $log->user_agent ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card">
                <div class="card-header"><h2>Matched leaflet</h2></div>
                <div class="card-body">
                    @if ($log->leaflet)
                        <div class="fw-semibold">{{ $log->leaflet->title }}</div>
                        <div class="small text-muted font-mono mb-2">{{ $log->leaflet->reference_number }}</div>
                        <x-status-badge :status="$log->leaflet->status" />
                        <div class="small text-muted mt-2">{{ $log->leaflet->category?->name }} · {{ $log->leaflet->issuing_office }}</div>
                        @unless ($log->leaflet->trashed())
                            <a href="{{ route('admin.leaflets.show', $log->leaflet) }}" class="btn btn-sm btn-light mt-3">Open leaflet <i class="bi bi-arrow-right"></i></a>
                        @endunless
                    @else
                        <x-empty-state icon="bi-question-octagon" title="No leaflet matched" message="The submitted reference or QR token does not correspond to any registered leaflet. Repeated attempts may indicate a fake leaflet in circulation." />
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
