<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: {{ $font ?? 'Helvetica' }}, sans-serif; font-size: 11px; color: #1f2937; }
        .header { background-color: {{ $color }}; color: {{ $textColor }}; padding: 14px 18px; }
        .header img { height: 40px; float: left; margin-right: 12px; }
        .header h1 { font-size: 16px; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        td, th { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f3f4f6; width: 28%; }
        h2 { font-size: 13px; margin-top: 20px; margin-bottom: 6px; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; }
    </style>
</head>
<body>
    <div class="header">
        @if ($logo)
            <img src="{{ $logo }}">
        @endif
        <h1>Risk / Opportunity Record — {{ $risk->reference_no }}</h1>
    </div>

    <table>
        <tr><th>Type</th><td>{{ ucfirst($risk->type) }}</td></tr>
        <tr><th>Process</th><td>{{ $risk->section->title ?? '—' }}</td></tr>
        <tr><th>Status</th><td>{{ $risk->status }}</td></tr>
        <tr><th>Process Owner</th><td>{{ $risk->section?->processOwner ? $risk->section->processOwner->last_name.', '.$risk->section->processOwner->first_name : 'Unassigned' }}</td></tr>
        <tr><th>Raised At</th><td>{{ optional($risk->raised_at)->format('M d, Y') }}</td></tr>
        <tr><th>Effect</th><td>{{ $risk->description }}</td></tr>
        <tr><th>Causal Factor</th><td>{{ $risk->cause ?: '—' }}</td></tr>
        <tr><th>Context</th><td>{{ $risk->context ?: '—' }}</td></tr>
        <tr><th>Remarks</th><td>{{ $risk->remarks ?: '—' }}</td></tr>
    </table>

    <h2>Assessment History</h2>
    <table>
        <tr><th>Stage</th><th>Probability</th><th>Consequence</th><th>Rating</th><th>Level</th><th>Date</th></tr>
        @forelse ($risk->assessments as $assessment)
            <tr>
                <td style="width:auto">{{ ucfirst($assessment->stage) }}</td>
                <td style="width:auto">{{ $assessment->likelihood }}</td>
                <td style="width:auto">{{ $assessment->consequence_rating }}</td>
                <td style="width:auto">{{ $assessment->rating }}</td>
                <td style="width:auto">{{ $assessment->level }}</td>
                <td style="width:auto">{{ $assessment->assessed_at->format('M d, Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="6">No assessments recorded.</td></tr>
        @endforelse
    </table>

    <h2>Treatment / Action Plan</h2>
    <table>
        <tr><th>Option</th><th>Action</th><th>Responsible</th><th>Target Date</th><th>Status</th><th>Effectiveness</th></tr>
        @forelse ($risk->treatments as $treatment)
            <tr>
                <td style="width:auto">{{ ucfirst($treatment->option) }}</td>
                <td style="width:auto">{{ $treatment->action }}</td>
                <td style="width:auto">{{ $treatment->responsible->last_name ?? '—' }}</td>
                <td style="width:auto">{{ optional($treatment->target_date)->format('M d, Y') }}</td>
                <td style="width:auto">{{ $treatment->status }}</td>
                <td style="width:auto">{{ $treatment->effectiveness ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6">No treatment actions recorded.</td></tr>
        @endforelse
    </table>

    @if ($risk->soarEntries->isNotEmpty())
        <h2>Linked SOAR Entries</h2>
        <table>
            <tr><th>Quadrant</th><th>Title</th></tr>
            @foreach ($risk->soarEntries as $entry)
                <tr><td style="width:auto">{{ ucfirst($entry->quadrant) }}</td><td style="width:auto">{{ $entry->title }}</td></tr>
            @endforeach
        </table>
    @endif
</body>
</html>
