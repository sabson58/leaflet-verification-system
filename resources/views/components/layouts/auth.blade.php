@props(['title' => 'Sign in'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ $settings->get('institution_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand-style />
</head>
<body>
<div class="container-fluid">
    <div class="row min-vh-100">
        <div class="col-lg-6 d-none d-lg-flex hero align-items-center p-5">
            <div class="container" style="max-width: 520px">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <x-brand-logo />
                    <div class="fw-bold">{{ $settings->get('institution_name') }}</div>
                </div>
                <h1 class="mb-3">Secure administration for official leaflets.</h1>
                <p class="lead mb-4">Register, approve and publish institutional leaflets with tamper-evident QR credentials and a full audit trail.</p>
                <div class="trust-row">
                    <span><i class="bi bi-shield-lock me-1"></i> Role-based access</span>
                    <span><i class="bi bi-qr-code me-1"></i> Secure QR tokens</span>
                    <span><i class="bi bi-journal-check me-1"></i> Full audit trail</span>
                </div>
            </div>
        </div>
        <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 bg-white">
            <div class="w-100" style="max-width: 420px">
                <div class="d-lg-none d-flex align-items-center gap-2 mb-4">
                    <x-brand-logo />
                    <div class="fw-bold">{{ $settings->get('institution_name') }}</div>
                </div>
                {{ $slot }}
                <p class="text-center small text-muted mt-5 mb-0"><a href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Back to the public verification portal</a></p>
            </div>
        </div>
    </div>
</div>
</body>
</html>
