@php
    $hex = fn ($v, $fallback) => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $v) ? $v : $fallback;
    $brand = $hex($settings->get('primary_color'), '#0b2545');
    $accent = $hex($settings->get('accent_color'), '#0ea5e9');
    [$r, $g, $b] = sscanf($brand, '#%02x%02x%02x');
    // Lighter shades of the brand colour for hover/gradient states.
    $mix = fn ($c, $t) => sprintf('#%02x%02x%02x', ...array_map(fn ($x) => (int) round($x + (255 - $x) * $t), $c));
@endphp
<style>
    :root {
        --brand: {{ $brand }};
        --brand-700: {{ $mix([$r, $g, $b], .12) }};
        --brand-600: {{ $mix([$r, $g, $b], .22) }};
        --accent: {{ $accent }};
        --bs-primary-rgb: {{ $r }}, {{ $g }}, {{ $b }};
    }
</style>
