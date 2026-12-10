<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: {{ $font ?? 'Helvetica' }}, sans-serif; font-size: 9px; color: #1f2937; }
        .header { background-color: {{ $color }}; color: {{ $textColor }}; padding: 12px 16px; }
        .header img { height: 32px; float: left; margin-right: 10px; }
        .header h1 { font-size: 14px; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td, th { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background-color: #f3f4f6; }
    </style>
</head>
<body>
    <div class="header">
        @if ($logo)
            <img src="{{ $logo }}">
        @endif
        <h1>Risk Register{{ $company ? ' — '.$company->name : '' }}</h1>
    </div>

    <table>
        <tr>
            <th>Ref No.</th>
            <th>Type</th>
            <th>Process</th>
            <th>Effect</th>
            <th>Status</th>
            <th>Latest Level</th>
            <th>Process Owner</th>
            <th>Raised At</th>
        </tr>
        @forelse ($risks as $risk)
            @php $latest = $risk->assessments->sortByDesc('assessed_at')->first(); @endphp
            <tr>
                <td>{{ $risk->reference_no }}</td>
                <td>{{ ucfirst($risk->type) }}</td>
                <td>{{ $risk->section->title ?? '—' }}</td>
                <td>{{ \Illuminate\Support\Str::limit($risk->description, 80) }}</td>
                <td>{{ $risk->status }}</td>
                <td>{{ $latest->level ?? '—' }}</td>
                <td>{{ $risk->section?->processOwner?->last_name ?? '—' }}</td>
                <td>{{ optional($risk->raised_at)->format('M d, Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="8">No risks recorded.</td></tr>
        @endforelse
    </table>
</body>
</html>
