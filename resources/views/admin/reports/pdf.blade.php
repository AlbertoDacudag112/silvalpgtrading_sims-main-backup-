<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $all ? 'Full Business Report' : $sections[0]['title'] . ' Report' }}</title>
    <style>
        @page {
            margin: 28px 32px 34px 32px;
            @bottom-left {
                content: "Silva LPG Trading";
                color: #6b7280;
                font-size: 8px;
            }
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                color: #6b7280;
                font-size: 8px;
            }
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1f2937;
            font-size: 8.5px;
            line-height: 1.35;
        }

        .header {
            border-bottom: 3px solid #7a1f24;
            margin-bottom: 12px;
            padding-bottom: 8px;
        }

        .brand {
            color: #7a1f24;
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }

        .document-title {
            color: #111827;
            font-size: 13px;
            font-weight: bold;
            margin: 3px 0 0 0;
        }

        .header-meta {
            width: 100%;
            margin-top: 7px;
            border-collapse: collapse;
        }

        .header-meta td {
            width: 25%;
            color: #4b5563;
            padding: 2px 6px 2px 0;
            vertical-align: top;
        }

        .header-meta strong {
            display: block;
            color: #7a1f24;
            font-size: 7px;
            text-transform: uppercase;
        }

        .section {
            page-break-before: always;
            margin-bottom: 12px;
        }

        .section.first {
            page-break-before: auto;
        }

        .section-title {
            color: #7a1f24;
            border-bottom: 1px solid #d1d5db;
            font-size: 12px;
            margin: 0 0 5px 0;
            padding-bottom: 4px;
        }

        .description {
            color: #6b7280;
            margin: 0 0 7px 0;
        }

        .framework {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }

        .framework td {
            width: 16.666%;
            border: 1px solid #e5e7eb;
            padding: 5px;
            vertical-align: top;
        }

        .framework strong {
            display: block;
            color: #7a1f24;
            font-size: 7px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .kpi-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 4px;
            margin: 0 -4px 7px -4px;
        }

        .kpi-grid td {
            width: 25%;
            border: 1px solid #e5e7eb;
            padding: 6px 7px;
            vertical-align: top;
            background: #fafafa;
        }

        .kpi-label {
            color: #6b7280;
            font-size: 7px;
            text-transform: uppercase;
        }

        .kpi-value {
            color: #111827;
            font-size: 11px;
            font-weight: bold;
            margin-top: 2px;
        }

        .kpi-sub {
            color: #9ca3af;
            font-size: 7px;
            margin-top: 2px;
        }

        .insights {
            margin: 4px 0 8px 14px;
            padding: 0;
        }

        .insights li {
            margin-bottom: 2px;
        }

        h3 {
            color: #111827;
            font-size: 9.5px;
            margin: 10px 0 3px 0;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 7px;
        }

        table.data th {
            background: #7a1f24;
            color: #ffffff;
            font-size: 7px;
            font-weight: bold;
            padding: 4px 3px;
            text-align: left;
            vertical-align: bottom;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        table.data td {
            border-bottom: 1px solid #e5e7eb;
            font-size: 7px;
            padding: 3.5px 3px;
            vertical-align: top;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        table.data tbody tr,
        table.data tfoot tr {
            page-break-inside: avoid;
        }

        table.data tr:nth-child(even) td {
            background: #fafafa;
        }

        table.data tfoot td {
            background: #f3f4f6;
            border-top: 2px solid #9ca3af;
            font-weight: bold;
        }

        table.data.compact th,
        table.data.compact td {
            font-size: 6.2px;
            padding: 3px 2.5px;
        }

        .right,
        .r {
            text-align: right;
            white-space: nowrap;
        }

        .table-note,
        .empty {
            color: #9ca3af;
            font-size: 7px;
            font-style: italic;
            margin: 0 0 4px 0;
        }
    </style>
</head>

<body>
    <div class="header">
        <p class="brand">Silva LPG Trading</p>
        <p class="document-title">{{ $all ? 'Full Business Report' : $sections[0]['title'] . ' Report' }}</p>
        <table class="header-meta">
            <tr>
                <td><strong>Report ID</strong>{{ $reportId }}</td>
                <td><strong>Generated by</strong>{{ $generatedBy }}</td>
                <td><strong>Generated on</strong>{{ $generatedAt->format('F j, Y g:i A') }}</td>
                <td><strong>Date range</strong>{{ \Carbon\Carbon::parse($f['from'])->format('M j, Y') }} – {{ \Carbon\Carbon::parse($f['to'])->format('M j, Y') }}</td>
            </tr>
        </table>
    </div>

    @foreach($sections as $section)
    @php
        $source = match ($section['key']) {
            'sales' => 'Sales module',
            'expenses' => 'Expenses module',
            'payments' => 'Payments / Sales module',
            'inventory' => 'Inventory module',
            'customers' => 'Customers / Orders module',
            'delivery' => 'Delivery / Orders module',
            'cancelled' => 'Orders cancellation module',
            default => 'Reports module',
        };
        $how = match ($section['key']) {
            'payments' => 'Payment method and payment status',
            'expenses' => 'Expense category and expense transaction',
            'sales' => 'Sale, fulfillment, and payment',
            'inventory' => 'Stock movement and transaction type',
            default => 'System transaction and report category',
        };
    @endphp
    <div class="section {{ $loop->first ? 'first' : '' }}">
        <h2 class="section-title">{{ $section['title'] }}</h2>
        @if(!empty($section['description']))
        <p class="description">{{ $section['description'] }}</p>
        @endif

        <table class="framework">
            <tr>
                <td><strong>Who</strong>{{ $generatedBy }} · record creators shown below</td>
                <td><strong>What</strong>{{ $section['title'] }} · {{ $section['key'] }}</td>
                <td><strong>When</strong>{{ $generatedAt->format('M j, Y g:i A') }} · {{ $f['days'] }} day(s)</td>
                <td><strong>Where</strong>Silva LPG Trading, Davao City · {{ $source }}</td>
                <td><strong>How</strong>{{ $how }}</td>
                <td><strong>How much</strong>Amounts, quantities, counts, and totals</td>
            </tr>
        </table>

        @if(!empty($section['kpis']))
        <h3>Summary</h3>
        <table class="kpi-grid">
            @foreach(array_chunk($section['kpis'], 4) as $row)
            <tr>
                @foreach($row as $kpi)
                <td>
                    <div class="kpi-label">{{ $kpi['label'] }}</div>
                    <div class="kpi-value">{{ $kpi['value'] }}</div>
                    @if($kpi['sub'])<div class="kpi-sub">{{ $kpi['sub'] }}</div>@endif
                </td>
                @endforeach
                @for($pad = count($row); $pad < 4; $pad++)<td></td>@endfor
            </tr>
            @endforeach
        </table>
        @endif

        @if(!empty($section['insights']))
        <h3>Key Findings</h3>
        <ul class="insights">
            @foreach($section['insights'] as $line)<li>{{ $line }}</li>@endforeach
        </ul>
        @endif

        @foreach($section['tables'] as $table)
        <h3>{{ $table['title'] }}</h3>
        @if(!empty($table['note']))<p class="table-note">{{ $table['note'] }}</p>@endif
        @if(empty($table['rows']))
        <p class="empty">No records in this period.</p>
        @else
        <table class="data {{ count($table['columns']) > 6 ? 'compact' : '' }}">
            <thead>
                <tr>
                    @foreach($table['columns'] as $column)
                    <th class="{{ $column['align'] === 'right' ? 'right' : '' }}">{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($table['rows'] as $row)
                <tr>
                    @foreach($row as $columnIndex => $cell)
                    @php
                        $pdfCell = is_array($cell) ? $cell['t'] : $cell;
                        $pdfCell = str_replace('—', '0', (string) $pdfCell);
                    @endphp
                    <td class="{{ $table['columns'][$columnIndex]['align'] === 'right' ? 'right' : '' }}">{{ $pdfCell }}</td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
            @if(!empty($table['footer']))
            <tfoot>
                <tr>
                    @foreach($table['footer'] as $columnIndex => $cell)
                    <td class="{{ $table['columns'][$columnIndex]['align'] === 'right' ? 'right' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            </tfoot>
            @endif
        </table>
        @endif
        @endforeach
    </div>
    @endforeach
</body>
</html>
