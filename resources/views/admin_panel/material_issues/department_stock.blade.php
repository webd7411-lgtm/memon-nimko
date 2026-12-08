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
@endphp

<div class="mi-page">
    <div class="container-fluid px-3 px-md-4 py-3">

        <div class="mi-hero">
            <div class="mi-hero-title">
                <div class="mi-hero-icon"><i class="bi bi-boxes"></i></div>
                <div>
                    <h2>Department Raw Material Stock</h2>
                    <span class="mi-hero-badge">Remaining material inside each department</span>
                </div>
            </div>
            <div class="mi-hero-actions d-flex gap-2">
                <a href="{{ route('material-issues.create') }}" class="mi-btn mi-btn-primary">
                    <i class="bi bi-plus-lg"></i> Issue Material
                </a>
                <a href="{{ route('material-issues.index') }}" class="mi-btn mi-btn-glass">
                    <i class="bi bi-journal-text"></i> Issue Register
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="mi-kpi-grid">
            <div class="mi-kpi-card">
                <div class="mi-kpi-info">
                    <p>Materials In Departments</p>
                    <h3>{{ number_format($stats['materials']) }}</h3>
                </div>
                <div class="mi-kpi-icon blue"><i class="bi bi-cubes"></i></div>
            </div>
            <div class="mi-kpi-card">
                <div class="mi-kpi-info">
                    <p>Departments Holding Stock</p>
                    <h3>{{ number_format($stats['departments']) }}</h3>
                </div>
                <div class="mi-kpi-icon amber"><i class="bi bi-diagram-3"></i></div>
            </div>
            <div class="mi-kpi-card">
                <div class="mi-kpi-info">
                    <p>Stock Value (Approx.)</p>
                    <h3>Rs {{ number_format($stats['value'], 2) }}</h3>
                </div>
                <div class="mi-kpi-icon green"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>

        <div class="mi-card">
            <div class="mi-card-header">
                <h3 class="mi-card-title"><i class="bi bi-list-task text-primary me-1"></i> Department Balances</h3>

                <form method="GET" action="{{ route('department-stock.index') }}" class="mi-filters">
                    <select name="department_id" class="mi-select" onchange="this.form.submit()">
                        <option value="">All Departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>

                    <input type="text" name="search" value="{{ request('search') }}" class="mi-input" placeholder="Search material...">
                    <button type="submit" class="mi-btn mi-btn-primary"><i class="bi bi-search"></i></button>
                    @if (request()->hasAny(['search', 'department_id']))
                        <a href="{{ route('department-stock.index') }}" class="mi-btn" style="background:#f1f5f9;color:#475569;">Reset</a>
                    @endif
                </form>
            </div>

            <div class="mi-table-wrapper">
                <table class="table mi-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Department</th>
                            <th>Raw Material</th>
                            <th class="text-end">Issued Qty</th>
                            <th class="text-end">Remaining Qty</th>
                            <th class="text-end">Stock Value</th>
                            <th>Last Issue</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stocks as $index => $stock)
                            <tr>
                                <td class="fw-bold" data-label="#">{{ $index + 1 }}</td>
                                <td data-label="Department">
                                    <span class="mi-badge"><i class="bi bi-diagram-3"></i> {{ $stock->department->name ?? 'Deleted' }}</span>
                                </td>
                                <td data-label="Raw Material">
                                    <span class="fw-bold text-dark">{{ $stock->rawMaterial->name ?? 'Deleted Material' }}</span>
                                    @if ($stock->factor != 1)
                                        <small class="d-block text-muted">
                                            1 {{ $stock->unit }} = {{ $fmtQty($stock->factor) }} {{ $stock->consumption_unit }}
                                        </small>
                                    @endif
                                </td>
                                <td class="text-end" data-label="Issued Qty">
                                    {{ $fmtQty($stock->issued_qty) }} {{ $stock->unit }}
                                </td>
                                <td class="text-end" data-label="Remaining Qty">
                                    <span class="fw-bold text-dark">{{ $fmtQty($stock->qty_purchase) }} {{ $stock->unit }}</span>
                                    @if ($stock->factor != 1)
                                        <small class="d-block text-muted">
                                            {{ $fmtQty($stock->qty) }} {{ $stock->consumption_unit }}
                                        </small>
                                    @endif
                                </td>
                                <td class="text-end" data-label="Stock Value">
                                    <span class="mi-money">Rs {{ number_format($stock->remaining_value, 2) }}</span>
                                    <small class="d-block text-muted">@ Rs {{ number_format($stock->current_rate, 2) }}</small>
                                </td>
                                <td data-label="Last Issue">
                                    {{ $stock->last_issue_date ? \Carbon\Carbon::parse($stock->last_issue_date)->format('d M Y') : '-' }}
                                </td>
                                <td class="text-center" data-label="Action">
                                    <a href="{{ route('material-issues.index', [
                                            'department_id' => $stock->department_id,
                                            'raw_material_id' => $stock->raw_material_id,
                                            'date_from' => '2000-01-01',
                                            'date_to' => now()->toDateString(),
                                        ]) }}"
                                       class="btn btn-sm btn-outline-primary rounded-2" title="View issue history">
                                        <i class="bi bi-clock-history"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="mi-empty">
                                        <i class="bi bi-inboxes"></i>
                                        No raw material currently held by any department.
                                        <div class="mt-2">
                                            <a href="{{ route('material-issues.create') }}" class="mi-btn mi-btn-primary">
                                                <i class="bi bi-plus-lg"></i> Issue Material To Department
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="alert alert-info border-0 rounded-3 mt-3 mb-0 small">
            <i class="bi bi-info-circle-fill me-2"></i>
            <strong>Note:</strong> Remaining qty = department me abhi mojood raw material. Jab production me material consume hoga (next step), yahi balance kam hota dikhega.
        </div>
    </div>
</div>
@endsection
