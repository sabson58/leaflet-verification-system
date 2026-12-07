<x-layouts.admin title="Reports">
    <x-page-header title="Reports" subtitle="Filterable reports built from live records, exportable to CSV and PDF." :breadcrumbs="['Reports' => null]" />

    <div class="row g-3">
        @foreach ($types as $key => $t)
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('admin.reports.show', $key) }}" class="stat-link">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="stat-card p-0 tone-info mb-2"><span class="icon"><i class="bi {{ $t['icon'] }}"></i></span><div class="fw-bold">{{ $t['title'] }}</div></div>
                            <p class="small text-muted mb-0">{{ $t['description'] }}</p>
                        </div>
                        <div class="card-footer small text-primary">Open report <i class="bi bi-arrow-right"></i></div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
