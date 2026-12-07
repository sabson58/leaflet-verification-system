<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $definition['title'] }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 8pt; }
        .head { border-bottom: 2px solid {{ $settings->get('primary_color') }}; padding-bottom: 3mm; margin-bottom: 4mm; }
        .inst { font-size: 13pt; font-weight: bold; color: {{ $settings->get('primary_color') }}; }
        h1 { font-size: 11pt; margin: 1mm 0; }
        .meta { color: #64748b; font-size: 7.5pt; }
        table { width: 100%; border-collapse: collapse; }
        th { background: {{ $settings->get('primary_color') }}; color: #fff; text-align: left; padding: 1.8mm; font-size: 7pt; text-transform: uppercase; }
        td { padding: 1.6mm 1.8mm; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .filters span { display: inline-block; background: #f1f5f9; border-radius: 2mm; padding: .6mm 2mm; margin-right: 1.5mm; }
        .foot { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 7pt; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
<div class="foot">{{ $settings->get('institution_name') }} · {{ $definition['title'] }} · Generated {{ now()->format('d M Y H:i') }} by {{ $generatedBy }}</div>
<div class="head">
    <div class="inst">{{ $settings->get('institution_name') }}</div>
    <h1>{{ $definition['title'] }}</h1>
    <div class="meta">Generated {{ now()->format('d F Y H:i') }} by {{ $generatedBy }} · {{ number_format($rows->count()) }} records</div>
    <div class="meta filters" style="margin-top:2mm">
        Filters:
        @forelse ($appliedFilters as $k => $v)<span>{{ $k }}: {{ $v }}</span>@empty<span>None (all records)</span>@endforelse
    </div>
    @if ($truncated)<div class="meta" style="color:#b45309">Only the first 2,000 records are included. Use CSV export for the full dataset.</div>@endif
</div>
<table>
    <thead><tr>@foreach ($definition['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($rows as $row)
        <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($definition['columns']) }}" style="text-align:center; padding: 6mm; color:#64748b">No records match the selected filters.</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
