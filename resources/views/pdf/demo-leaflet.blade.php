{{-- Used only by DemoLeafletSeeder to generate realistic sample leaflet documents. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 20mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; }
        .band { background: #0b2545; color: #fff; padding: 8mm; text-align: center; }
        .band .inst { font-size: 16pt; font-weight: bold; }
        .band .office { font-size: 10pt; color: #bae6fd; margin-top: 2mm; }
        h1 { font-size: 20pt; text-align: center; margin: 14mm 0 6mm; color: #0b2545; }
        p { font-size: 11pt; line-height: 1.6; }
        .date { text-align: center; color: #64748b; }
        .box { border: 2px dashed #94a3b8; padding: 6mm; text-align: center; margin-top: 18mm; color: #64748b; font-size: 9pt; }
    </style>
</head>
<body>
<div class="band">
    <div class="inst">{{ $settings->get('institution_name') }}</div>
    <div class="office">{{ $office }}</div>
</div>
<h1>{{ $title }}</h1>
<p class="date">Issued: {{ $issueDate->format('d F Y') }}</p>
<p>This is to inform all students, staff and members of the public of the above announcement. Further details are available from the {{ $office }}. Members of the public are advised to rely only on leaflets that verify as authentic on the institution's verification portal.</p>
<p>Signed,<br><strong>{{ $office }}</strong></p>
<div class="box">Scan the official QR code or enter the reference number at the verification portal to confirm authenticity.</div>
</body>
</html>
