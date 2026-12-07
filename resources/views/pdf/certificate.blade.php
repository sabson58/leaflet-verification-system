<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Verification Certificate — {{ $leaflet->reference_number }}</title>
    <style>
        @page { margin: 18mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 10.5pt; }
        .frame { border: 3px solid {{ $settings->get('primary_color') }}; padding: 14mm; border-radius: 6px; }
        .head { text-align: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 6mm; margin-bottom: 8mm; }
        .head img { height: 22mm; margin-bottom: 3mm; }
        .inst { font-size: 17pt; font-weight: bold; color: {{ $settings->get('primary_color') }}; }
        .addr { font-size: 8.5pt; color: #64748b; }
        h1 { text-align: center; font-size: 15pt; letter-spacing: 2px; margin: 0 0 2mm; color: #0f172a; }
        .sub { text-align: center; color: #64748b; margin-bottom: 8mm; }
        table.details { width: 100%; border-collapse: collapse; }
        table.details td { padding: 2.5mm 2mm; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        table.details td.k { width: 38%; color: #64748b; }
        table.details td.v { font-weight: bold; }
        .qr { text-align: center; margin-top: 8mm; }
        .qr img { width: 46mm; height: 46mm; }
        .url { font-size: 7.5pt; color: #64748b; word-break: break-all; }
        .foot { margin-top: 8mm; font-size: 8pt; color: #64748b; text-align: center; }
        .badge { display: inline-block; padding: 1mm 3mm; border-radius: 3mm; background: #dcfce7; color: #166534; font-size: 8.5pt; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
<div class="frame">
    <div class="head">
        @if ($settings->logoPath())<img src="{{ $settings->logoPath() }}" alt="">@endif
        <div class="inst">{{ $settings->get('institution_name') }}</div>
        <div class="addr">{{ $settings->get('institution_address') }} · {{ $settings->get('institution_email') }} · {{ $settings->get('institution_phone') }}</div>
    </div>

    <h1>LEAFLET VERIFICATION CERTIFICATE</h1>
    <div class="sub">This certifies that the leaflet described below is registered and approved by the institution.</div>

    <table class="details">
        <tr><td class="k">Reference number</td><td class="v mono">{{ $leaflet->reference_number }}</td></tr>
        <tr><td class="k">Leaflet title</td><td class="v">{{ $leaflet->title }}</td></tr>
        <tr><td class="k">Category</td><td class="v">{{ $leaflet->category?->name }}</td></tr>
        <tr><td class="k">Issuing office</td><td class="v">{{ $leaflet->issuing_office }}</td></tr>
        @if ($leaflet->faculty)<tr><td class="k">Faculty</td><td class="v">{{ $leaflet->faculty }}</td></tr>@endif
        @if ($leaflet->department)<tr><td class="k">Department</td><td class="v">{{ $leaflet->department }}</td></tr>@endif
        <tr><td class="k">Issue date</td><td class="v">{{ $leaflet->issue_date->format('d F Y') }}</td></tr>
        <tr><td class="k">Expiry date</td><td class="v">{{ $leaflet->expiry_date?->format('d F Y') ?? 'No expiry' }}</td></tr>
        <tr><td class="k">Approved by</td><td class="v">{{ $leaflet->approver?->name ?? '—' }} @if($leaflet->approved_at)({{ $leaflet->approved_at->format('d M Y') }})@endif</td></tr>
        <tr><td class="k">Current status</td><td class="v"><span class="badge">{{ $leaflet->status->label() }}</span></td></tr>
        <tr><td class="k">Document fingerprint (SHA-256)</td><td class="v mono" style="font-size:7pt; word-break: break-all">{{ $leaflet->document_hash }}</td></tr>
    </table>

    <div class="qr">
        <img src="{{ $qrDataUri }}" alt="QR">
        <div><strong>Scan to verify</strong> · QR credential version {{ $qr->version }}</div>
        <div class="url">{{ $verifyUrl }}</div>
    </div>

    <div class="foot">
        Authenticity can be confirmed at any time at {{ url('/') }} using the reference number or QR code.<br>
        Status shown is as at {{ now()->format('d F Y H:i') }}. If the leaflet is later revoked or expires, online verification will report this.
    </div>
</div>
</body>
</html>
