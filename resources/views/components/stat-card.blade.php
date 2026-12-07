@props(['label', 'value', 'icon', 'tone' => 'primary', 'href' => null, 'hint' => null])
@if ($href)<a href="{{ $href }}" class="stat-link">@endif
<div class="card h-100">
    <div class="stat-card tone-{{ $tone }}">
        <span class="icon"><i class="bi {{ $icon }}"></i></span>
        <div class="min-w-0">
            <div class="value">{{ is_numeric($value) ? number_format($value) : $value }}</div>
            <div class="label">{{ $label }}</div>
            @if ($hint)<div class="small text-muted mt-1">{{ $hint }}</div>@endif
        </div>
    </div>
</div>
@if ($href)</a>@endif
