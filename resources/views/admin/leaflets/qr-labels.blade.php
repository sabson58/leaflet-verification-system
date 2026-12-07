@php
    $dims = ['small' => ['w' => '45mm', 'qr' => '30mm'], 'medium' => ['w' => '62mm', 'qr' => '42mm'], 'large' => ['w' => '90mm', 'qr' => '64mm']][$size];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>QR labels · {{ $leaflet->reference_number }}</title>
    @vite(['resources/css/app.css'])
    <x-brand-style />
    <style>
        body { background: #f1f5f9; }
        .sheet { display: flex; flex-wrap: wrap; gap: 6mm; padding: 10mm; background: #fff; max-width: 210mm; margin: 0 auto; }
        .label { width: {{ $dims['w'] }}; border: 1px dashed #cbd5e1; border-radius: 3mm; padding: 3mm; text-align: center; page-break-inside: avoid; }
        .label img { width: {{ $dims['qr'] }}; height: {{ $dims['qr'] }}; }
        .label .inst { font-size: 7pt; font-weight: 700; color: var(--brand); line-height: 1.15; }
        .label .ref { font-family: ui-monospace, Consolas, monospace; font-size: 7.5pt; font-weight: 700; margin-top: 1mm; }
        .label .hint { font-size: 6pt; color: #475569; }
        @media print { body { background: #fff; } .sheet { padding: 0; max-width: none; } .toolbar { display: none !important; } @page { size: A4; margin: 10mm; } }
    </style>
</head>
<body>
<div class="toolbar no-print container py-3" style="max-width: 210mm">
    <form class="d-flex flex-wrap align-items-end gap-2" method="GET">
        <div><label class="form-label small mb-1" for="count">Labels</label><input class="form-control form-control-sm" type="number" id="count" name="count" min="1" max="48" value="{{ $count }}"></div>
        <div><label class="form-label small mb-1" for="size">Size</label>
            <select class="form-select form-select-sm" id="size" name="size">@foreach (['small', 'medium', 'large'] as $s)<option value="{{ $s }}" @selected($size === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <button class="btn btn-sm btn-light" type="submit">Update</button>
        <button class="btn btn-sm btn-primary ms-auto" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
    </form>
    <p class="small text-muted mt-2 mb-0">Leaflet: <strong>{{ $leaflet->title }}</strong></p>
</div>
<div class="sheet">
    @for ($i = 0; $i < $count; $i++)
        <div class="label">
            <div class="inst">{{ $settings->get('institution_name') }}</div>
            <img src="{{ $qrDataUri }}" alt="QR code">
            <div class="ref">{{ $leaflet->reference_number }}</div>
            <div class="hint">Scan to verify authenticity<br>{{ parse_url(url('/'), PHP_URL_HOST) }}</div>
        </div>
    @endfor
</div>
</body>
</html>
