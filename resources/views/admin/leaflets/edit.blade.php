<x-layouts.admin title="Edit Leaflet">
    <x-page-header :title="'Edit '.$leaflet->reference_number" :subtitle="$leaflet->title"
        :breadcrumbs="['Leaflets' => route('admin.leaflets.index'), $leaflet->reference_number => route('admin.leaflets.show', $leaflet), 'Edit' => null]" />

    @if ($leaflet->review_note)
        <div class="alert alert-warning d-flex gap-2"><i class="bi bi-arrow-counterclockwise mt-1"></i><div><strong>Corrections requested:</strong> {{ $leaflet->review_note }}</div></div>
    @endif
    @if ($leaflet->status === \App\Enums\LeafletStatus::Rejected)
        <div class="alert alert-danger d-flex gap-2"><i class="bi bi-x-octagon mt-1"></i><div><strong>Rejected:</strong> {{ $leaflet->rejection_reason }}<br><span class="small">Saving changes returns this leaflet to draft so it can be resubmitted.</span></div></div>
    @endif

    <form method="POST" action="{{ route('admin.leaflets.update', $leaflet) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        @include('admin.leaflets._form')
    </form>
</x-layouts.admin>
