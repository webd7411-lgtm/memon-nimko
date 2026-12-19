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
      <a href="{{ route('production.machines.index') }}" class="br-btn br-btn-dark">
        <i class="bi bi-cpu-fill"></i> Live Machine Board
      </a>
      <button type="button" class="br-btn br-btn-dark" data-bs-toggle="modal" data-bs-target="#machinesModal">
        <i class="bi bi-gear-fill"></i> Manage Machines
      </button>
      <button type="button" class="br-btn br-btn-dark" data-bs-toggle="modal" data-bs-target="#stagesModal">
        <i class="bi bi-signpost-split-fill"></i> Manage Stages
      </button>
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
    <a href="{{ route('production.batch-routing.index', ['stage' => 'all']) }}" class="br-kpi">
      <div class="br-kpi-label">Active WIP Batches</div>
      <div class="br-kpi-val">{{ $kpis['total_wip'] }}</div>
      <div class="br-kpi-sub">In production setup</div>
    </a>
    @foreach($stageStats as $st)
      <a href="{{ route('production.batch-routing.index', ['stage' => $st['code']]) }}" class="br-kpi">
        <div class="br-kpi-label">
          <span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:{{ $st['colour'] }};border:1px solid rgba(15,23,42,.15);margin-right:4px;"></span>
          {{ $st['name'] }}
        </div>
        <div class="br-kpi-val">{{ $st['count'] }}</div>
        <div class="br-kpi-sub">{{ $st['final'] ? 'Finished stock' : 'Batches in this stage' }}</div>
      </a>
    @endforeach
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

  {{-- ══════════ MACHINE OUTPUT → WIP (enter actual produced qty) ══════════ --}}
  <div class="br-card mb-3" id="machineOutputPanel">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
      <div>
        <h6 class="fw-bold mb-0"><i class="bi bi-gear-wide-connected text-success me-1"></i>Running on Machines — Enter Produced Quantity</h6>
        <small class="text-muted">Products currently running on machines. Enter how much was actually manufactured to move it into WIP.</small>
      </div>
      <a href="{{ route('production.machines.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-cpu me-1"></i>Live Machine Board</a>
    </div>
    @if($runningItems->isEmpty())
      <div class="text-muted small p-3 border rounded text-center" style="background:#f8fafc;">No products are running on any machine right now.</div>
    @else
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead class="table-light">
            <tr><th>Machine</th><th>Product</th><th>Running Since</th><th>Started By</th><th class="text-end">Action</th></tr>
          </thead>
          <tbody>
            @foreach($runningItems as $ri)
              @php $riUnit = $ri->product->unit->name ?? ($ri->product->unit_type ? strtoupper($ri->product->unit_type) : 'Pc'); @endphp
              <tr>
                <td class="fw-bold">{{ $ri->machine->name ?? '—' }}</td>
                <td>{{ $ri->productLabel() }}</td>
                <td class="small text-muted">{{ $ri->started_at ? $ri->started_at->format('d M Y, h:i A') : '' }}</td>
                <td class="small text-muted">{{ $ri->starter->name ?? '—' }}</td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-success fw-semibold btn-machine-output"
                          data-id="{{ $ri->id }}"
                          data-machine="{{ $ri->machine->name ?? '' }}"
                          data-product="{{ $ri->productLabel() }}"
                          data-unit="{{ $riUnit }}"
                          data-stage="{{ $ri->stage_code }}">
                    <i class="bi bi-box-arrow-right me-1"></i>Enter Qty &amp; Move to WIP
                  </button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  {{-- ══════════ FILTERS & TABULAR DATA ══════════ --}}
  <div class="br-card">
    {{-- Quick Badge / Batch Trace Search --}}
    <div class="p-2 px-3 mb-3 rounded border d-flex flex-wrap align-items-center justify-content-between gap-2" style="background:#f8fafc;">
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-dark"><i class="bi bi-upc-scan me-1"></i>Badge Trace</span>
        <span class="small fw-semibold text-secondary">Scan or enter Badge / Batch # to view full production &amp; stage history</span>
      </div>
      <div class="d-flex align-items-center gap-2" style="min-width:300px;max-width:440px;flex:1;">
        <input type="text" id="traceBatchInput" class="form-control form-control-sm" placeholder="e.g. BATCH-2026-0001 or TKN-000001 (Enter)">
        <button type="button" id="traceBatchBtn" class="btn btn-sm btn-dark fw-semibold text-nowrap">
          <i class="bi bi-search me-1"></i>Trace Badge #
        </button>
      </div>
    </div>

    @php $activeStage = request('stage', 'all'); @endphp
    <div class="br-stage-tabs">
      <a href="{{ route('production.batch-routing.index', array_merge(request()->except('stage'), ['stage' => 'all'])) }}"
         class="br-stage-tab {{ $activeStage === 'all' ? 'active' : '' }}">All Batches</a>
      @foreach($stageStats as $st)
        <a href="{{ route('production.batch-routing.index', array_merge(request()->except('stage'), ['stage' => $st['code']])) }}"
           class="br-stage-tab {{ $activeStage === $st['code'] ? 'active' : '' }}">{{ $st['name'] }} ({{ $st['count'] }})</a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('production.batch-routing.index') }}" class="row g-2 align-items-end mb-3">
      <input type="hidden" name="stage" value="{{ $activeStage }}">
      <div class="col-md-2">
        <label class="br-filter-label">Search Batch / Product</label>
        <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="BATCH-2026... or product">
      </div>
      <div class="col-md-2">
        <label class="br-filter-label">Machine</label>
        <select name="machine_id" class="form-select form-select-sm">
          <option value="">All Machines</option>
          @foreach($machines as $m)
            <option value="{{ $m->id }}" {{ request('machine_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
          @endforeach
        </select>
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
      <div class="col-md-1">
        <label class="br-filter-label">From</label>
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
            <th>Machine</th>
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
              $varLabel = $b->variant ? trim((string) ($b->variant->size_label ?: $b->variant->variant_name)) : '';
              $productTitle = ($b->product->item_name ?? 'Unknown') . ($varLabel !== '' ? ' (' . $varLabel . ')' : '');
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
                <span class="stage-pill" style="background:{{ $b->stageColour() }};border:1px solid rgba(15,23,42,.08);color:#1e293b;">
                  <i class="bi bi-circle-fill" style="font-size:0.45rem;"></i>
                  {{ $b->stageLabel() }}
                </span>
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
                @if($b->machine)
                  <span class="container-pill" style="background:#ecfdf5;border-color:#a7f3d0;color:#065f46;">
                    <i class="bi bi-cpu"></i>
                    {{ $b->machine->name }}
                  </span>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                @if($b->total_routing_cost > 0)
                  <div class="fw-bold text-dark">Rs {{ number_format($b->total_routing_cost, 2) }}</div>
                  <small class="text-muted">
                    @if($b->finishing_cost > 0) Fin: {{ number_format($b->finishing_cost, 0) }} @endif
                    @if($b->packing_cost > 0) Pack: {{ number_format($b->packing_cost, 0) }} @endif
                    @if($b->other_routing_cost > 0) Oth: {{ number_format($b->other_routing_cost, 0) }} @endif
                  </small>
                @else
                  <span class="text-muted">Rs 0</span>
                @endif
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
                          data-next-stage="{{ $b->nextStage() ?? '' }}"
                          data-wip="{{ $b->qty_wip }}"
                          data-unit="{{ $b->unit }}"
                          data-container-id="{{ $b->container_id }}"
                          data-container-qty="{{ $b->container_qty }}"
                          data-machine-id="{{ $b->machine_id }}"
                          data-warehouse-id="{{ $b->warehouse_id }}">
                    <i class="bi bi-arrow-right-circle me-1"></i> Move Stage
                  </button>
                  @if($b->machine)
                    <button type="button"
                            class="btn btn-sm btn-outline-success fw-semibold btn-finish-machine"
                            data-id="{{ $b->id }}"
                            data-batch="{{ $b->batch_no }}"
                            data-machine="{{ $b->machine->name }}"
                            data-stage="{{ $b->stageLabel() }}"
                            title="Machine work done — free the machine, keep batch in same stage">
                      <i class="bi bi-check2-square"></i> Finish Machine
                    </button>
                  @endif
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
                <a href="{{ route('production.batch-routing.batch-slip', ['id' => $b->id, 'autoprint' => 1]) }}"
                   target="_blank"
                   class="btn btn-sm btn-outline-dark"
                   title="Print Container Token / Transfer Slip">
                  <i class="bi bi-printer"></i>
                </a>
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
              <td colspan="12" class="text-center py-5 text-muted">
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

@include('admin_panel.production.partials.move_stage_modal', ['showContainerManage' => true, 'showMachineManage' => true])

{{-- ══════════ MODAL: MACHINE OUTPUT → WIP ══════════ --}}
<div class="modal fade" id="machineOutputModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;border:none;">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-box-arrow-right me-2"></i>Machine Output → WIP</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="machineOutputForm">
        <input type="hidden" id="moItemId">
        <div class="modal-body p-4">
          <div class="alert alert-light border py-2 mb-3">
            <div class="small text-muted">Machine: <strong id="moMachine">—</strong></div>
            <div class="fw-bold text-dark" id="moProduct">—</div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-bold">Quantity Manufactured <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="number" step="0.001" min="0.001" name="qty" id="moQty" class="form-control" required placeholder="e.g. 5100">
                <span class="input-group-text" id="moUnit">Pc</span>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Move to Stage <span class="text-danger">*</span></label>
              <select name="to_stage" id="moStage" class="form-select" required>
                @foreach($wipStages as $st)
                  <option value="{{ $st->code }}">{{ $st->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Container</label>
              <select name="container_id" class="form-select">
                <option value="">-- None --</option>
                @foreach($activeContainers as $c)
                  <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Ctn Count</label>
              <input type="number" min="1" name="container_qty" class="form-control">
            </div>
            <div class="col-12">
              <label class="form-label small fw-bold">Target Warehouse</label>
              <select name="warehouse_id" class="form-select">
                <option value="">Branch / Default</option>
                @foreach($warehouses as $w)
                  <option value="{{ $w->id }}">{{ $w->warehouse_name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label small fw-bold">Remarks</label>
              <input type="text" name="remarks" class="form-control" placeholder="Optional">
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" name="keep_running" id="moKeep">
                <label class="form-check-label small" for="moKeep">Product is still running on this machine (keep it on the Machine Board)</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success fw-bold px-4" id="moSubmitBtn">Move to WIP</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- ══════════ MODAL 2: ADD STAGE COST ══════════ --}}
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
              <option value="finishing">Finishing Cost (Labour / Material / Process)</option>
              <option value="packing">Packing Cost (Labour / Boxes / Bags / Tape)</option>
              <option value="other">Other Routing Cost</option>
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

{{-- ══════════ MODAL 4: PRODUCTION STAGES MANAGER ══════════ --}}
<div class="modal fade" id="stagesModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-signpost-split-fill me-2"></i>Manage Production Stages</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <form id="stageCrudForm" class="row g-2 align-items-end p-3 bg-light border rounded mb-3">
          @csrf
          <input type="hidden" id="sEditId" value="">
          <div class="col-md-4">
            <label class="br-filter-label">Stage Name <span class="text-danger">*</span></label>
            <input type="text" id="sName" name="name" class="form-control form-control-sm" placeholder="e.g. Cutting, Printing" required>
          </div>
          <div class="col-md-2">
            <label class="br-filter-label">Colour</label>
            <input type="color" id="sColour" name="colour" class="form-control form-control-sm" value="#e2e8f0">
          </div>
          <div class="col-md-2">
            <label class="br-filter-label">Order</label>
            <input type="number" id="sOrder" name="sort_order" class="form-control form-control-sm" min="0" max="999" placeholder="auto">
          </div>
          <div class="col-md-2">
            <label class="br-filter-label">Cost Bucket</label>
            <select id="sCostType" name="cost_type" class="form-select form-select-sm">
              <option value="other">Other</option>
              <option value="finishing">Finishing</option>
              <option value="packing">Packing</option>
            </select>
          </div>
          <div class="col-md-2">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check mb-1">
              <input class="form-check-input" type="checkbox" id="sActive" name="is_active" value="1" checked>
              <label class="form-check-label small" for="sActive">Active</label>
            </div>
            <button type="submit" class="btn btn-sm btn-success fw-bold w-100" id="sSaveBtn">Add Stage</button>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Stage</th>
                <th>Cost Bucket</th>
                <th>Batches</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="stagesTableBody">
              <tr><td colspan="6" class="text-center text-muted py-3">Loading...</td></tr>
            </tbody>
          </table>
        </div>
        <div class="small text-muted mt-2">
          The final stage (Warehouse) always adds stock to finished goods and cannot be deleted.
          A stage used by batches is deactivated, not deleted.
        </div>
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

{{-- ══════════ MODAL 4: MACHINES MANAGER ══════════ --}}
<div class="modal fade" id="machinesModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-cpu-fill me-2"></i>Manage Production Machines</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <form id="machineCrudForm" class="row g-2 align-items-end p-3 bg-light border rounded mb-3">
          @csrf
          <input type="hidden" id="mEditId" value="">
          <div class="col-md-3">
            <label class="br-filter-label">Machine Name <span class="text-danger">*</span></label>
            <input type="text" id="mName" name="name" class="form-control form-control-sm" placeholder="e.g. Fryer #1" required>
          </div>
          <div class="col-md-2">
            <label class="br-filter-label">Code</label>
            <input type="text" id="mCode" name="code" class="form-control form-control-sm" placeholder="FRY-01">
          </div>
          <div class="col-md-2">
            <label class="br-filter-label">Default Stage</label>
            <select id="mStage" name="default_stage_code" class="form-select form-select-sm">
              <option value="">Any</option>
              @foreach($stageStats as $st)
                @if(!$st['final'])
                  <option value="{{ $st['code'] }}">{{ $st['name'] }}</option>
                @endif
              @endforeach
            </select>
          </div>
          <div class="col-md-2">
            <label class="br-filter-label">Capacity</label>
            <input type="text" id="mCapacity" name="capacity_note" class="form-control form-control-sm" placeholder="100 kg/hr">
          </div>
          <div class="col-md-1">
            <label class="br-filter-label">Status</label>
            <select id="mStatus" name="status" class="form-select form-select-sm">
              <option value="active">Active</option>
              <option value="inactive">Off</option>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-success fw-bold w-100" id="mSaveBtn">Add</button>
            <button type="button" class="btn btn-sm btn-light border d-none" id="mCancelEditBtn">Reset</button>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Default Stage</th>
                <th>Capacity</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="machinesTableBody">
              @foreach($machines as $m)
                <tr data-id="{{ $m->id }}">
                  <td class="fw-semibold">{{ $m->name }}</td>
                  <td>{{ $m->code ?: '—' }}</td>
                  <td>{{ $m->defaultStageName() ?: 'Any' }}</td>
                  <td>{{ $m->capacity_note ?: '—' }}</td>
                  <td>
                    <span class="badge {{ $m->status === 'active' ? 'bg-success' : ($m->status === 'maintenance' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                      {{ ucfirst($m->status) }}
                    </span>
                  </td>
                  <td class="text-end">
                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-edit-machine-row"
                            data-id="{{ $m->id }}"
                            data-name="{{ $m->name }}"
                            data-code="{{ $m->code }}"
                            data-stage="{{ $m->default_stage_code }}"
                            data-capacity="{{ $m->capacity_note }}"
                            data-status="{{ $m->status }}">Edit</button>
                    <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-del-machine-row"
                            data-id="{{ $m->id }}">Delete</button>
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

@include('admin_panel.production.partials.move_stage_modal_script')

  // Finish batch on machine without moving stage
  $(document).on('click', '.btn-finish-machine', function() {
    const b = $(this);
    Swal.fire({
      title: 'Finish on ' + b.data('machine') + '?',
      html: `Batch <strong>${b.data('batch')}</strong> machine se free ho jayega aur <strong>${b.data('stage')}</strong> stage mein hi rahega.`,
      input: 'text',
      inputPlaceholder: 'Remarks (optional)',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, finish'
    }).then((r) => {
      if (!r.isConfirmed) return;
      $.post("{{ url('/production/batch-routing') }}/" + b.data('id') + "/finish-machine",
        { _token: "{{ csrf_token() }}", remarks: r.value || '' })
        .done(res => Swal.fire({ icon: 'success', title: 'Done', text: res.message, timer: 1500, showConfirmButton: false }).then(() => location.reload()))
        .fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Failed.', 'error'));
    });
  });

  // Machine output → WIP
  $(document).on('click', '.btn-machine-output', function() {
    const b = $(this);
    $('#machineOutputForm')[0].reset();
    $('#moItemId').val(b.data('id'));
    $('#moMachine').text(b.data('machine'));
    $('#moProduct').text(b.data('product'));
    $('#moUnit').text(b.data('unit'));
    if (b.data('stage')) $('#moStage').val(b.data('stage'));
    new bootstrap.Modal(document.getElementById('machineOutputModal')).show();
    setTimeout(() => $('#moQty').focus(), 400);
  });

  $('#machineOutputForm').on('submit', function(e) {
    e.preventDefault();
    const id = $('#moItemId').val();
    $('#moSubmitBtn').prop('disabled', true);
    $.ajax({
      url: "{{ url('/production/machine-items') }}/" + id + "/transfer",
      type: 'POST',
      data: $(this).serialize() + '&_token={{ csrf_token() }}',
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Moved to WIP', text: res.message, showCancelButton: true, confirmButtonText: 'Print Slip', cancelButtonText: 'OK' })
            .then((r) => { if (r.isConfirmed && res.slip_url) window.open(res.slip_url, '_blank'); location.reload(); });
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) { Swal.fire('Error', xhr.responseJSON?.message || 'Failed to move machine output.', 'error'); },
      complete: function() { $('#moSubmitBtn').prop('disabled', false); }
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

  function renderLogItems(logs) {
    let html = '';
    logs.forEach(l => {
      const costBadge = l.stage_cost > 0
        ? `<span class="badge bg-info text-dark ms-1">${(l.cost_type || 'stage').toUpperCase()} COST: Rs ${Number(l.stage_cost).toLocaleString()}</span>`
        : '';
      const pktBadge = l.packet_summary
        ? `<div class="small text-success fw-semibold mt-1"><i class="bi bi-tags-fill me-1"></i>Packets: ${l.packet_summary}</div>`
        : '';
      const slipBtn = (l.is_transfer && l.slip_url)
        ? `<a href="${l.slip_url}" target="_blank" class="btn btn-xs btn-outline-dark py-0 px-2 ms-2" title="Reprint Packet / Transfer Sticker"><i class="bi bi-printer me-1"></i>Sticker</a>`
        : '';
      html += `
        <div class="br-tl-item">
          <div class="br-tl-dot"></div>
          <div class="d-flex justify-content-between flex-wrap align-items-center">
            <div class="fw-bold text-dark">
              <span class="badge bg-light text-dark border me-1">${l.batch_no || ''}</span>
              ${l.from_stage} &rarr; ${l.to_stage} ${costBadge}
            </div>
            <div>
              <small class="text-muted fw-semibold">${l.moved_at}</small>
              ${slipBtn}
            </div>
          </div>
          <div class="small text-secondary mt-1">
            Qty: <strong>${l.qty_moved} ${l.unit || ''}</strong>
            ${l.machine && l.machine !== '—' ? `&bull; Machine: <strong>${l.machine}</strong>` : ''}
            &bull; Container: <strong>${l.container}${l.container_qty ? ' (' + l.container_qty + ')' : ''}</strong>
            &bull; Warehouse: <strong>${l.warehouse || '—'}</strong>
            &bull; By: ${l.moved_by}
          </div>
          ${pktBadge}
          ${l.cost_notes ? `<div class="small text-primary mt-1">Cost Note: ${l.cost_notes}</div>` : ''}
          ${l.remarks ? `<div class="small text-muted fst-italic mt-1">"${l.remarks}"</div>` : ''}
        </div>
      `;
    });
    return html;
  }

  function renderTraceModal(res) {
    if (!res.success) return;
    const b = res.batch;
    const parentLink = b.parent_batch_no
      ? `<span class="badge bg-warning text-dark ms-1" style="cursor:pointer;" onclick="traceByCode('${b.parent_batch_no}')">Parent: ${b.parent_batch_no}</span>`
      : '';
    const childLinks = (b.child_batches && b.child_batches.length)
      ? `<div class="small mt-1">Split Children: ${b.child_batches.map(c => `<span class="badge bg-secondary me-1" style="cursor:pointer;" onclick="traceByCode('${c}')">${c}</span>`).join('')}</div>`
      : '';

    $('#histHeader').html(`
      <div class="d-flex justify-content-between flex-wrap gap-2">
        <div>
          <div class="fw-bold fs-6">
            <span class="badge bg-dark me-1">${b.batch_no}</span> ${b.product} ${parentLink}
          </div>
          <div class="small text-muted mt-1">
            Produced On: <strong>${b.produced_at || b.produced_date}</strong>
            ${b.production_entry_no ? ` | Entry: <strong>${b.production_entry_no}</strong>` : ''}
            | By: <strong>${b.produced_by || 'System'}</strong>
          </div>
          <div class="small text-muted">
            Current Stage: <strong>${b.current_stage}</strong> | Machine: <strong>${b.machine || '—'}</strong> | Warehouse: <strong>${b.warehouse}</strong>
          </div>
          ${childLinks}
        </div>
        <div class="text-end small">
          <div>Total: <strong>${b.qty_total} ${b.unit}</strong></div>
          <div>WIP: <strong class="text-danger">${b.qty_wip}</strong> | Warehouse: <strong class="text-success">${b.qty_warehouse}</strong></div>
          <div class="mt-1">Routing Cost: <strong class="text-primary">Rs ${Number(b.total_routing_cost || 0).toLocaleString()}</strong> <span class="text-muted">(Fin: ${Number(b.finishing_cost || 0).toLocaleString()} | Pack: ${Number(b.packing_cost || 0).toLocaleString()})</span></div>
          ${b.latest_slip_url ? `<div class="mt-2"><a href="${b.latest_slip_url}" target="_blank" class="btn btn-xs btn-dark py-1 px-2"><i class="bi bi-printer me-1"></i>Print Latest Stickers</a></div>` : ''}
        </div>
      </div>
    `);

    let html = '';
    if (res.logs.length === 0) {
      html += '<div class="text-muted small">No routing logs recorded yet.</div>';
    } else {
      html += renderLogItems(res.logs);
    }

    if (res.parent_logs && res.parent_logs.length > 0) {
      html += `
        <div class="mt-3 mb-2 pt-2 border-top">
          <div class="fw-bold small text-uppercase text-secondary"><i class="bi bi-diagram-2 me-1"></i>Origin / Parent Batch History</div>
        </div>
      `;
      html += renderLogItems(res.parent_logs);
    }

    $('#histTimeline').html(html);
  }

  window.traceByCode = function(code) {
    const clean = (code || '').trim();
    if (!clean) {
      Swal.fire('Info', 'Please enter or scan a Badge / Batch Number.', 'info');
      return;
    }
    $('#traceBatchInput').val(clean);
    $.get("{{ route('production.batch-routing.trace') }}", { code: clean })
      .done(function(res) {
        if (!res.success) {
          Swal.fire('Not Found', res.message || 'Batch not found.', 'warning');
          return;
        }
        renderTraceModal(res);
        const modalEl = document.getElementById('historyModal');
        const inst = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        inst.show();
      })
      .fail(function(xhr) {
        Swal.fire('Not Found', xhr.responseJSON?.message || `No batch found matching "${clean}".`, 'warning');
      });
  };

  $('#traceBatchBtn').on('click', function() {
    window.traceByCode($('#traceBatchInput').val());
  });

  $('#traceBatchInput').on('keydown', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      window.traceByCode($(this).val());
    }
  });

  // View Batch Timeline
  $(document).on('click', '.btn-view-history', function() {
    const id = $(this).data('id');
    $('#histHeader').html('<div class="text-muted">Loading...</div>');
    $('#histTimeline').html('');
    new bootstrap.Modal(document.getElementById('historyModal')).show();

    $.get("{{ url('/production/batch-routing') }}/" + id + "/history", function(res) {
      renderTraceModal(res);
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

  // ══════════ PRODUCTION STAGES MODAL CRUD ══════════
  function renderStageRows(stages) {
    let html = '';
    stages.forEach(s => {
      html += `
        <tr data-id="${s.id}">
          <td class="text-muted">${s.sort_order}</td>
          <td>
            <span class="stage-pill" style="background:${s.colour};border:1px solid rgba(15,23,42,.08);color:#1e293b;">${s.name}</span>
            <div class="small text-muted mt-1"><code>${s.code}</code>${s.is_final ? ' &bull; Final / adds stock' : ''}</div>
          </td>
          <td>${s.cost_type ? s.cost_type : '&mdash;'}</td>
          <td>${s.in_use ? '<span class="badge bg-info text-dark">In use</span>' : '<span class="text-muted">&mdash;</span>'}</td>
          <td><span class="badge ${s.is_active ? 'bg-success' : 'bg-secondary'}">${s.is_active ? 'Active' : 'Inactive'}</span></td>
          <td class="text-end">
            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-edit-stage"
              data-id="${s.id}" data-name="${s.name}" data-colour="${s.colour}" data-order="${s.sort_order}"
              data-cost="${s.cost_type || ''}" data-active="${s.is_active ? 1 : 0}">Edit</button>
            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-del-stage" data-id="${s.id}">Delete</button>
          </td>
        </tr>
      `;
    });
    $('#stagesTableBody').html(html);
  }

  function loadStages() {
    $.get("{{ route('production.stages.list') }}", function (res) {
      if (res.success) renderStageRows(res.stages);
    });
  }

  $('#stagesModal').on('shown.bs.modal', loadStages);

  $('#stageCrudForm').on('submit', function (e) {
    e.preventDefault();
    const editId = $('#sEditId').val();
    const url = editId ? "{{ url('/production/stages') }}/" + editId : "{{ route('production.stages.store') }}";

    $.ajax({
      url: url,
      type: editId ? 'PUT' : 'POST',
      data: $(this).serialize(),
      success: function (res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Saved', text: res.message, timer: 1200, showConfirmButton: false })
            .then(() => location.reload());
        }
      },
      error: function (xhr) {
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to save stage.', 'error');
      }
    });
  });

  $(document).on('click', '.btn-edit-stage', function () {
    const b = $(this);
    $('#sEditId').val(b.data('id'));
    $('#sName').val(b.data('name'));
    $('#sColour').val(b.data('colour'));
    $('#sOrder').val(b.data('order'));
    $('#sCostType').val(b.data('cost') || 'other');
    $('#sActive').prop('checked', b.data('active') == 1);
    $('#sSaveBtn').text('Update');
  });

  $(document).on('click', '.btn-del-stage', function () {
    const id = $(this).data('id');
    Swal.fire({
      title: 'Delete Stage?',
      text: 'If batches use this stage, it will be deactivated instead.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, proceed'
    }).then((result) => {
      if (!result.isConfirmed) return;
      $.ajax({
        url: "{{ url('/production/stages') }}/" + id,
        type: 'DELETE',
        data: { _token: "{{ csrf_token() }}" },
        success: function (res) {
          Swal.fire({ icon: 'success', title: 'Done', text: res.message, timer: 1400, showConfirmButton: false })
            .then(() => location.reload());
        },
        error: function (xhr) {
          Swal.fire('Error', xhr.responseJSON?.message || 'Failed to delete stage.', 'error');
        }
      });
    });
  });
  // ══════════ MACHINES MODAL CRUD ══════════
  function refreshMachinesUI() {
    $.get("{{ route('production.machines.list') }}", function(res) {
      if (!res.success) return;
      let tbody = '';
      let options = '<option value="">-- Unchanged --</option><option value="none">-- Clear / No Machine --</option>';
      res.machines.forEach(m => {
        if (m.status === 'active') {
          options += `<option value="${m.id}">${m.name}${m.code ? ' [' + m.code + ']' : ''}</option>`;
        }
        const badgeCls = m.status === 'active' ? 'bg-success' : (m.status === 'maintenance' ? 'bg-warning text-dark' : 'bg-secondary');
        tbody += `
          <tr data-id="${m.id}">
            <td class="fw-semibold">${m.name}</td>
            <td>${m.code || '—'}</td>
            <td>${m.default_stage_name || 'Any'}</td>
            <td>${m.capacity_note || '—'}</td>
            <td><span class="badge ${badgeCls}">${m.status.charAt(0).toUpperCase() + m.status.slice(1)}</span></td>
            <td class="text-end">
              <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-edit-machine-row"
                data-id="${m.id}" data-name="${m.name}" data-code="${m.code || ''}"
                data-stage="${m.default_stage_code || ''}" data-capacity="${m.capacity_note || ''}"
                data-status="${m.status}">Edit</button>
              <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-del-machine-row" data-id="${m.id}">Delete</button>
            </td>
          </tr>
        `;
      });
      $('#machinesTableBody').html(tbody);
      $('.machine-dropdown').html(options);
    });
  }

  $('#machineCrudForm').on('submit', function(e) {
    e.preventDefault();
    const editId = $('#mEditId').val();
    const url = editId
      ? "{{ url('/production/machines') }}/" + editId
      : "{{ route('production.machines.store') }}";
    const method = editId ? 'PUT' : 'POST';

    $.ajax({
      url: url,
      type: method,
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          $('#mCancelEditBtn').click();
          refreshMachinesUI();
          Swal.fire({ icon: 'success', title: 'Saved', text: res.message, timer: 1400, showConfirmButton: false });
        }
      },
      error: function(xhr) {
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to save machine.', 'error');
      }
    });
  });

  $(document).on('click', '.btn-edit-machine-row', function() {
    const b = $(this);
    $('#mEditId').val(b.data('id'));
    $('#mName').val(b.data('name'));
    $('#mCode').val(b.data('code'));
    $('#mStage').val(b.data('stage'));
    $('#mCapacity').val(b.data('capacity'));
    $('#mStatus').val(b.data('status') || 'active');
    $('#mSaveBtn').text('Update');
    $('#mCancelEditBtn').removeClass('d-none');
  });

  $('#mCancelEditBtn').on('click', function() {
    $('#mEditId').val('');
    $('#machineCrudForm')[0].reset();
    $('#mStatus').val('active');
    $('#mSaveBtn').text('Add');
    $(this).addClass('d-none');
  });

  $(document).on('click', '.btn-del-machine-row', function() {
    const id = $(this).data('id');
    Swal.fire({
      title: 'Delete Machine?',
      text: 'If used by batches or history, it will be marked Inactive instead.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, proceed'
    }).then((result) => {
      if (!result.isConfirmed) return;
      $.ajax({
        url: "{{ url('/production/machines') }}/" + id,
        type: 'DELETE',
        data: { _token: "{{ csrf_token() }}" },
        success: function(res) {
          refreshMachinesUI();
          Swal.fire({ icon: 'success', title: 'Done', text: res.message, timer: 1500, showConfirmButton: false });
        }
      });
    });
  });
});
</script>
@endsection
