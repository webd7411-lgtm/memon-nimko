@extends('admin_panel.layout.app')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

:root {
  --br-primary: #0f766e;
  --br-primary-dark: #0d5c55;
  --br-slate: #0f172a;
  --br-muted: #64748b;
  --br-border: #e2e8f0;
  --br-bg: #f8fafc;
}

.br-wrap * {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  box-sizing: border-box;
}

.br-wrap {
  background: var(--br-bg);
  min-height: 100vh;
  padding: 1.25rem;
}

.br-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.85rem;
  background: #ffffff;
  border: 1px solid var(--br-border);
  border-radius: 12px;
  padding: 1rem 1.35rem;
  margin-bottom: 1.15rem;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.br-title-group {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.br-title-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: linear-gradient(135deg, #090d16, #0f766e);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
}

.br-title-group h2 {
  font-size: 1.3rem;
  font-weight: 800;
  color: var(--br-slate);
  margin: 0;
}

.br-subtitle {
  font-size: 0.78rem;
  color: var(--br-muted);
  margin: 0;
}

.br-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.br-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.83rem;
  font-weight: 600;
  padding: 0.5rem 0.95rem;
  border-radius: 8px;
  border: 1px solid transparent;
  cursor: pointer;
  text-decoration: none;
  transition: all 0.18s ease;
}

.br-btn-outline {
  background: #ffffff;
  border-color: #cbd5e1;
  color: #334155;
}
.br-btn-outline:hover {
  background: #f1f5f9;
  color: #0f172a;
}

.br-btn-dark {
  background: #0f172a;
  color: #ffffff !important;
}
.br-btn-dark:hover {
  background: #1e293b;
}

.br-btn-primary {
  background: var(--br-primary);
  color: #ffffff !important;
  box-shadow: 0 3px 10px rgba(15, 118, 110, 0.22);
}
.br-btn-primary:hover {
  background: var(--br-primary-dark);
}

/* KPI Grid */
.br-kpi-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 0.85rem;
  margin-bottom: 1.15rem;
}
@media (max-width: 1360px) { .br-kpi-grid { grid-template-columns: repeat(4, 1fr); } }
@media (max-width: 640px)  { .br-kpi-grid { grid-template-columns: repeat(2, 1fr); } }

.br-kpi {
  background: #ffffff;
  border: 1px solid var(--br-border);
  border-radius: 10px;
  padding: 0.9rem 1rem;
  text-decoration: none;
  transition: all 0.18s ease;
  display: block;
}
.br-kpi:hover {
  border-color: #94a3b8;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}
.br-kpi-label {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--br-muted);
  margin-bottom: 0.3rem;
}
.br-kpi-val {
  font-size: 1.55rem;
  font-weight: 800;
  color: var(--br-slate);
  line-height: 1.1;
}
.br-kpi-sub {
  font-size: 0.72rem;
  color: var(--br-muted);
  margin-top: 0.25rem;
}

/* Filter Card */
.br-card {
  background: #ffffff;
  border: 1px solid var(--br-border);
  border-radius: 12px;
  padding: 1.15rem;
  margin-bottom: 1.15rem;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
}

.br-stage-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  margin-bottom: 1rem;
  padding-bottom: 0.85rem;
  border-bottom: 1px solid #f1f5f9;
}

.br-stage-tab {
  padding: 0.42rem 0.9rem;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 600;
  color: #475569;
  background: #f1f5f9;
  text-decoration: none;
  transition: all 0.15s ease;
}
.br-stage-tab:hover {
  background: #e2e8f0;
  color: #0f172a;
}
.br-stage-tab.active {
  background: var(--br-primary);
  color: #ffffff;
}

.br-filter-label {
  font-size: 0.73rem;
  font-weight: 700;
  color: #475569;
  margin-bottom: 0.25rem;
  display: block;
}

/* Table */
.br-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.84rem;
}
.br-table thead th {
  background: #f8fafc;
  color: #334155;
  font-size: 0.73rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  padding: 0.75rem 0.8rem;
  border-bottom: 2px solid var(--br-border);
  white-space: nowrap;
}
.br-table tbody td {
  padding: 0.8rem;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
  color: #1e293b;
}
.br-table tbody tr:hover {
  background: #f8fafc;
}

