<x-layouts.admin title="Approval Queue">
    <x-page-header title="Approval queue" subtitle="Leaflets submitted by staff and awaiting review, oldest first."
        :breadcrumbs="['Approval Queue' => null]" />

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Leaflet</th><th class="d-none d-md-table-cell">Category</th><th class="d-none d-lg-table-cell">Submitted by</th><th>Waiting</th><th class="text-end">Review</th></tr></thead>
                <tbody>
                @forelse ($pending as $l)
                    @php $own = ! auth()->user()->can('review', $l); @endphp
                    <tr>
                        <td>
                            <a href="{{ route('admin.leaflets.show', $l) }}" class="cell-title">{{ $l->title }}</a>
                            <div class="cell-sub font-mono">{{ $l->reference_number }}</div>
                        </td>
                        <td class="d-none d-md-table-cell small">{{ $l->category?->name }}</td>
                        <td class="d-none d-lg-table-cell small">{{ $l->submitter?->name ?? $l->creator?->name }}</td>
                        <td class="small text-nowrap">{{ $l->submitted_at?->diffForHumans(null, true) }}</td>
                        <td class="text-end">
                            @if ($own)
                                <span class="badge badge-soft-secondary" title="You cannot review your own submission" data-bs-toggle="tooltip"><i class="bi bi-person-x me-1"></i>Own submission</span>
                            @else
                                <a href="{{ route('admin.leaflets.show', $l) }}" class="btn btn-sm btn-primary">Review <i class="bi bi-arrow-right"></i></a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state icon="bi-check2-all" title="All caught up" message="There are no leaflets waiting for approval." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($pending->hasPages())<div class="card-footer">{{ $pending->links() }}</div>@endif
    </div>
</x-layouts.admin>
