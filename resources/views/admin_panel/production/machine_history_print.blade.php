<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Machine History - {{ $machine->name }}</title>
<style>
    *, *::before, *::after { box-sizing: border-box; }

    body {
        font-family: 'Arial', 'Helvetica', sans-serif;
        color: #0f172a;
        background: #f1f5f9;
        margin: 0;
        padding: 0;
        font-size: 12px;
    }

    .control-bar {
        position: sticky;
        top: 0;
        z-index: 100;
        background: #0f172a;
        color: #fff;
        padding: 8px 12px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
    }
    .ctrl-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 12px;
        border-radius: 5px;
        border: 1px solid #475569;
        background: #1e293b;
        color: #e2e8f0;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }
    .ctrl-btn:hover { background: #334155; color: #fff; }
    .ctrl-btn-print { background: #16a34a; border-color: #22c55e; color: #fff; }
    .ctrl-btn-print:hover { background: #15803d; }
    .ctrl-title { font-size: 12px; font-weight: 700; color: #cbd5e1; }

    .sheet {
        background: #fff;
        max-width: 1040px;
        margin: 16px auto 32px;
        padding: 24px 28px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
    }

    .doc-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 12px;
        margin-bottom: 14px;
    }
    .doc-title { font-size: 20px; font-weight: 800; margin: 0; letter-spacing: 0.2px; }
    .doc-sub { font-size: 11px; color: #475569; margin-top: 3px; }
    .doc-meta { text-align: right; font-size: 11px; color: #475569; line-height: 1.55; }
    .doc-meta strong { color: #0f172a; }

    .machine-box {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 24px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 10px 14px;
        margin-bottom: 12px;
        font-size: 12px;
    }
    .machine-box span { color: #64748b; }
    .machine-box strong { color: #0f172a; }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin-bottom: 14px;
    }
    .summary-card {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 8px 12px;
        background: #fff;
    }
    .summary-card .lbl { font-size: 10px; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; font-weight: 700; }
    .summary-card .val { font-size: 17px; font-weight: 800; margin-top: 2px; }
    .summary-card .sub { font-size: 10px; color: #64748b; margin-top: 1px; }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }
    thead th {
        background: #0f172a;
        color: #fff;
        text-align: left;
        padding: 7px 8px;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }
    tbody td {
        padding: 7px 8px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
    }
    tbody tr:nth-child(even) { background: #f8fafc; }
    .right { text-align: right; }
    .nowrap { white-space: nowrap; }
    .muted { color: #64748b; }
    .badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 20px;
        font-size: 9.5px;
        font-weight: 700;
        background: #e2e8f0;
        color: #334155;
        white-space: nowrap;
    }
    .badge-running { background: #dcfce7; color: #166534; }
    .badge-transferred { background: #dbeafe; color: #1d4ed8; }
    .badge-removed { background: #fee2e2; color: #b91c1c; }
    .remarks { font-size: 9.5px; color: #64748b; margin-top: 2px; }

    .doc-foot {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        margin-top: 26px;
        padding-top: 10px;
        border-top: 1px solid #cbd5e1;
        font-size: 10.5px;
        color: #475569;
    }
    .sign-line {
        margin-top: 26px;
        border-top: 1px solid #475569;
        width: 180px;
        text-align: center;
        padding-top: 4px;
        font-size: 10.5px;
    }

    @media (max-width: 700px) {
        .summary-grid { grid-template-columns: repeat(2, 1fr); }
        .doc-head { flex-direction: column; }
        .doc-meta { text-align: left; }
    }

    @media print {
        body { background: #fff; }
        .no-print { display: none !important; }
        .sheet {
            margin: 0;
            padding: 0;
            max-width: 100%;
            box-shadow: none;
        }
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    }
</style>
</head>
<body>

<div class="control-bar no-print">
    <div class="ctrl-title">Machine History — {{ $machine->name }}</div>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <button type="button" class="ctrl-btn ctrl-btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
        <button type="button" class="ctrl-btn" onclick="window.close()">Close</button>
    </div>
</div>

<div class="sheet">
    <div class="doc-head">
        <div>
            <h1 class="doc-title">Machine Production History</h1>
            <div class="doc-sub">
                @if($machine->branch && $machine->branch->name)
                    {{ $machine->branch->name }} &bull;
                @endif
                Product-wise machine usage &amp; time report
            </div>
        </div>
        <div class="doc-meta">
            <div>Printed At: <strong>{{ $printedAt }}</strong></div>
            <div>Printed By: <strong>{{ $printedBy }}</strong></div>
        </div>
    </div>

    <div class="machine-box">
        <div><span>Machine:</span> <strong>{{ $machine->name }}</strong></div>
        @if($machine->code)
            <div><span>Code:</span> <strong>{{ $machine->code }}</strong></div>
        @endif
        <div><span>Default Process:</span> <strong>{{ $machine->defaultStageName() ?: 'Any' }}</strong></div>
        @if($machine->capacity_note)
            <div><span>Capacity:</span> <strong>{{ $machine->capacity_note }}</strong></div>
        @endif
        <div><span>Status:</span> <strong>{{ ucfirst($machine->status) }}</strong></div>
    </div>

    @if(!empty($filterLabels))
        <div class="machine-box" style="background:#eff6ff;border-color:#bfdbfe;">
            @foreach($filterLabels as $label => $value)
                <div><span>{{ $label }}:</span> <strong>{{ $value }}</strong></div>
            @endforeach
        </div>
    @endif

    <div class="summary-grid">
        <div class="summary-card">
            <div class="lbl">Total Runs</div>
            <div class="val">{{ $totals['total_runs'] ?? 0 }}</div>
            <div class="sub">Ongoing: {{ $totals['ongoing_count'] ?? 0 }}</div>
        </div>
        <div class="summary-card">
            <div class="lbl">Total Machine Time</div>
            <div class="val">{{ $totals['total_duration'] ?? '0s' }}</div>
            <div class="sub">Sum of all runs</div>
        </div>
        <div class="summary-card">
            <div class="lbl">Total Qty Produced</div>
            <div class="val">{{ rtrim(rtrim(number_format((float) ($totals['total_qty'] ?? 0), 3, '.', ''), '0'), '.') }}</div>
            <div class="sub">Transferred output</div>
        </div>
        <div class="summary-card">
            <div class="lbl">Entries</div>
            <div class="val">{{ count($rows) }}</div>
            <div class="sub">{{ !empty($totals['legacy_entries']) ? $totals['legacy_entries'] . ' legacy log entry(s)' : 'All run records' }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Batch #</th>
                <th>Started</th>
                <th>Ended</th>
                <th>Duration</th>
                <th class="right">Qty Produced</th>
                <th>Status</th>
                <th>By</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $row)
                @php
                    $isLegacy = ($row['source'] ?? '') === 'legacy';
                    $badgeCls = 'badge';
                    if (($row['status'] ?? '') === 'running') $badgeCls .= ' badge-running';
                    elseif (($row['status'] ?? '') === 'transferred') $badgeCls .= ' badge-transferred';
                    elseif (($row['status'] ?? '') === 'removed') $badgeCls .= ' badge-removed';
                    $qtyTxt = rtrim(rtrim(number_format((float) ($row['qty_produced'] ?? 0), 3, '.', ''), '0'), '.');
                    $qtyTxt = $qtyTxt === '' ? '0' : $qtyTxt;
                @endphp
                <tr>
                    <td class="muted">{{ $i + 1 }}</td>
                    <td><strong>{{ $row['product'] ?? '—' }}</strong></td>
                    <td class="nowrap">{{ $row['batch_no'] ?? '—' }}</td>
                    <td class="nowrap muted">{{ $row['started_at'] ?? '—' }}</td>
                    <td class="nowrap">
                        @if(!empty($row['is_live']))
                            <span class="badge badge-running">Running</span>
                        @elseif(!empty($row['ended_at']))
                            {{ $row['ended_at'] }}
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td class="nowrap">
                        @if(!empty($row['duration']))
                            <strong>{{ $row['duration'] }}</strong>{{ !empty($row['is_live']) ? ' (ongoing)' : '' }}
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td class="right nowrap"><strong>{{ $qtyTxt }}</strong> {{ $row['unit'] ?? '' }}</td>
                    <td><span class="{{ $badgeCls }}">{{ $row['status_label'] ?? '—' }}</span></td>
                    <td class="muted">
                        {{ $row['started_by'] ?? 'System' }}@if(!empty($row['ended_by'])) &rarr; {{ $row['ended_by'] }}@endif
                    </td>
                    <td>
                        @if(!empty($row['remarks']))
                            <div>{{ $row['remarks'] }}</div>
                        @endif
                        @if($isLegacy && !empty($row['from_stage']))
                            <div class="remarks">Stage: {{ $row['from_stage'] }} &rarr; {{ $row['to_stage'] }}</div>
                        @endif
                        @if(empty($row['remarks']) && (!$isLegacy || empty($row['from_stage'])))
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align:center;padding:24px;color:#64748b;">
                        No production history recorded for this machine with the selected filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="doc-foot">
        <div>
            Total entries: <strong>{{ count($rows) }}</strong> &nbsp;|&nbsp;
            Total time: <strong>{{ $totals['total_duration'] ?? '0s' }}</strong> &nbsp;|&nbsp;
            Total qty: <strong>{{ rtrim(rtrim(number_format((float) ($totals['total_qty'] ?? 0), 3, '.', ''), '0'), '.') ?: '0' }}</strong>
        </div>
        <div class="sign-line">Authorized Signature</div>
    </div>
</div>

@if(request()->boolean('autoprint'))
<script>
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
</script>
@endif

</body>
</html>
