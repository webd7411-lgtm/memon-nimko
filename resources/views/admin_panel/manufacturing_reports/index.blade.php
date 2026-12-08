@extends('admin_panel.layout.app')

@section('content')
@include('admin_panel.material_issues.partials.styles')

@php
    $fmtQty = function ($value) {
        $value = (float) $value;
        $formatted = number_format($value, 4, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');
        return $formatted === '' ? '0' : $formatted;
    };
    $money = fn ($value) => 'Rs ' . number_format((float)$value, 2);
@endphp

<div class="mi-page">
    <div class="container-fluid px-3 px-md-4 py-3">

        <div class="mi-hero">
            <div class="mi-hero-title">
                <div class="mi-hero-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <div>
                    <h2>Manufacturing Reports</h2>
                    <span class="mi-hero-badge">Department stock &middot; WIP &middot; Costing</span>
                </div>
            </div>
            <div class="mi-hero-actions d-flex gap-2">
                <a href="{{ route('material-issues.create') }}" class="mi-btn mi-btn-primary">
                    <i class="bi bi-box-arrow-right"></i> Material Issue
                </a>
                <a href="{{ route('production.batch-routing.index') }}" class="mi-btn mi-btn-glass">
                    <i class="bi bi-route"></i> Batch Routing
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger rounded-3 border-0 shadow-sm">{{ $errors->first() }}</div>
        @endif

        <div class="mi-card mb-3">
            <div class="mi-card-body">
                <form method="GET" action="{{ route('manufacturing-reports.index') }}" class="mi-filters">
                    <select name="material_department_id" class="mi-select">
                        <option value="">All Departments (Material)</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) request('material_department_id') === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="material_id" class="mi-select">
                        <option value="">All Materials</option>
                        @foreach (\App\Models\RawMaterial::orderBy('name')->get() as $material)
                            <option value="{{ $material->id }}" @selected((string) request('material_id') === (string) $material->id)>
                                {{ $material->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="wip_department_id" class="mi-select">
                        <option value="">All Departments (WIP)</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) request('wip_department_id') === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="batch_id" class="mi-select">
                        <option value="">Batch Cost Sheet...</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}" @selected((string) request('batch_id') === (string) $batch->id)>
                                {{ $batch->batch_no }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="mi-btn mi-btn-primary"><i class="bi bi-search"></i> Filter</button>
                    <a href="{{ route('manufacturing-reports.index') }}" class="mi-btn" style="background:#f1f5f9;color:#475569;">Reset</a>
                </form>
            </div>
        </div>

        <div class="mi-card mb-3">
            <div class="mi-card-header"><h3 class="mi-card-title">Department-wise Raw Material Consumption &amp; Balance</h3></div>
            <div class="mi-table-wrapper">
                <table class="table mi-table">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Material</th>
                            <th>Unit</th>
                            <th class="text-end">Issued</th>
                            <th class="text-end">Consumed</th>
                            <th class="text-end">Remaining</th>
                            <th class="text-end">Remaining Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($materialReport as $row)
                            <tr>
                                <td data-label="Department">{{ $row['department'] }}</td>
                                <td data-label="Material">{{ $row['material'] }}</td>
                                <td data-label="Unit">{{ $row['consumption_unit'] ?: $row['unit'] }}</td>
                                <td class="text-end" data-label="Issued">{{ $fmtQty($row['issued_qty']) }}</td>
                                <td class="text-end" data-label="Consumed">{{ $fmtQty($row['consumed_qty']) }}</td>
                                <td class="text-end" data-label="Remaining"><strong>{{ $fmtQty($row['remaining_qty']) }}</strong></td>
                                <td class="text-end" data-label="Remaining Value">{{ $money($row['remaining_value']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="mi-empty">No material issue / consumption found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mi-card mb-3">
            <div class="mi-card-header"><h3 class="mi-card-title">WIP By Department (Aging + Cost)</h3></div>
            <div class="mi-table-wrapper">
                <table class="table mi-table">
                    <thead>
                        <tr>
                            <th>Batch</th>
                            <th>Product</th>
                            <th>Department</th>
                            <th class="text-end">WIP Qty</th>
                            <th class="text-end">Done</th>
                            <th class="text-end">Days</th>
                            <th class="text-end">Total Cost</th>
                            <th class="text-end">Cost/Unit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($wipReport as $row)
                            <tr>
                                <td data-label="Batch">{{ $row['batch_no'] }}</td>
                                <td data-label="Product">{{ $row['product'] }}</td>
                                <td data-label="Department">{{ $row['department'] }}</td>
                                <td class="text-end" data-label="WIP Qty">{{ $fmtQty($row['qty_wip']) }} {{ $row['unit'] }}</td>
                                <td class="text-end" data-label="Done">{{ $fmtQty($row['qty_done']) }}</td>
                                <td class="text-end" data-label="Days">{{ $row['days'] }}</td>
                                <td class="text-end" data-label="Total Cost">{{ $money($row['total_cost']) }}</td>
                                <td class="text-end" data-label="Cost/Unit">{{ $money($row['cost_per_unit']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="mi-empty">No WIP found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mi-card mb-3">
            <div class="mi-card-header"><h3 class="mi-card-title">Batch Cost Sheet</h3></div>
            <div class="mi-card-body">
                @if (empty($batchSheet['batch']))
                    <div class="mi-empty"><i class="bi bi-receipt"></i> Batch select karein cost sheet dekhne ke liye.</div>
                @else
                    @php $batch = $batchSheet['batch']; @endphp
                    <div class="mi-summary-grid mb-3">
                        <div class="mi-summary-item">Batch: <strong>{{ $batch['batch_no'] }}</strong></div>
                        <div class="mi-summary-item">Product: <strong>{{ $batch['product'] }}</strong></div>
                        <div class="mi-summary-item">Produced: <strong>{{ $batch['produced_date'] }}</strong></div>
                        <div class="mi-summary-item">Current Department: <strong>{{ $batch['department'] }}</strong></div>
                        <div class="mi-summary-item">Qty: <strong>{{ $fmtQty($batch['qty_total']) }} {{ $batch['unit'] }}</strong></div>
                        <div class="mi-summary-item">Cost/Unit: <strong>{{ $money($batch['cost_per_unit']) }}</strong></div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-3"><div class="mi-kpi-card"><div class="mi-kpi-info"><p>Material</p><h3>{{ $money($batch['material_cost']) }}</h3></div></div></div>
                        <div class="col-md-3"><div class="mi-kpi-card"><div class="mi-kpi-info"><p>Labour</p><h3>{{ $money($batch['labour_cost']) }}</h3></div></div></div>
                        <div class="col-md-3"><div class="mi-kpi-card"><div class="mi-kpi-info"><p>Department Costs</p><h3>{{ $money($batch['department_costs']) }}</h3></div></div></div>
                        <div class="col-md-3"><div class="mi-kpi-card"><div class="mi-kpi-info"><p>Total</p><h3>{{ $money($batch['total_cost']) }}</h3></div></div></div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead class="table-light">
                                <tr><th>Department</th><th>Cost Type</th><th class="text-end">Amount</th><th>Notes</th><th>Source</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($batchSheet['entries'] as $entry)
                                    <tr>
                                        <td>{{ $entry['department'] ?: '-' }}</td>
                                        <td><span class="mi-badge">{{ ucfirst(str_replace('_', ' ', $entry['cost_type'])) }}</span></td>
                                        <td class="text-end">{{ $money($entry['amount']) }}</td>
                                        <td>{{ $entry['notes'] ?: '-' }}</td>
                                        <td>{{ $entry['source_type'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">No cost entries.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="mi-card mb-3">
            <div class="mi-card-header"><h3 class="mi-card-title">Product Actual Cost vs Sale Price &amp; Margin</h3></div>
            <div class="mi-table-wrapper">
                <table class="table mi-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Variant</th>
                            <th class="text-end">Produced Qty</th>
                            <th class="text-end">Actual Cost/Unit</th>
                            <th class="text-end">Sale Price</th>
                            <th class="text-end">Margin</th>
                            <th class="text-end">Margin %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productCosts as $row)
                            <tr>
                                <td data-label="Product">{{ $row['product'] }}</td>
                                <td data-label="Variant">{{ $row['variant'] ?: '-' }}</td>
                                <td class="text-end" data-label="Produced Qty">{{ $fmtQty($row['produced_qty']) }}</td>
                                <td class="text-end" data-label="Actual Cost/Unit">{{ $money($row['actual_cost']) }}</td>
                                <td class="text-end" data-label="Sale Price">{{ $money($row['sale_price']) }}</td>
                                <td class="text-end" data-label="Margin" style="color:{{ $row['margin'] >= 0 ? '#047857' : '#b91c1c' }}">
                                    {{ $money($row['margin']) }}
                                </td>
                                <td class="text-end" data-label="Margin %">{{ number_format($row['margin_pct'], 2) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="mi-empty">No production costing data found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mi-card mb-3">
            <div class="mi-card-header"><h3 class="mi-card-title">Department-wise Cost Summary</h3></div>
            <div class="mi-table-wrapper">
                <table class="table mi-table">
                    <thead><tr><th>Department</th><th class="text-end">Total Cost</th><th>Breakdown</th></tr></thead>
                    <tbody>
                        @forelse ($departmentCosts as $dept)
                            <tr>
                                <td data-label="Department">{{ $dept['department'] }}</td>
                                <td class="text-end" data-label="Total Cost">{{ $money($dept['total']) }}</td>
                                <td data-label="Breakdown">
                                    @foreach ($dept as $key => $value)
                                        @if (!in_array($key, ['department', 'total'], true) && (float)$value > 0)
                                            <span class="mi-badge muted me-1 mb-1">{{ ucfirst(str_replace('_', ' ', $key)) }}: {{ $money($value) }}</span>
                                        @endif
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="mi-empty">No department costs recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
