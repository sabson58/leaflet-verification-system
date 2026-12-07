@props(['icon' => 'bi-inbox', 'title' => 'Nothing here yet', 'message' => null])
<div class="empty-state">
    <i class="bi {{ $icon }}"></i>
    <div class="fw-semibold text-dark mb-1">{{ $title }}</div>
    @if ($message)<div class="small">{{ $message }}</div>@endif
    {{ $slot }}
</div>