/* Stage Badges */
.stage-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.28rem 0.7rem;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}
.stage-floor_hold { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.stage-finishing  { background: #e0f2fe; color: #075985; border: 1px solid #bae6fd; }
.stage-packing    { background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe; }
.stage-warehouse  { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }

.container-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
  font-size: 0.76rem;
  font-weight: 600;
  background: #f1f5f9;
  color: #0f172a;
  border: 1px solid #cbd5e1;
}

.aging-badge {
  display: inline-block;
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 6px;
}
.aging-fresh { background: #f1f5f9; color: #475569; }
.aging-warn  { background: #fef3c7; color: #b45309; }
.aging-high  { background: #fee2e2; color: #b91c1c; }

/* Timeline */
.br-timeline {
  position: relative;
  padding-left: 1.5rem;
  margin: 0.5rem 0;
}
.br-timeline::before {
  content: '';
  position: absolute;
  left: 6px;
  top: 6px;
  bottom: 6px;
  width: 2px;
  background: #cbd5e1;
}
.br-tl-item {
  position: relative;
  padding-bottom: 1rem;
}
.br-tl-item:last-child { padding-bottom: 0; }
.br-tl-dot {
  position: absolute;
  left: -1.5rem;
  top: 4px;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: #0f766e;
  border: 2px solid #ffffff;
  box-shadow: 0 0 0 2px #0f766e;
}
</style>

<div class="br-wrap">

  {{-- ══════════ HEADER ══════════ --}}
  <div class="br-header">
    <div class="br-title-group">
      <div class="br-title-icon"><i class="bi bi-diagram-3-fill"></i></div>
      <div>
        <h2>Batch Routing &amp; WIP Tracker</h2>
        <p class="br-subtitle">Track produced batches from Floor Hold (Containers) through Finishing, Packing &amp; Warehouse</p>
      </div>
    </div>

    <div class="br-actions">
      <button type="button" class="br-btn br-btn-dark" data-bs-toggle="modal" data-bs-target="#containersModal">
        <i class="bi bi-box2-fill"></i> Manage Containers
      </button>
      <a href="{{ route('production.create') }}" class="br-btn br-btn-primary">
        <i class="bi bi-plus-circle-fill"></i> New Production
      </a>
      <a href="{{ route('production.index') }}" class="br-btn br-btn-outline">
        <i class="bi bi-arrow-left"></i> Production List
      </a>
    </div>
  </div>

  {{-- ══════════ KPI SUMMARY ══════════ --}}
  <div class="br-kpi-grid">
    <a href="{{ route('production.batch-routing.index') }}" class="br-kpi">
      <div class="br-kpi-label">Active WIP Batches</div>
      <div class="br-kpi-val">{{ $kpis['total_wip'] }}</div>
      <div class="br-kpi-sub">All departments</div>
    </a>
    @foreach($departments as $department)
      <a href="{{ route('production.batch-routing.index', ['department_id' => $department->id]) }}" class="br-kpi">
        <div class="br-kpi-label">{{ $department->name }}</div>
        <div class="br-kpi-val">{{ $departmentCounts[$department->id] ?? 0 }}</div>
        <div class="br-kpi-sub">{{ $department->typeLabel() }} department</div>
      </a>
    @endforeach
    @if(($kpis['unassigned'] ?? 0) > 0)
      <a href="{{ route('production.batch-routing.index', ['department_id' => 'unassigned']) }}" class="br-kpi">
        <div class="br-kpi-label">Unassigned WIP</div>
        <div class="br-kpi-val text-warning">{{ $kpis['unassigned'] }}</div>
        <div class="br-kpi-sub">No department linked</div>
      </a>
    @endif
    <a href="{{ route('production.batch-routing.index', ['stage' => 'warehouse']) }}" class="br-kpi">
      <div class="br-kpi-label">In Warehouse</div>
      <div class="br-kpi-val text-success">{{ $kpis['warehouse'] }}</div>
      <div class="br-kpi-sub">Stocked finished goods</div>
    </a>
    <div class="br-kpi">
      <div class="br-kpi-label">Aging (2+ Days)</div>
      <div class="br-kpi-val text-danger">{{ $kpis['aging_2plus'] }}</div>
      <div class="br-kpi-sub">Pending in WIP &ge; 2d</div>
    </div>
    <div class="br-kpi">
      <div class="br-kpi-label">Routing Cost</div>
      <div class="br-kpi-val" style="font-size:1.25rem;">Rs {{ number_format($kpis['total_routing_cost'], 0) }}</div>
      <div class="br-kpi-sub">Fin: {{ number_format($kpis['finishing_cost'], 0) }} | Pack: {{ number_format($kpis['packing_cost'], 0) }}</div>
    </div>
  </div>

  {{-- ══════════ FILTERS & TABULAR DATA ══════════ --}}
  <div class="br-card">
    @php
      $activeStage = request('stage');
      $activeDepartment = request('department_id');
    @endphp
    @if($departments->isEmpty())
      <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-info-circle-fill"></i>
        <div>
          Abhi koi department create nahi hua. Batch routing tabs departments create karne ke baad show honge.
          <a href="{{ route('departments.index') }}" class="fw-bold text-decoration-underline">Department create karein</a>.
        </div>
      </div>
    @endif
    <div class="br-stage-tabs">
      <a href="{{ route('production.batch-routing.index', array_merge(request()->except(['stage', 'department_id']))) }}"
         class="br-stage-tab {{ !$activeStage && !$activeDepartment ? 'active' : '' }}">All Batches</a>
      @foreach($departments as $department)
        <a href="{{ route('production.batch-routing.index', array_merge(request()->except(['stage', 'department_id']), ['department_id' => $department->id])) }}"
           class="br-stage-tab {{ (string) $activeDepartment === (string) $department->id ? 'active' : '' }}">
          {{ $department->name }} ({{ $departmentCounts[$department->id] ?? 0 }})
        </a>
      @endforeach
      @if(($kpis['unassigned'] ?? 0) > 0)
        <a href="{{ route('production.batch-routing.index', array_merge(request()->except(['stage', 'department_id']), ['department_id' => 'unassigned'])) }}"
           class="br-stage-tab {{ $activeDepartment === 'unassigned' ? 'active' : '' }}">Unassigned ({{ $kpis['unassigned'] }})</a>
      @endif
      <a href="{{ route('production.batch-routing.index', array_merge(request()->except(['stage', 'department_id']), ['stage' => 'warehouse'])) }}"
         class="br-stage-tab {{ $activeStage === 'warehouse' ? 'active' : '' }}">Warehouse ({{ $kpis['warehouse'] }})</a>
    </div>

    <form method="GET" action="{{ route('production.batch-routing.index') }}" class="row g-2 align-items-end mb-3">
      @if($activeStage)
        <input type="hidden" name="stage" value="{{ $activeStage }}">
      @endif
      @if($activeDepartment)
        <input type="hidden" name="department_id" value="{{ $activeDepartment }}">
      @endif
      <div class="col-md-3">
        <label class="br-filter-label">Search Batch / Product / Container</label>
        <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="BATCH-2026... or product">
      </div>
      <div class="col-md-2">
        <label class="br-filter-label">Container</label>
        <select name="container_id" class="form-select form-select-sm">
          <option value="">All Containers</option>
          @foreach($containers as $c)
            <option value="{{ $c->id }}" {{ request('container_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="br-filter-label">Product</label>
        <select name="product_id" class="form-select form-select-sm">
          <option value="">All Products</option>
          @foreach($products as $p)
            <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected' : '' }}>{{ $p->item_name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="br-filter-label">From Date</label>
        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
      </div>
      <div class="col-md-2">
        <label class="br-filter-label">To Date</label>
        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
      </div>
      <div class="col-md-1 d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">Filter</button>
        <a href="{{ route('production.batch-routing.index') }}" class="btn btn-sm btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>

    <div class="table-responsive">
      <table id="batchRoutingTable" class="br-table">
        <thead>
          <tr>
            <th>Batch #</th>
            <th>Produced Date &amp; Aging</th>
            <th>Product</th>
            <th>Produced Qty</th>
            <th>WIP Remaining</th>
            <th>Warehouse Qty</th>
            <th>Current Stage</th>
            <th>Container</th>
            <th>Routing Cost</th>
            <th>Target Warehouse</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($batches as $b)
            @php
              $daysOld = $b->produced_date ? (int) $b->produced_date->diffInDays(now()->startOfDay()) : 0;
              $agingClass = $b->status === 'completed' ? 'aging-fresh' : ($daysOld >= 3 ? 'aging-high' : ($daysOld >= 1 ? 'aging-warn' : 'aging-fresh'));
              $agingText = $b->status === 'completed' ? 'Completed' : ($daysOld === 0 ? 'Today' : $daysOld . 'd in WIP');
              $productTitle = ($b->product->item_name ?? 'Unknown') . ($b->variant ? ' (' . ($b->variant->size_label ?: $b->variant->variant_name) . ')' : '');
            @endphp
            <tr>
              <td>
                <div class="fw-bold text-dark">{{ $b->batch_no }}</div>
                @if($b->productionEntry)
                  <small class="text-muted">{{ $b->productionEntry->entry_no }}</small>
                @endif
              </td>
              <td>
                <div class="fw-semibold">{{ $b->produced_date ? $b->produced_date->format('D, d M Y') : '—' }}</div>
                <span class="aging-badge {{ $agingClass }}">{{ $agingText }}</span>
              </td>
              <td>
                <div class="fw-semibold">{{ $productTitle }}</div>
                @if($b->notes)
                  <small class="text-muted">{{ Str::limit($b->notes, 40) }}</small>
                @endif
              </td>
              <td class="fw-semibold">{{ rtrim(rtrim(number_format($b->qty_total, 3), '0'), '.') }} {{ $b->unit }}</td>
              <td>
                @if($b->qty_wip > 0)
                  <span class="fw-bold text-danger">{{ rtrim(rtrim(number_format($b->qty_wip, 3), '0'), '.') }} {{ $b->unit }}</span>
                @else
                  <span class="text-muted">0</span>
                @endif
              </td>
              <td>
                @if($b->qty_warehouse > 0)
                  <span class="fw-bold text-success">{{ rtrim(rtrim(number_format($b->qty_warehouse, 3), '0'), '.') }} {{ $b->unit }}</span>
                @else
                  <span class="text-muted">0</span>
                @endif
              </td>
              <td>
                <span class="stage-pill stage-{{ $b->current_stage }}">
                  <i class="bi bi-circle-fill" style="font-size:0.45rem;"></i>
                  {{ $b->currentDepartment->name ?? $b->stageLabel() }}
                </span>
                @if($b->currentDepartment)
                  <small class="d-block text-muted mt-1">{{ $b->currentDepartment->typeLabel() }}</small>
                @endif
              </td>
              <td>
                @if($b->container)
                  <span class="container-pill">
                    <i class="bi bi-box2"></i>
                    {{ $b->container->name }}
                    @if($b->container_qty)
                      <span class="badge bg-dark ms-1">{{ $b->container_qty }}</span>
                    @endif
                  </span>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                <div class="fw-bold text-dark">Rs {{ number_format((float)$b->total_cost, 2) }}</div>
                <small class="text-muted d-block">
                  Cost/Unit: Rs {{ number_format((float)$b->cost_per_unit, 2) }}
                </small>
                <small class="text-muted">
                  Mat: {{ number_format($b->material_cost, 0) }}
                  &middot; Lab: {{ number_format($b->labour_cost, 0) }}
                  &middot; Dept: {{ number_format($b->department_costs, 0) }}
                  @if($b->extra_cost > 0) &middot; Extra: {{ number_format($b->extra_cost, 0) }} @endif
                </small>
              </td>
              <td>{{ $b->warehouse ? $b->warehouse->warehouse_name : 'Branch / Default' }}</td>
              <td class="text-end text-nowrap">
                @if($b->status !== 'completed' && $b->qty_wip > 0)
                  <button type="button"
                          class="btn btn-sm btn-success fw-semibold btn-move-stage"
                          data-id="{{ $b->id }}"
                          data-batch="{{ $b->batch_no }}"
                          data-product="{{ $productTitle }}"
                          data-stage="{{ $b->current_stage }}"
                          data-next-stage="{{ $b->nextStage() ?? 'warehouse' }}"
                          data-wip="{{ $b->qty_wip }}"
                          data-unit="{{ $b->unit }}"
                          data-container-id="{{ $b->container_id }}"
                          data-container-qty="{{ $b->container_qty }}"
                          data-warehouse-id="{{ $b->warehouse_id }}">
                    <i class="bi bi-arrow-left-right me-1"></i> Transfer Stock
                  </button>
                  <button type="button"
                          class="btn btn-sm btn-primary fw-semibold btn-self-packing"
                          data-id="{{ $b->id }}"
                          data-batch="{{ $b->batch_no }}"
                          data-product="{{ $productTitle }}"
                          data-wip="{{ $b->qty_wip }}"
                          data-unit="{{ $b->unit }}"
                          title="Self Packing — Brand, Bag KG, Bags Ready, Damage & Leftover">
                    <i class="bi bi-box-seam-fill me-1"></i> Self Packing
                  </button>
                @endif
                <button type="button"
                        class="btn btn-sm btn-outline-dark btn-consume-material"
                        data-id="{{ $b->id }}"
                        data-batch="{{ $b->batch_no }}"
                        data-department-id="{{ $b->current_department_id }}"
                        title="Consume raw materials inside this department">
                  <i class="bi bi-box-seam"></i> RM
                </button>
                @if($b->status !== 'completed' && $b->qty_wip > 0)
                  <button type="button"
                          class="btn btn-sm btn-outline-warning btn-consume-packing"
                          data-id="{{ $b->id }}"
                          data-batch="{{ $b->batch_no }}"
                          data-department-id="{{ $b->current_department_id }}"
                          title="Packing material consume karein (separate packing stock)">
                    <i class="bi bi-boxes"></i> Packing
                  </button>
                  <button type="button"
                          class="btn btn-sm btn-outline-danger btn-move-leftover"
                          data-id="{{ $b->id }}"
                          data-batch="{{ $b->batch_no }}"
                          data-product="{{ $productTitle }}"
                          data-wip="{{ $b->qty_wip }}"
                          data-unit="{{ $b->unit }}"
                          data-department-id="{{ $b->current_department_id }}"
                          title="Remaining qty ko Leftover Ledger me move karein">
                    <i class="bi bi-archive"></i> Leftover
                  </button>
                @endif
                <button type="button"
                        class="btn btn-sm btn-outline-primary btn-add-cost"
                        data-id="{{ $b->id }}"
                        data-batch="{{ $b->batch_no }}"
                        data-product="{{ $productTitle }}"
                        data-stage="{{ $b->current_stage }}"
                        title="Add Finishing / Packing Cost">
                  <i class="bi bi-cash-coin"></i> Cost
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-secondary btn-view-history"
                        data-id="{{ $b->id }}"
                        title="View Batch Timeline">
                  <i class="bi bi-clock-history"></i>
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="11" class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                No batches found matching the current filters.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- ══════════ MODAL 1: MOVE / TRANSITION STAGE ══════════ --}}
<div class="modal fade" id="transitionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-arrow-left-right me-2"></i>Move Batch Stage</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="transitionForm">
        @csrf
        <input type="hidden" id="trBatchId">
        <div class="modal-body p-4">
          <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
            <div>
              <div class="fw-bold text-dark" id="trBatchTitle">—</div>
              <small class="text-muted" id="trProductTitle">—</small>
            </div>
            <div class="text-end">
              <div class="small text-muted">Remaining WIP</div>
              <div class="fw-bold text-danger fs-6" id="trWipLabel">—</div>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="br-filter-label">Target Department / Output <span class="text-danger">*</span></label>
              <select name="destination" id="trToStage" class="form-select" required>
                <option value="department">Transfer to Department</option>
                <option value="warehouse">Send to Warehouse (Finished Goods)</option>
                <option value="shop">Send to Shop / Branch</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="br-filter-label">Quantity to Move (<span id="trUnitLabel">Unit</span>) <span class="text-danger">*</span></label>
              <input type="number" step="0.001" min="0.001" name="qty_moved" id="trQtyMoved" class="form-control" required>
              <small class="text-muted" id="trSplitHint">Enter less than remaining WIP to split a partial batch.</small>
            </div>

            <div class="col-12" id="trDepartmentWrap">
              <label class="br-filter-label">Target Department <span class="text-danger">*</span></label>
              <select name="to_department_id" id="trToDepartmentId" class="form-select">
                <option value="">Select next department...</option>
                @foreach($departments as $department)
                  <option value="{{ $department->id }}">
                    {{ $department->name }} ({{ $department->typeLabel() }})
                  </option>
                @endforeach
              </select>
              <small class="text-muted">Raw material + accumulated cost + quantity transfer hoga. Har department ki cost optional hai.</small>
            </div>

            <div class="col-md-5">
              <label class="br-filter-label d-flex justify-content-between align-items-center">
                <span>Container</span>
                <a href="javascript:void(0)" class="text-success fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#containersModal">+ Manage</a>
              </label>
              <select name="container_id" id="trContainerId" class="form-select container-dropdown">
                <option value="">-- None / Unchanged --</option>
                @foreach($activeContainers as $c)
                  <option value="{{ $c->id }}">{{ $c->name }}{{ $c->capacity_note ? ' (' . $c->capacity_note . ')' : '' }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-3">
              <label class="br-filter-label">Container Count</label>
              <input type="number" min="1" name="container_qty" id="trContainerQty" class="form-control" placeholder="e.g. 2">
            </div>

            <div class="col-md-4">
              <label class="br-filter-label">Target Warehouse</label>
              <select name="warehouse_id" id="trWarehouseId" class="form-select">
                <option value="">Branch / Default</option>
                @foreach($warehouses as $w)
                  <option value="{{ $w->id }}">{{ $w->warehouse_name }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12">
              <label class="br-filter-label">Remarks / Operator Notes</label>
              <input type="text" name="remarks" id="trRemarks" class="form-control" placeholder="e.g. Shifted from Drum to Finishing line 2">
            </div>

            <div class="col-12">
              <div class="p-3 rounded border" style="background:#f8fafc;">
                <div class="fw-bold small text-dark mb-2"><i class="bi bi-cash-coin me-1 text-success"></i> Stage Costing (Optional — Finishing / Packing Charges)</div>
                <div class="row g-2">
                  <div class="col-md-3">
                    <label class="br-filter-label">Cost Type</label>
                    <select name="cost_type" id="trCostType" class="form-select form-select-sm">
                      <option value="labour">Department Labour</option>
                      <option value="material">Department Material</option>
                      <option value="packing">Packing</option>
                      <option value="finishing">Finishing</option>
                      <option value="utility">Utility / Power</option>
                      <option value="processing">Processing</option>
                      <option value="extra">Extra</option>
                      <option value="other">Other</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="br-filter-label">Cost Department</label>
                    <select name="department_id" id="trCostDepartmentId" class="form-select form-select-sm">
                      <option value="">Current / Infer</option>
                      @foreach($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="br-filter-label">Amount (Rs)</label>
                    <input type="number" step="0.01" min="0" name="stage_cost" id="trStageCost" class="form-control form-control-sm" placeholder="0.00">
                  </div>
                  <div class="col-md-3">
                    <label class="br-filter-label">Cost Note</label>
                    <input type="text" name="cost_notes" id="trCostNotes" class="form-control form-control-sm" placeholder="e.g. Packing labour / wrappers">
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div id="trWarehouseNotice" class="alert alert-success mt-3 mb-0 py-2 small d-none">
            <i class="bi bi-info-circle-fill me-1"></i>
            <strong id="trOutputNoticeTitle">Output</strong> will automatically add this quantity to Finished Goods Stock with accumulated per-unit cost.
          </div>
        </div>
        <div class="modal-footer bg-light" style="border-radius:0 0 12px 12px;">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success fw-bold px-4" id="trSubmitBtn">
            <i class="bi bi-check2-circle me-1"></i> Confirm Move
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- ══════════ MODAL 2: ADD STAGE COST ══════════ --}}
@include('admin_panel.production.partials.consume_materials_modal')
@include('admin_panel.production.partials.packing_materials_modal')

{{-- ══════════ MODAL: MOVE TO LEFTOVER ══════════ --}}
<div class="modal fade" id="moveLeftoverModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:#7f1d1d;color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-archive me-2"></i>Move to Leftover Ledger</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="moveLeftoverForm">
        @csrf
        <input type="hidden" id="loBatchId">
        <div class="modal-body p-4">
          <div class="alert alert-light border mb-3 py-2">
            <div class="fw-bold text-dark" id="loBatchTitle">—</div>
            <small class="text-muted" id="loProductTitle">—</small>
            <div class="mt-1 small">Remaining WIP: <span class="fw-bold text-danger" id="loWipLabel">—</span></div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="br-filter-label">Qty to Move <span class="text-danger">*</span></label>
              <input type="number" step="0.001" min="0.001" name="qty" id="loQty" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="br-filter-label">Department</label>
              <select name="department_id" id="loDepartmentId" class="form-select">
                <option value="">Current department</option>
                @foreach($departments as $department)
                  <option value="{{ $department->id }}">{{ $department->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="br-filter-label">Reason</label>
              <select name="reason" id="loReason" class="form-select">
                <option value="packing_remaining">Packing Remaining</option>
                <option value="production_remaining">Production Remaining</option>
                <option value="rejected">Rejected / QC</option>
                <option value="wastage">Wastage</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="col-12">
              <label class="br-filter-label">Notes</label>
              <input type="text" name="notes" id="loNotes" class="form-control" placeholder="e.g. 30 pcs packing se bachi hui qty">
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger fw-bold px-4" id="loSubmitBtn">
            <i class="bi bi-archive me-1"></i>Move to Leftover
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="addCostModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-cash-coin me-2"></i>Add Finishing / Packing Cost</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="addCostForm">
        @csrf
        <input type="hidden" id="acBatchId">
        <div class="modal-body p-4">
          <div class="alert alert-light border mb-3 py-2">
            <div class="fw-bold text-dark" id="acBatchTitle">—</div>
            <small class="text-muted" id="acProductTitle">—</small>
          </div>
          <div class="mb-3">
            <label class="br-filter-label">Cost Category <span class="text-danger">*</span></label>
            <select name="cost_type" id="acCostType" class="form-select" required>
              <option value="labour">Department Labour</option>
              <option value="material">Department Material</option>
              <option value="finishing">Finishing Cost</option>
              <option value="packing">Packing Cost</option>
              <option value="utility">Utility / Power</option>
              <option value="processing">Processing Cost</option>
              <option value="extra">Extra Cost</option>
              <option value="other">Other Department Cost</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="br-filter-label">Cost Department</label>
            <select name="department_id" id="acDepartmentId" class="form-select">
              <option value="">Current Department / Infer</option>
              @foreach($departments as $department)
                <option value="{{ $department->id }}">{{ $department->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="br-filter-label">Amount (Rs) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0.01" name="stage_cost" id="acAmount" class="form-control" placeholder="e.g. 1500" required>
          </div>
          <div>
            <label class="br-filter-label">Cost Description / Note</label>
            <input type="text" name="cost_notes" id="acNotes" class="form-control" placeholder="e.g. 2 packing helpers + polythene bags">
          </div>
        </div>
        <div class="modal-footer bg-light" style="border-radius:0 0 12px 12px;">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-bold px-4" id="acSubmitBtn"><i class="bi bi-check2-circle me-1"></i> Save Cost</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- ══════════ MODAL 3: BATCH TIMELINE HISTORY ══════════ --}}
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:#0f172a;color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-clock-history me-2"></i>Batch Routing Timeline</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div id="histHeader" class="p-3 bg-light border rounded mb-3"></div>
        <div id="histTimeline" class="br-timeline"></div>
      </div>
    </div>
  </div>
</div>

{{-- ══════════ MODAL 3: CUSTOM CONTAINERS MANAGER ══════════ --}}
<div class="modal fade" id="containersModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-box2-fill me-2"></i>Manage Custom Containers</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <form id="containerCrudForm" class="row g-2 align-items-end p-3 bg-light border rounded mb-3">
          @csrf
          <input type="hidden" id="cEditId" value="">
          <div class="col-md-4">
            <label class="br-filter-label">Container Name <span class="text-danger">*</span></label>
            <input type="text" id="cName" name="name" class="form-control form-control-sm" placeholder="e.g. Drum, Tora, Steel Bin" required>
          </div>
          <div class="col-md-3">
            <label class="br-filter-label">Short Code</label>
            <input type="text" id="cCode" name="code" class="form-control form-control-sm" placeholder="e.g. DRM">
          </div>
          <div class="col-md-3">
            <label class="br-filter-label">Capacity / Size</label>
            <input type="text" id="cCapacity" name="capacity_note" class="form-control form-control-sm" placeholder="e.g. 50 KG">
          </div>
          <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-success fw-bold w-100" id="cSaveBtn">Add</button>
            <button type="button" class="btn btn-sm btn-light border d-none" id="cCancelEditBtn">Reset</button>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Capacity</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="containersTableBody">
              @foreach($containers as $c)
                <tr data-id="{{ $c->id }}">
                  <td class="fw-semibold">{{ $c->name }}</td>
                  <td>{{ $c->code ?: '—' }}</td>
                  <td>{{ $c->capacity_note ?: '—' }}</td>
                  <td>
                    <span class="badge {{ $c->is_active ? 'bg-success' : 'bg-secondary' }}">
                      {{ $c->is_active ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td class="text-end">
                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-edit-container"
                            data-id="{{ $c->id }}"
                            data-name="{{ $c->name }}"
                            data-code="{{ $c->code }}"
                            data-capacity="{{ $c->capacity_note }}"
                            data-active="{{ $c->is_active ? 1 : 0 }}">Edit</button>
                    <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-del-container"
                            data-id="{{ $c->id }}">Delete</button>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
$(document).ready(function() {
  function recalcSelfPacking() {
    const avail = parseFloat($('#spAvailableStock').val()) || 0;
    const bagWt = parseFloat($('#spBagWeight').val()) || 0;
    const bags = parseInt($('#spBagsCount').val(), 10) || 0;
    const dmg = parseFloat($('#spDamageQty').val()) || 0;
    const unit = $('#spUnitLabel').text() || 'KG';

    const packed = bagWt * bags;
    const rem = avail - packed - dmg;

    $('#spPackedPreview').text(Number(packed.toFixed(3)) + ' ' + unit);
    $('#spDamagePreview').text(Number(dmg.toFixed(3)) + ' ' + unit);
    $('#spRemainingPreview')
      .text(Number(rem.toFixed(3)) + ' ' + unit)
      .toggleClass('text-danger', rem < 0)
      .toggleClass('text-primary', rem >= 0);

    $('#spSubmitBtn').prop('disabled', rem < -0.0001);
  }

  $(document).on('click', '.btn-self-packing', function() {
    const $btn = $(this);
    const id = $btn.data('id');
    const batch = $btn.data('batch');
    const prod = $btn.data('product');
    const wip = parseFloat($btn.data('wip')) || 0;
    const unit = $btn.data('unit') || 'KG';

    $('#spBatchId').val(id);
    $('#spAvailableStock').val(wip);
    $('#spAvailableLabel').text(Number(wip.toFixed(3)));
    $('#spUnitLabel').text(unit);
    $('#spBatchMeta').text('Batch #' + batch + ' • ' + prod);
    $('#spBrandSelect').val('');
    $('#spBagWeight').val('');
    $('#spBagsCount').val('');
    $('#spDamageQty').val('0');
    $('#spRemainingAction').val('leftover');
    $('#spNotes').val('');

    recalcSelfPacking();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('selfPackingModal')).show();
  });

  $('#spBagWeight, #spBagsCount, #spDamageQty').on('input change', recalcSelfPacking);

  $('#selfPackingForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#spBatchId').val();
    const $btn = $('#spSubmitBtn');
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/self-packing",
      type: 'POST',
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('selfPackingModal')).hide();
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'success', title: 'Self Packing Saved', text: res.message }).then(() => location.reload());
          } else {
            alert(res.message);
            location.reload();
          }
        } else {
          if (typeof Swal !== 'undefined') Swal.fire('Error', res.message || 'Error saving.', 'error');
          else alert(res.message || 'Error saving.');
        }
      },
      error: function(xhr) {
        const msg = xhr.responseJSON?.message || 'Error saving self packing.';
        if (typeof Swal !== 'undefined') Swal.fire('Error', msg, 'error');
        else alert(msg);
      },
      complete: function() {
        $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Save Self Packing');
      }
    });
  });
});
</script>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
  if ($.fn.DataTable && $('#batchRoutingTable tbody tr').length > 0 && !$('#batchRoutingTable tbody td[colspan]').length) {
    $('#batchRoutingTable').DataTable({
      pageLength: 25,
      order: [],
      language: { search: "_INPUT_", searchPlaceholder: "Quick search table..." }
    });
  }

  // Open Move Stage Modal
  $(document).on('click', '.btn-move-stage', function() {
    const btn = $(this);
    $('#trBatchId').val(btn.data('id'));
    $('#trBatchTitle').text(btn.data('batch'));
    $('#trProductTitle').text(btn.data('product'));
    $('#trWipLabel').text(btn.data('wip') + ' ' + btn.data('unit'));
    $('#trUnitLabel').text(btn.data('unit'));
    $('#trQtyMoved').val(btn.data('wip')).attr('max', btn.data('wip'));

    let nextStage = btn.data('next-stage') || 'department';
    if (nextStage === 'warehouse') {
      $('#trToStage').val('warehouse');
    } else {
      $('#trToStage').val('department');
    }
    $('#trToStage').trigger('change');
    $('#trToDepartmentId').val('');
    $('#trContainerId').val(btn.data('container-id') || '');
    $('#trContainerQty').val(btn.data('container-qty') || '');
    $('#trWarehouseId').val(btn.data('warehouse-id') || '');
    $('#trRemarks').val('');
    $('#trStageCost').val('');
    $('#trCostNotes').val('');
    new bootstrap.Modal(document.getElementById('transitionModal')).show();
  });

  $('#trToStage').on('change', function() {
    const val = $(this).val();

    if (val === 'department') {
      $('#trDepartmentWrap').removeClass('d-none');
      $('#trWarehouseNotice').addClass('d-none');
    } else {
      $('#trDepartmentWrap').addClass('d-none');
      $('#trWarehouseNotice').removeClass('d-none');
      $('#trOutputNoticeTitle').text(val === 'shop' ? 'Shop / Branch' : 'Warehouse');
      if (val === 'shop') $('#trWarehouseId').val('');
      if (val === 'packing') $('#trCostType').val('packing');
      if (val === 'finishing') $('#trCostType').val('finishing');
      if (val === 'warehouse' || val === 'shop') $('#trCostType').val('packing');
    }
  });

  // Open Add Cost Modal
  $(document).on('click', '.btn-consume-material', function() {    const btn = $(this);
    $('#cmBatchId').val(btn.data('id'));
    $('#cmBatchTitle').text(btn.data('batch'));
    $('#cmDepartmentId').val(btn.data('department-id') || '');
    $('#cmRawMaterialId').val('');
    $('#cmQty').val('');
    $('#cmNotes').val('');
    new bootstrap.Modal(document.getElementById('consumeMaterialsModal')).show();
  });

  $('#consumeMaterialsForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#cmBatchId').val();
    const btn = $('#cmSubmitBtn');
    btn.prop('disabled', true);

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/consume-materials",
      type: "POST",
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Materials Consumed', text: res.message, timer: 1600, showConfirmButton: false })
            .then(() => location.reload());
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        let msg = xhr.responseJSON?.message || 'Failed to consume materials.';
        if (xhr.responseJSON?.errors) {
          msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
        }
        Swal.fire('Error', msg, 'error');
      },
      complete: function() { btn.prop('disabled', false); }
    });
  });

  // ── Packing material consume ──────────────────────────────────────────
  function pcmAddRow(items) {
    const opts = (items || []).map(it =>
      `<option value="${it.id}" data-unit="${it.unit}" data-qty="${it.qty}" data-rate="${it.rate}">${it.name} (${it.unit})</option>`
    ).join('');

    const row = $(`
      <tr>
        <td>
          <select name="packing_material_id[]" class="form-select form-select-sm pcm-material" required>
            <option value="">Select packing material...</option>
            ${opts}
          </select>
        </td>
        <td><input type="number" name="qty[]" class="form-control form-control-sm pcm-qty" step="0.0001" min="0.0001" required></td>
        <td><span class="badge bg-light text-dark pcm-stock">-</span></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger pcm-remove"><i class="bi bi-x-lg"></i></button></td>
      </tr>
    `);

    $('#pcmRows').append(row);
    return row;
  }

  $(document).on('click', '.btn-consume-packing', function() {
    const btn = $(this);
    const id = btn.data('id');
    $('#pcmBatchId').val(id);
    $('#pcmDepartmentId').val(btn.data('department-id') || '');
    $('#pcmBatchTitle').text(btn.data('batch'));
    $('#pcmRows').empty();
    $('#pcmNotes').val('');
    $('#pcmEmptyNotice').addClass('d-none');

    $.get("{{ url('/production/batch-routing') }}/" + id + "/packing-materials", function(res) {
      if (res.message && !res.items.length) {
        $('#pcmEmptyNotice').removeClass('d-none').html('<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + res.message);
      } else if (!res.items.length) {
        $('#pcmEmptyNotice').removeClass('d-none');
      } else {
        pcmAddRow(res.items);
      }
      new bootstrap.Modal(document.getElementById('consumePackingModal')).show();
    });
  });

  $('#pcmAddRow').on('click', function() {
    const firstSelect = $('#pcmRows .pcm-material').first();
    if (firstSelect.length) {
      const options = firstSelect.find('option').clone();
      if (options.length <= 1) {
        Swal.fire('Info', 'Koi packing material available nahi hai.', 'info');
        return;
      }
      const row = pcmAddRow([]);
      row.find('.pcm-material').html(options);
    } else {
      $('#pcmEmptyNotice').removeClass('d-none');
    }
  });

  $(document).on('change', '.pcm-material', function() {
    const opt = $(this).find('option:selected');
    const stock = opt.data('qty');
    const unit = opt.data('unit') || '';
    $(this).closest('tr').find('.pcm-stock').text(stock !== undefined ? (stock + ' ' + unit) : '-');
  });

  $(document).on('click', '.pcm-remove', function() {
    $(this).closest('tr').remove();
  });

  $('#consumePackingForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#pcmBatchId').val();
    const btn = $('#pcmSubmitBtn');
    if ($('#pcmRows .pcm-material').filter(function(){ return !$(this).val(); }).length) {
      Swal.fire('Warning', 'Har row me packing material select karein.', 'warning');
      return;
    }
    btn.prop('disabled', true);

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/consume-packing",
      type: "POST",
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Packing Material Consumed', text: res.message, timer: 1600, showConfirmButton: false })
            .then(() => location.reload());
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        let msg = xhr.responseJSON?.message || 'Failed to consume packing material.';
        if (xhr.responseJSON?.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
        Swal.fire('Error', msg, 'error');
      },
      complete: function() { btn.prop('disabled', false); }
    });
  });

  // ── Move remaining qty to Leftover Ledger ─────────────────────────────
  $(document).on('click', '.btn-move-leftover', function() {
    const btn = $(this);
    $('#loBatchId').val(btn.data('id'));
    $('#loBatchTitle').text(btn.data('batch'));
    $('#loProductTitle').text(btn.data('product'));
    $('#loWipLabel').text(btn.data('wip') + ' ' + btn.data('unit'));
    $('#loQty').val(btn.data('wip')).attr('max', btn.data('wip'));
    $('#loDepartmentId').val(btn.data('department-id') || '');
    $('#loReason').val('packing_remaining');
    $('#loNotes').val('');
    new bootstrap.Modal(document.getElementById('moveLeftoverModal')).show();
  });

  $('#moveLeftoverForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#loBatchId').val();
    const btn = $('#loSubmitBtn');
    btn.prop('disabled', true);

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/leftover",
      type: "POST",
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Moved to Leftover', text: res.message, timer: 1800, showConfirmButton: false })
            .then(() => window.location.href = "{{ route('leftovers.index') }}");
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        let msg = xhr.responseJSON?.message || 'Failed to move leftover.';
        if (xhr.responseJSON?.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
        Swal.fire('Error', msg, 'error');
      },
      complete: function() { btn.prop('disabled', false); }
    });
  });

  // Open Add Cost Modal
  $(document).on('click', '.btn-add-cost', function() {
    const btn = $(this);
    $('#acBatchId').val(btn.data('id'));
    $('#acBatchTitle').text(btn.data('batch'));
    $('#acProductTitle').text(btn.data('product'));
    const st = btn.data('stage');
    $('#acCostType').val(st === 'packing' || st === 'warehouse' ? 'packing' : (st === 'finishing' ? 'finishing' : 'other'));
    $('#acAmount').val('');
    $('#acNotes').val('');
    new bootstrap.Modal(document.getElementById('addCostModal')).show();
  });

  $('#addCostForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#acBatchId').val();
    const btn = $('#acSubmitBtn');
    btn.prop('disabled', true);

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/add-cost",
      type: "POST",
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Cost Added', text: res.message, timer: 1600, showConfirmButton: false })
            .then(() => location.reload());
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to add cost.', 'error');
      },
      complete: function() { btn.prop('disabled', false); }
    });
  });

  // Submit Transition
  $('#transitionForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#trBatchId').val();

    if ($('#trToStage').val() === 'department' && !$('#trToDepartmentId').val()) {
      Swal.fire('Warning', 'Please select target department.', 'warning');
      return;
    }

    const btn = $('#trSubmitBtn');
    btn.prop('disabled', true);

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/transition",
      type: "POST",
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Updated', text: res.message, timer: 1600, showConfirmButton: false })
            .then(() => location.reload());
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to update batch stage.', 'error');
      },
      complete: function() { btn.prop('disabled', false); }
    });
  });

  // View Batch Timeline
  $(document).on('click', '.btn-view-history', function() {
    const id = $(this).data('id');
    $('#histHeader').html('<div class="text-muted">Loading...</div>');
    $('#histTimeline').html('');
    new bootstrap.Modal(document.getElementById('historyModal')).show();

    $.get("{{ url('/production/batch-routing') }}/" + id + "/history", function(res) {
      if (!res.success) return;
      const b = res.batch;
      $('#histHeader').html(`
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <div>
            <div class="fw-bold fs-6">${b.batch_no} — ${b.product}</div>
            <div class="small text-muted">Produced: ${b.produced_date} | Current Stage: <strong>${b.current_stage}</strong></div>
          </div>
          <div class="text-end small">
            <div>Total: <strong>${b.qty_total} ${b.unit}</strong></div>
            <div>WIP: <strong class="text-danger">${b.qty_wip}</strong> | Warehouse: <strong class="text-success">${b.qty_warehouse}</strong></div>
            <div class="mt-1">Total Cost: <strong class="text-primary">Rs ${Number(b.total_cost || 0).toLocaleString()}</strong> <span class="text-muted">(Unit: Rs ${Number(b.cost_per_unit || 0).toLocaleString()})</span></div>
            <div class="small mt-1 text-muted">Material: ${Number(b.material_cost || 0).toLocaleString()} &middot; Labour: ${Number(b.labour_cost || 0).toLocaleString()} &middot; Dept Costs: ${Number(b.department_costs || 0).toLocaleString()}</div>
          </div>
        </div>
      `);

      let html = '';
      if (res.logs.length === 0) {
        html = '<div class="text-muted small">No routing logs recorded yet.</div>';
      } else {
        res.logs.forEach(l => {
          const costBadge = l.stage_cost > 0
            ? `<span class="badge bg-info text-dark ms-1">${(l.cost_type || 'stage').toUpperCase()} COST: Rs ${Number(l.stage_cost).toLocaleString()}</span>`
            : '';
          html += `
            <div class="br-tl-item">
              <div class="br-tl-dot"></div>
              <div class="d-flex justify-content-between flex-wrap">
                <div class="fw-bold text-dark">${l.from_stage} &rarr; ${l.to_stage} ${costBadge}</div>
                ${(l.from_department || l.to_department) ? `<div class="small text-primary">${l.from_department || ''} &rarr; ${l.to_department || l.to_stage}</div>` : ''}
                <small class="text-muted">${l.moved_at}</small>
              </div>
              <div class="small text-secondary mt-1">
                Qty: <strong>${l.qty_moved} ${l.unit}</strong>
                &bull; Container: <strong>${l.container}${l.container_qty ? ' (' + l.container_qty + ')' : ''}</strong>
                &bull; By: ${l.moved_by}
              </div>
              ${l.cost_notes ? `<div class="small text-primary mt-1">Cost Note: ${l.cost_notes}</div>` : ''}
              ${l.department ? `<div class="small text-muted mt-1">Cost Department: <strong>${l.department}</strong></div>` : ''}
              ${l.remarks ? `<div class="small text-muted fst-italic mt-1">"${l.remarks}"</div>` : ''}
            </div>
          `;
        });
      }
      $('#histTimeline').html(html);
    });
  });

  // ══════════ CUSTOM CONTAINERS MODAL CRUD ══════════
  function refreshContainersUI() {
    $.get("{{ route('production.containers.list') }}", function(res) {
      if (!res.success) return;
      let tbody = '';
      let options = '<option value="">-- None / Unchanged --</option>';
      res.containers.forEach(c => {
        if (c.is_active) {
          options += `<option value="${c.id}">${c.name}${c.capacity_note ? ' (' + c.capacity_note + ')' : ''}</option>`;
        }
        tbody += `
          <tr data-id="${c.id}">
            <td class="fw-semibold">${c.name}</td>
            <td>${c.code || '—'}</td>
            <td>${c.capacity_note || '—'}</td>
            <td><span class="badge ${c.is_active ? 'bg-success' : 'bg-secondary'}">${c.is_active ? 'Active' : 'Inactive'}</span></td>
            <td class="text-end">
              <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-edit-container"
                data-id="${c.id}" data-name="${c.name}" data-code="${c.code || ''}"
                data-capacity="${c.capacity_note || ''}" data-active="${c.is_active ? 1 : 0}">Edit</button>
              <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-del-container" data-id="${c.id}">Delete</button>
            </td>
          </tr>
        `;
      });
      $('#containersTableBody').html(tbody);
      $('.container-dropdown').html(options);
    });
  }

  $('#containerCrudForm').on('submit', function(e) {
    e.preventDefault();
    const editId = $('#cEditId').val();
    const url = editId
      ? "{{ url('/production/containers') }}/" + editId
      : "{{ route('production.containers.store') }}";
    const method = editId ? 'PUT' : 'POST';

    $.ajax({
      url: url,
      type: method,
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          $('#cCancelEditBtn').click();
          refreshContainersUI();
          Swal.fire({ icon: 'success', title: 'Saved', text: res.message, timer: 1400, showConfirmButton: false });
        }
      },
      error: function(xhr) {
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to save container.', 'error');
      }
    });
  });

  $(document).on('click', '.btn-edit-container', function() {
    const b = $(this);
    $('#cEditId').val(b.data('id'));
    $('#cName').val(b.data('name'));
    $('#cCode').val(b.data('code'));
    $('#cCapacity').val(b.data('capacity'));
    $('#cSaveBtn').text('Update');
    $('#cCancelEditBtn').removeClass('d-none');
  });

  $('#cCancelEditBtn').on('click', function() {
    $('#cEditId').val('');
    $('#containerCrudForm')[0].reset();
    $('#cSaveBtn').text('Add');
    $(this).addClass('d-none');
  });

  $(document).on('click', '.btn-del-container', function() {
    const id = $(this).data('id');
    Swal.fire({
      title: 'Delete Container?',
      text: 'If used by existing batches, it will be deactivated instead.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, proceed'
    }).then((result) => {
      if (!result.isConfirmed) return;
      $.ajax({
        url: "{{ url('/production/containers') }}/" + id,
        type: 'DELETE',
        data: { _token: "{{ csrf_token() }}" },
        success: function(res) {
          refreshContainersUI();
          Swal.fire({ icon: 'success', title: 'Done', text: res.message, timer: 1500, showConfirmButton: false });
        }
      });
    });
  });
});
</script>
<script>
$(document).ready(function() {
  function recalcSelfPacking() {
    const avail = parseFloat($('#spAvailableStock').val()) || 0;
    const bagWt = parseFloat($('#spBagWeight').val()) || 0;
    const bags = parseInt($('#spBagsCount').val(), 10) || 0;
    const dmg = parseFloat($('#spDamageQty').val()) || 0;
    const unit = $('#spUnitLabel').text() || 'KG';

    const packed = bagWt * bags;
    const rem = avail - packed - dmg;

    $('#spPackedPreview').text(Number(packed.toFixed(3)) + ' ' + unit);
    $('#spDamagePreview').text(Number(dmg.toFixed(3)) + ' ' + unit);
    $('#spRemainingPreview')
      .text(Number(rem.toFixed(3)) + ' ' + unit)
      .toggleClass('text-danger', rem < 0)
      .toggleClass('text-primary', rem >= 0);

    $('#spSubmitBtn').prop('disabled', rem < -0.0001);
  }

  $(document).on('click', '.btn-self-packing', function() {
    const $btn = $(this);
    const id = $btn.data('id');
    const batch = $btn.data('batch');
    const prod = $btn.data('product');
    const wip = parseFloat($btn.data('wip')) || 0;
    const unit = $btn.data('unit') || 'KG';

    $('#spBatchId').val(id);
    $('#spAvailableStock').val(wip);
    $('#spAvailableLabel').text(Number(wip.toFixed(3)));
    $('#spUnitLabel').text(unit);
    $('#spBatchMeta').text('Batch #' + batch + ' • ' + prod);
    $('#spBrandSelect').val('');
    $('#spBagWeight').val('');
    $('#spBagsCount').val('');
    $('#spDamageQty').val('0');
    $('#spRemainingAction').val('leftover');
    $('#spNotes').val('');

    recalcSelfPacking();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('selfPackingModal')).show();
  });

  $('#spBagWeight, #spBagsCount, #spDamageQty').on('input change', recalcSelfPacking);

  $('#selfPackingForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#spBatchId').val();
    const $btn = $('#spSubmitBtn');
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/self-packing",
      type: 'POST',
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('selfPackingModal')).hide();
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'success', title: 'Self Packing Saved', text: res.message }).then(() => location.reload());
          } else {
            alert(res.message);
            location.reload();
          }
        } else {
          if (typeof Swal !== 'undefined') Swal.fire('Error', res.message || 'Error saving.', 'error');
          else alert(res.message || 'Error saving.');
        }
      },
      error: function(xhr) {
        const msg = xhr.responseJSON?.message || 'Error saving self packing.';
        if (typeof Swal !== 'undefined') Swal.fire('Error', msg, 'error');
        else alert(msg);
      },
      complete: function() {
        $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Save Self Packing');
      }
    });
  });
});
</script>
@endsection
