@foreach (['success' => 'bi-check-circle-fill', 'error' => 'bi-exclamation-octagon-fill', 'warning' => 'bi-exclamation-triangle-fill', 'status' => 'bi-info-circle-fill'] as $key => $icon)
    @if (session($key))
        <div class="alert alert-{{ $key === 'error' ? 'danger' : ($key === 'status' ? 'info' : $key) }} alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
            <i class="bi {{ $icon }} mt-1"></i>
            <div>{{ session($key) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
@if ($errors->any() && ! ($hideErrors ?? false))
    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
        <i class="bi bi-exclamation-octagon-fill mt-1"></i>
        <div>
            <strong>Please correct the following:</strong>
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    </div>
@endif
