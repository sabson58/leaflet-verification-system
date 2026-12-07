@if ($settings->logoUrl())
    <img src="{{ $settings->logoUrl() }}" alt="{{ $settings->get('institution_name') }} logo" {{ $attributes }}>
@else
    <span class="brand-mark" aria-hidden="true" {{ $attributes }}>{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($settings->get('institution_short_name') ?: $settings->get('institution_name'), 0, 3)) }}</span>
@endif
