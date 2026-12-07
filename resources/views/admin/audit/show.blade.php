<x-layouts.admin title="Audit Entry">
    <x-page-header title="Audit entry" :subtitle="$log->description" :breadcrumbs="['Audit Logs' => route('admin.audit.index'), 'Entry' => null]" />

    <div class="row g-3">
        <div class="col-xl-5">
            <div class="card">
                <div class="card-body">
                    <dl class="detail-list" style="grid-template-columns: 130px 1fr">
                        <dt>Date &amp; time</dt><dd>{{ $log->created_at->format('d M Y H:i:s') }}</dd>
                        <dt>User</dt><dd>{{ $log->user?->name ?? 'System' }}</dd>
                        <dt>Action</dt><dd><code>{{ $log->action }}</code></dd>
                        <dt>Resource</dt><dd>{{ $log->subjectTypeLabel() ?? '—' }}@if($log->subject_label): {{ $log->subject_label }}@endif</dd>
                        <dt>IP address</dt><dd>{{ $log->ip_address ?? '—' }}</dd>
                        <dt>User agent</dt><dd class="small fw-normal text-break">{{ $log->user_agent ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header"><h2>Recorded changes / details</h2></div>
                <div class="card-body">
                    @php $props = $log->properties ?? []; $changes = $props['changes'] ?? null; unset($props['changes']); @endphp
                    @if (is_array($changes) && $changes)
                        <div class="table-responsive mb-3">
                            <table class="table table-sm">
                                <thead><tr><th>Field</th><th>Old value</th><th>New value</th></tr></thead>
                                <tbody>
                                @foreach ($changes as $field => $c)
                                    <tr>
                                        <td class="small fw-semibold">{{ \Illuminate\Support\Str::headline($field) }}</td>
                                        <td class="small text-danger text-break">{{ is_array($c['old'] ?? null) ? implode(', ', $c['old']) : ($c['old'] ?? '—') }}</td>
                                        <td class="small text-success text-break">{{ is_array($c['new'] ?? null) ? implode(', ', $c['new']) : ($c['new'] ?? '—') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @if ($props)
                        <pre class="bg-light p-3 rounded-3 small mb-0" style="white-space: pre-wrap">{{ json_encode($props, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                    @elseif (! $changes)
                        <p class="text-muted mb-0">No additional details were recorded for this action.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
