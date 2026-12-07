@props(['title' => null, 'scanner' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $settings->get('portal_tagline') }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $settings->get('portal_title') }} — {{ $settings->get('institution_name') }}</title>
    @if ($settings->logoUrl())<link rel="icon" href="{{ $settings->logoUrl() }}">@endif
    @vite(array_filter(['resources/css/app.css', 'resources/js/app.js', $scanner ? 'resources/js/scanner.js' : null]))
    <x-brand-style />
</head>
<body class="public-body">
<nav class="navbar navbar-expand-lg public-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <x-brand-logo />
            <span>
                {{ $settings->get('institution_name') }}
                <small class="d-block fw-normal text-muted" style="font-size:.75rem">{{ $settings->get('portal_title') }}</small>
            </span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#verify">Verify</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#how-it-works">How it works</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#faq">FAQ</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#contact">Contact</a></li>
                <li class="nav-item ms-lg-2"><a class="btn btn-outline-primary btn-sm" href="{{ route('login') }}"><i class="bi bi-lock me-1"></i>Staff Login</a></li>
            </ul>
        </div>
    </div>
</nav>

{{ $slot }}

<footer class="public-footer" id="contact">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <x-brand-logo />
                    <h3 class="mb-0">{{ $settings->get('institution_name') }}</h3>
                </div>
                <p class="mb-0">{{ $settings->get('footer_text') }}</p>
            </div>
            <div class="col-sm-6 col-lg-4">
                <h3 class="mb-3">Contact the Institution</h3>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    @if ($settings->get('institution_address'))<li><i class="bi bi-geo-alt me-2"></i>{{ $settings->get('institution_address') }}</li>@endif
                    @if ($settings->get('institution_email'))<li><i class="bi bi-envelope me-2"></i><a href="mailto:{{ $settings->get('institution_email') }}">{{ $settings->get('institution_email') }}</a></li>@endif
                    @if ($settings->get('institution_phone'))<li><i class="bi bi-telephone me-2"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->get('institution_phone')) }}">{{ $settings->get('institution_phone') }}</a></li>@endif
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3">
                <h3 class="mb-3">Quick Links</h3>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    @if ($settings->get('institution_website'))<li><a href="{{ $settings->get('institution_website') }}" target="_blank" rel="noopener">Official Website <i class="bi bi-box-arrow-up-right small"></i></a></li>@endif
                    <li><a href="{{ route('home') }}#verify">Verify a Leaflet</a></li>
                    <li><a href="{{ route('home') }}#faq">Frequently Asked Questions</a></li>
                    <li><a href="{{ route('login') }}">Staff Portal</a></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary-subtle opacity-25 my-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 small">
            <span>&copy; {{ now()->year }} {{ $settings->get('institution_name') }}. All rights reserved.</span>
            <span>{{ $settings->get('portal_title') }}</span>
        </div>
    </div>
</footer>
</body>
</html>
