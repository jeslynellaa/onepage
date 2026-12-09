<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 40px 40px 50px 40px; }
        body { font-family: {{ $font }}; font-size: 9pt; color: #000; margin: 0; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .header td { vertical-align: middle; }
        .logo { max-height: 55px; max-width: 160px; }
        .company { font-size: 13pt; font-weight: 700; }
        .doc-title { font-size: 12pt; font-weight: 700; text-transform: uppercase; margin-top: 2px; }
        .meta { font-size: 8pt; color: #555; text-align: right; }

        .process { margin-top: 14px; }
        table.list th.process-heading {
            background-color: {{ $color }};
            color: {{ $text_color }};
            border-color: {{ $color }};
            font-weight: 700;
            font-size: 10pt;
            text-transform: none;
            padding: 5px 8px;
        }
        .process-owner { font-weight: 400; font-size: 8pt; }

        table.list { width: 100%; border-collapse: collapse; }
        table.list th, table.list td { border: 1px solid #999; padding: 4px 6px; text-align: left; vertical-align: top; }
        table.list th { background-color: #f0f0f0; font-size: 8pt; text-transform: uppercase; }
        table.list tr { page-break-inside: avoid; }
        .col-no { width: 4%; text-align: center; }
        .col-code { width: 14%; }
        .col-rev { width: 7%; text-align: center; }
        .col-date { width: 11%; }
        .col-status { width: 10%; }
        .col-remarks { width: 18%; }
        table.list td.empty { font-style: italic; color: #777; padding: 6px 8px; }
        .total { margin-top: 16px; font-size: 9pt; font-weight: 700; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            @if ($logo)
                <td style="width: 170px;"><img src="{{ $logo }}" class="logo" alt=""></td>
            @endif
            <td>
                <div class="company">{{ $company?->name }}</div>
                <div class="doc-title">{{ $title }}</div>
            </td>
            <td class="meta">
                Generated {{ $generatedAt->format('d M Y, g:i A') }}<br>
                by {{ $generatedBy->first_name }} {{ $generatedBy->last_name }}
            </td>
        </tr>
    </table>

    @foreach ($groups as $group)
        {{-- Short processes are kept on one page; longer ones repeat the heading on each page. --}}
        <div class="process" @if (count($group['rows']) <= 12) style="page-break-inside: avoid;" @endif>
            <table class="list">
                <thead>
                    <tr>
                        <th colspan="7" class="process-heading">
                            {{ $group['number'] ? $group['number'].'. ' : '' }}{{ $group['title'] }}
                            @if ($group['owner'])
                                <span class="process-owner">&nbsp;&middot;&nbsp;Process Owner: {{ $group['owner'] }}</span>
                            @endif
                        </th>
                    </tr>
                    @if (count($group['rows']))
                        <tr>
                            <th class="col-no">No.</th>
                            <th class="col-code">Document Code</th>
                            <th>Title</th>
                            <th class="col-rev">Rev. No.</th>
                            <th class="col-date">Effective Date</th>
                            <th class="col-status">Status</th>
                            <th class="col-remarks">Remarks</th>
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @forelse ($group['rows'] as $row)
                        <tr>
                            <td class="col-no">{{ $loop->iteration }}</td>
                            <td>{{ $row['code'] ?: '—' }}</td>
                            <td>{{ $row['title'] }}</td>
                            <td class="col-rev">{{ $row['revision'] ?? '—' }}</td>
                            <td>{{ $row['effective_date'] ?: '—' }}</td>
                            <td>{{ $row['status'] }}</td>
                            <td>{{ $row['remarks'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">No documents under this process.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endforeach

    <div class="total">Total: {{ $groups->sum(fn ($group) => count($group['rows'])) }}</div>
</body>
</html>
