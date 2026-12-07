{{-- A modal that posts a mandatory written reason to a workflow endpoint. --}}
@props(['id', 'action', 'title', 'button' => 'Confirm', 'tone' => 'danger', 'label' => 'Reason', 'help' => null, 'warning' => null])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ $action }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="{{ $id }}Label">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($warning)<div class="alert alert-warning small">{{ $warning }}</div>@endif
                {{ $slot }}
                <label for="{{ $id }}_reason" class="form-label required">{{ $label }}</label>
                <textarea id="{{ $id }}_reason" name="reason" rows="4" class="form-control" required minlength="10" maxlength="1000"></textarea>
                <div class="form-text">{{ $help ?? 'At least 10 characters. This is recorded in the leaflet history and audit log.' }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-{{ $tone }}">{{ $button }}</button>
            </div>
        </form>
    </div>
</div>
