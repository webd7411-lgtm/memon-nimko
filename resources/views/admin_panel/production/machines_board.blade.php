@extends('admin_panel.layout.app')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

:root {
  --mb-primary: #0f766e;
  --mb-primary-dark: #0d5c55;
  --mb-slate: #0f172a;
  --mb-muted: #64748b;
  --mb-border: #e2e8f0;
  --mb-bg: #f8fafc;
}

.mb-wrap * {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  box-sizing: border-box;
}

.mb-wrap {
  background: var(--mb-bg);
  min-height: 100vh;
  padding: 1.25rem;
}

.mb-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.85rem;
  background: #ffffff;
  border: 1px solid var(--mb-border);
  border-radius: 12px;
  padding: 1rem 1.35rem;
  margin-bottom: 1.15rem;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.mb-title-group {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.mb-title-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: linear-gradient(135deg, #090d16, #0f766e);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
}

.mb-title-group h2 {
  font-size: 1.3rem;
  font-weight: 800;
  color: var(--mb-slate);
  margin: 0;
}

.mb-subtitle {
  font-size: 0.78rem;
  color: var(--mb-muted);
  margin: 0;
}

.mb-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.mb-btn {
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

.mb-btn-primary {
  background: var(--mb-primary);
  color: #ffffff !important;
  box-shadow: 0 3px 10px rgba(15, 118, 110, 0.22);
}
.mb-btn-primary:hover { background: var(--mb-primary-dark); }

.mb-btn-dark {
  background: #0f172a;
  color: #ffffff !important;
}
.mb-btn-dark:hover { background: #1e293b; }

.mb-btn-outline {
  background: #ffffff;
  border-color: #cbd5e1;
  color: #334155;
}
.mb-btn-outline:hover { background: #f1f5f9; color: #0f172a; }

/* KPI Grid */
.mb-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.85rem;
  margin-bottom: 1.15rem;
}
@media (max-width: 1100px) { .mb-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px)  { .mb-kpi-grid { grid-template-columns: repeat(2, 1fr); } }

.mb-kpi {
  background: #ffffff;
  border: 1px solid var(--mb-border);
  border-radius: 10px;
  padding: 0.9rem 1rem;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}
.mb-kpi-label {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--mb-muted);
  margin-bottom: 0.25rem;
}
.mb-kpi-val {
  font-size: 1.55rem;
  font-weight: 800;
  color: var(--mb-slate);
  line-height: 1.1;
}
.mb-kpi-sub {
  font-size: 0.72rem;
  color: var(--mb-muted);
  margin-top: 0.25rem;
}

/* Filter Bar */
.mb-toolbar {
  background: #ffffff;
  border: 1px solid var(--mb-border);
  border-radius: 12px;
  padding: 0.85rem 1.1rem;
  margin-bottom: 1.15rem;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.mb-filter-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.mb-pill {
  padding: 0.38rem 0.85rem;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 600;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #475569;
  cursor: pointer;
  transition: all 0.15s ease;
}
.mb-pill:hover { background: #e2e8f0; color: #0f172a; }
.mb-pill.active { background: var(--mb-primary); border-color: var(--mb-primary); color: #ffffff; }

/* Machine Cards Grid */
.mb-cards-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}
@media (max-width: 1200px) { .mb-cards-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 767px)  { .mb-cards-grid { grid-template-columns: 1fr; } }

.mb-card {
  background: #ffffff;
  border: 1px solid var(--mb-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
  overflow: hidden;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.mb-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07);
}
.mb-card.is-running { border-top: 4px solid #16a34a; }
.mb-card.is-idle { border-top: 4px solid #94a3b8; }
.mb-card.is-maintenance { border-top: 4px solid #f59e0b; }
.mb-card.is-inactive { border-top: 4px solid #cbd5e1; opacity: 0.78; }

.mb-card-head {
  padding: 0.9rem 1rem 0.75rem;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.5rem;
}

.mb-machine-name {
  font-size: 1rem;
  font-weight: 800;
  color: #0f172a;
  line-height: 1.25;
}

.mb-status-badge {
  font-size: 0.7rem;
  font-weight: 800;
  padding: 0.25rem 0.6rem;
  border-radius: 20px;
  text-transform: uppercase;
  white-space: nowrap;
  letter-spacing: 0.03em;
}
.st-running { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
.st-idle { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
.st-maintenance { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.st-inactive { background: #e2e8f0; color: #64748b; border: 1px solid #cbd5e1; }

.mb-card-body {
  padding: 0.85rem 1rem;
  flex: 1;
}

.mb-batch-item {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  border-radius: 8px;
  padding: 0.65rem 0.75rem;
  margin-bottom: 0.55rem;
}
.mb-batch-item:last-child { margin-bottom: 0; }

.mb-idle-box {
  border: 1px dashed #cbd5e1;
  background: #f8fafc;
  border-radius: 8px;
  padding: 1.25rem 0.75rem;
  text-align: center;
  color: #64748b;
  font-size: 0.82rem;
}

.mb-card-foot {
  padding: 0.65rem 1rem;
  background: #f8fafc;
  border-top: 1px solid #f1f5f9;
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.4rem;
}

.stage-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.18rem 0.55rem;
  border-radius: 20px;
  font-size: 0.72rem;
  font-weight: 700;
  border: 1px solid rgba(15, 23, 42, 0.08);
  color: #1e293b;
}

/* Timeline */
.br-timeline { position: relative; padding-left: 1.5rem; margin: 0.5rem 0; }
.br-timeline::before { content: ''; position: absolute; left: 6px; top: 6px; bottom: 6px; width: 2px; background: #cbd5e1; }
.br-tl-item { position: relative; padding-bottom: 1rem; }
.br-tl-item:last-child { padding-bottom: 0; }
.br-tl-dot { position: absolute; left: -1.5rem; top: 4px; width: 14px; height: 14px; border-radius: 50%; background: #0f766e; border: 2px solid #ffffff; box-shadow: 0 0 0 2px #0f766e; }
</style>

<div class="mb-wrap">
  {{-- ══════════ HEADER ══════════ --}}
  <div class="mb-header">
    <div class="mb-title-group">
      <div class="mb-title-icon"><i class="bi bi-cpu-fill"></i></div>
      <div>
        <h2>Machines &amp; Live WIP Floor</h2>
        <p class="mb-subtitle">Track which Own Production product, batch &amp; process stage is running on each machine</p>
      </div>
    </div>

    <div class="mb-actions">
      <button type="button" class="mb-btn mb-btn-primary" id="btnOpenAddMachine">
        <i class="bi bi-plus-circle-fill"></i> Add Machine
      </button>
      <a href="{{ route('production.batch-routing.index') }}" class="mb-btn mb-btn-dark">
        <i class="bi bi-diagram-3-fill"></i> Batch Routing (WIP)
      </a>
      <a href="{{ route('production.create') }}" class="mb-btn mb-btn-outline">
        <i class="bi bi-plus-lg"></i> New Production
      </a>
    </div>
  </div>

  {{-- ══════════ KPI SUMMARY ══════════ --}}
  <div class="mb-kpi-grid">
    <div class="mb-kpi">
      <div class="mb-kpi-label">Total Machines</div>
      <div class="mb-kpi-val">{{ $kpis['total_machines'] }}</div>
      <div class="mb-kpi-sub">Active machines</div>
    </div>
    <div class="mb-kpi">
      <div class="mb-kpi-label">Running Now</div>
      <div class="mb-kpi-val text-success">{{ $kpis['running_machines'] }}</div>
      <div class="mb-kpi-sub">With active WIP batches</div>
    </div>
    <div class="mb-kpi">
      <div class="mb-kpi-label">Idle / Free</div>
      <div class="mb-kpi-val text-secondary">{{ $kpis['idle_machines'] }}</div>
      <div class="mb-kpi-sub">Ready for assignment</div>
    </div>
    <div class="mb-kpi">
      <div class="mb-kpi-label">Active Batches on Floor</div>
      <div class="mb-kpi-val text-primary">{{ $kpis['active_batches_on_machines'] }}</div>
      <div class="mb-kpi-sub">Assigned to machines</div>
    </div>
  </div>

  {{-- ══════════ TOOLBAR / FILTERS ══════════ --}}
  <div class="mb-toolbar">
    <div class="mb-filter-pills">
      <button type="button" class="mb-pill active" data-filter="all">All ({{ $machines->count() }})</button>
      <button type="button" class="mb-pill" data-filter="running">Running ({{ $kpis['running_machines'] }})</button>
      <button type="button" class="mb-pill" data-filter="idle">Idle ({{ $kpis['idle_machines'] }})</button>
      <button type="button" class="mb-pill" data-filter="inactive">Inactive ({{ $machines->where('status', 'inactive')->count() }})</button>
    </div>

    <div style="min-width:260px;max-width:360px;flex:1;">
      <input type="text" id="machineBoardSearch" class="form-control form-control-sm" placeholder="Search machine, code, running product, batch #...">
    </div>
  </div>

  {{-- ══════════ MACHINE CARDS GRID ══════════ --}}
  @if($machines->isEmpty())
    <div class="bg-white border rounded-3 p-5 text-center text-muted">
      <i class="bi bi-cpu fs-1 d-block mb-2"></i>
      <h5 class="fw-bold text-dark">No Machines Added Yet</h5>
      <p class="mb-3">Add your production machines (e.g. Fryer #1, Roaster A, Packing Line #2) to start tracking live WIP.</p>
      <button type="button" class="mb-btn mb-btn-primary" onclick="$('#btnOpenAddMachine').click()">
        <i class="bi bi-plus-circle-fill"></i> Add First Machine
      </button>
    </div>
  @else
    <div class="mb-cards-grid" id="machinesCardsGrid">
      @foreach($machines as $m)
        @php
          $runningItemCount = $m->runningItems->count();
          $activeCount = $m->activeBatches->count() + $runningItemCount;
          if ($m->status === 'inactive') {
              $liveState = 'inactive';
              $statusLabel = 'INACTIVE';
              $statusClass = 'st-inactive';
          } elseif ($m->status === 'maintenance') {
              $liveState = 'maintenance';
              $statusLabel = 'MAINTENANCE';
              $statusClass = 'st-maintenance';
          } elseif ($activeCount > 0) {
              $liveState = 'running';
              $statusLabel = 'RUNNING (' . $activeCount . ')';
              $statusClass = 'st-running';
          } else {
              $liveState = 'idle';
              $statusLabel = 'IDLE';
              $statusClass = 'st-idle';
          }

          $searchTokens = strtolower(trim(
              $m->name . ' ' . ($m->code ?? '') . ' ' . ($m->capacity_note ?? '') . ' ' .
              $m->activeBatches->map(fn($b) => $b->batch_no . ' ' . ($b->product->item_name ?? ''))->implode(' ') . ' ' .
              $m->runningItems->map(fn($ri) => $ri->productLabel())->implode(' ')
          ));
        @endphp

        <div class="mb-card is-{{ $liveState }}"
             data-state="{{ $liveState }}"
             data-search="{{ $searchTokens }}">
          {{-- Card Header --}}
          <div class="mb-card-head">
            <div>
              <div class="mb-machine-name">
                {{ $m->name }}
                @if($m->code)
                  <span class="badge bg-dark ms-1" style="font-size:0.68rem;">{{ $m->code }}</span>
                @endif
              </div>
              <div class="small text-muted mt-1">
                @if($m->default_stage_code)
                  <span class="badge bg-light text-dark border me-1">Process: {{ $m->defaultStageName() }}</span>
                @endif
                @if($m->capacity_note)
                  <span><i class="bi bi-speedometer2 me-1"></i>{{ $m->capacity_note }}</span>
                @endif
              </div>
            </div>
            <span class="mb-status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
          </div>

          {{-- Card Body --}}
          <div class="mb-card-body">
            @if($activeCount > 0)
              @foreach($m->runningItems as $ri)
                <div class="mb-batch-item" style="background:#f0fdf4;border-color:#bbf7d0;">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                      <div class="fw-bold text-dark small"><i class="bi bi-gear-wide-connected text-success me-1"></i>{{ $ri->productLabel() }}</div>
                      <div class="text-muted" style="font-size:0.72rem;">
                        Running since {{ $ri->started_at ? $ri->started_at->format('d M, h:i A') : '' }}
                        @if($ri->remarks) &bull; {{ $ri->remarks }} @endif
                      </div>
                    </div>
                    <div class="d-flex gap-1">
                      <a href="{{ route('production.batch-routing.index') }}#machineOutputPanel"
                         class="btn btn-xs btn-success py-0 px-2 fw-semibold" style="font-size:0.72rem;"
                         title="Enter produced quantity in Batch Routing (WIP)">
                        <i class="bi bi-arrow-right-circle"></i> To WIP
                      </a>
                      <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-remove-running"
                              style="font-size:0.72rem;" data-id="{{ $ri->id }}" title="Stop / remove from machine">
                        <i class="bi bi-x-lg"></i>
                      </button>
                    </div>
                  </div>
                </div>
              @endforeach
              @foreach($m->activeBatches as $ab)
                @php
                  $varLabel = $ab->variant ? trim((string) ($ab->variant->size_label ?: $ab->variant->variant_name)) : '';
                  $pName = ($ab->product->item_name ?? 'Unknown') . ($varLabel !== '' ? ' (' . $varLabel . ')' : '');
                  $wipClean = rtrim(rtrim(number_format($ab->qty_wip, 3), '0'), '.');
                @endphp
                <div class="mb-batch-item">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                      <div class="fw-bold text-dark small">{{ $pName }}</div>
                      <div class="text-muted" style="font-size:0.75rem;">
                        <span class="font-monospace fw-bold text-dark">{{ $ab->batch_no }}</span>
                        @if($ab->productionEntry)
                          &bull; {{ $ab->productionEntry->entry_no }}
                        @endif
                      </div>
                    </div>
                    <div class="text-end">
                      <div class="fw-bold text-danger small">{{ $wipClean }} {{ $ab->unit }}</div>
                      <div class="text-muted" style="font-size:0.68rem;">{{ $ab->updated_at ? $ab->updated_at->diffForHumans() : '' }}</div>
                    </div>
                  </div>

                  <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-2">
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                      <span class="stage-pill" style="background:{{ $ab->stageColour() }};">
                        <i class="bi bi-circle-fill" style="font-size:0.42rem;"></i>
                        {{ $ab->stageLabel() }}
                      </span>
                      @if($ab->container)
                        <span class="badge bg-light text-dark border" style="font-size:0.68rem;">
                          <i class="bi bi-box2 me-1"></i>{{ $ab->container->name }}{{ $ab->container_qty ? ' ×' . $ab->container_qty : '' }}
                        </span>
                      @endif
                    </div>

                    <div class="d-flex gap-1">
                      <button type="button"
                              class="btn btn-xs btn-success py-0 px-2 fw-semibold btn-move-stage"
                              style="font-size:0.72rem;"
                              data-id="{{ $ab->id }}"
                              data-batch="{{ $ab->batch_no }}"
                              data-product="{{ $pName }}"
                              data-stage="{{ $ab->current_stage }}"
                              data-next-stage="{{ $ab->nextStage() ?? '' }}"
                              data-wip="{{ $ab->qty_wip }}"
                              data-unit="{{ $ab->unit }}"
                              data-container-id="{{ $ab->container_id }}"
                              data-container-qty="{{ $ab->container_qty }}"
                              data-machine-id="{{ $ab->machine_id }}"
                              data-warehouse-id="{{ $ab->warehouse_id }}">
                        <i class="bi bi-arrow-right-circle"></i> Move
                      </button>
                      <button type="button"
                              class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold btn-finish-machine"
                              style="font-size:0.72rem;"
                              data-id="{{ $ab->id }}"
                              data-batch="{{ $ab->batch_no }}"
                              data-machine="{{ $m->name }}"
                              data-stage="{{ $ab->stageLabel() }}"
                              title="Machine work done — free the machine, keep batch in same stage">
                        <i class="bi bi-check2-square"></i> Finish
                      </button>
                      <button type="button"
                              class="btn btn-xs btn-outline-secondary py-0 px-2 btn-mb-trace"
                              style="font-size:0.72rem;"
                              data-id="{{ $ab->id }}"
                              title="View Full Batch Timeline (All Machines)">
                        <i class="bi bi-clock-history"></i>
                      </button>
                    </div>
                  </div>
                </div>
              @endforeach
            @else
              <div class="mb-idle-box">
                @if($m->status === 'maintenance')
                  <i class="bi bi-wrench-adjustable fs-4 d-block mb-1 text-warning"></i>
                  Machine is under maintenance.
                @elseif($m->status === 'inactive')
                  <i class="bi bi-pause-circle fs-4 d-block mb-1 text-secondary"></i>
                  Machine is inactive.
                @else
                  <i class="bi bi-check2-circle fs-4 d-block mb-1 text-success"></i>
                  No active batch — Machine is free.
                  <div class="mt-2">
                    <button type="button"
                            class="btn btn-xs btn-outline-success fw-semibold btn-assign-batch"
                            data-machine-id="{{ $m->id }}"
                            data-machine-name="{{ $m->name }}"
                            data-default-stage="{{ $m->default_stage_code }}"
                            data-active-count="{{ $activeCount }}">
                      <i class="bi bi-plus-circle me-1"></i>Assign Product
                    </button>
                  </div>
                @endif
              </div>
            @endif

            @if($m->notes)
              <div class="small text-muted mt-2"><i class="bi bi-sticky me-1"></i>{{ $m->notes }}</div>
            @endif
          </div>

          {{-- Card Footer --}}
          <div class="mb-card-foot">
            <div>
              @if($m->status === 'active')
                <button type="button"
                        class="btn btn-sm btn-outline-success fw-semibold py-1 px-2 btn-assign-batch"
                        style="font-size:0.75rem;"
                        data-machine-id="{{ $m->id }}"
                        data-machine-name="{{ $m->name }}"
                        data-default-stage="{{ $m->default_stage_code }}"
                        data-active-count="{{ $activeCount }}">
                  <i class="bi bi-plus-circle me-1"></i>Assign Product
                </button>
              @endif
            </div>
            <div class="d-flex gap-1">
              <button type="button"
                      class="btn btn-sm btn-outline-secondary py-1 px-2 btn-machine-history"
                      style="font-size:0.75rem;"
                      data-id="{{ $m->id }}"
                      title="View This Machine's History Only">
                <i class="bi bi-clock-history"></i>
              </button>
              <button type="button"
                      class="btn btn-sm btn-outline-primary py-1 px-2 btn-edit-machine"
                      style="font-size:0.75rem;"
                      data-id="{{ $m->id }}"
                      data-name="{{ $m->name }}"
                      data-code="{{ $m->code }}"
                      data-stage="{{ $m->default_stage_code }}"
                      data-capacity="{{ $m->capacity_note }}"
                      data-status="{{ $m->status }}"
                      data-notes="{{ $m->notes }}"
                      title="Edit Machine">
                <i class="bi bi-pencil"></i>
              </button>
              <button type="button"
                      class="btn btn-sm btn-outline-danger py-1 px-2 btn-del-machine"
                      style="font-size:0.75rem;"
                      data-id="{{ $m->id }}"
                      title="Delete / Deactivate">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</div>

{{-- ══════════ MODAL 1: ADD / EDIT MACHINE ══════════ --}}
<div class="modal fade" id="machineFormModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold" id="mfTitle"><i class="bi bi-cpu me-2"></i>Add Machine</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="machineForm">
        @csrf
        <input type="hidden" id="mfId" value="">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label small fw-bold">Machine Name <span class="text-danger">*</span></label>
              <input type="text" name="name" id="mfName" class="form-control" placeholder="e.g. Fryer #1, Sev Extruder A" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-bold">Code</label>
              <input type="text" name="code" id="mfCode" class="form-control" placeholder="e.g. FRY-01">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Default Process / Stage</label>
              <select name="default_stage_code" id="mfStage" class="form-select">
                <option value="">-- Any Stage --</option>
                @foreach($wipStages as $st)
                  <option value="{{ $st->code }}">{{ $st->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Status</label>
              <select name="status" id="mfStatus" class="form-select">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label small fw-bold">Capacity / Line Note</label>
              <input type="text" name="capacity_note" id="mfCapacity" class="form-control" placeholder="e.g. 100 kg/hr, Hall B">
            </div>
            <div class="col-12">
              <label class="form-label small fw-bold">Notes</label>
              <input type="text" name="notes" id="mfNotes" class="form-control" placeholder="Optional machine notes...">
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light" style="border-radius:0 0 12px 12px;">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success fw-bold px-4" id="mfSubmitBtn">Save Machine</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- ══════════ MODAL 2: ASSIGN OWN PRODUCTION BATCH TO MACHINE ══════════ --}}
<div class="modal fade" id="assignBatchModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-box-arrow-in-right me-2"></i>Assign Product(s) to Machine</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="assignBatchForm">
        @csrf
        <input type="hidden" id="abMachineId">
        <div class="modal-body p-4">
          <div class="alert alert-light border py-2 mb-3">
            <div class="small text-muted">Target Machine</div>
            <div class="fw-bold text-dark fs-6" id="abMachineTitle">—</div>
          </div>

          <div id="abMultiNotice" class="alert alert-info py-2 small d-none">
            <i class="bi bi-info-circle-fill me-1"></i>
            <span id="abMultiNoticeText"></span>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Select Product(s) running on this machine <span class="text-danger">*</span></label>
            <select id="abProducts" class="form-select" multiple required style="width:100%;">
              @foreach($products as $p)
                @if($p->variants && $p->variants->count())
                  @foreach($p->variants as $v)
                    @php $vl = trim((string) ($v->size_label ?: $v->variant_name)); @endphp
                    <option value="{{ $p->id }}:{{ $v->id }}">{{ $p->item_name }}{{ $vl !== '' ? ' (' . $vl . ')' : '' }}</option>
                  @endforeach
                @else
                  <option value="{{ $p->id }}:">{{ $p->item_name }}</option>
                @endif
              @endforeach
            </select>
            <small class="text-muted">No batch or quantity needed now — enter the actual produced quantity later in <strong>Batch Routing (WIP)</strong>.</small>
          </div>

          <div>
            <label class="form-label small fw-bold">Remarks</label>
            <input type="text" name="remarks" id="abRemarks" class="form-control" placeholder="e.g. Loaded onto fryer line 1">
          </div>
        </div>
        <div class="modal-footer bg-light" style="border-radius:0 0 12px 12px;">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success fw-bold px-4" id="abSubmitBtn">Assign to Machine</button>
        </div>
      </form>
    </div>
  </div>
</div>

@include('admin_panel.production.partials.move_stage_modal', ['showContainerManage' => false, 'showMachineManage' => false])

{{-- ══════════ MODAL 4: MACHINE HISTORY ══════════ --}}
<div class="modal fade" id="machineHistoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:#0f172a;color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-clock-history me-2"></i>Machine Production History</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-3 p-md-4">
        <div id="mhHeader" class="p-3 bg-light border rounded mb-3"></div>

        <div class="row g-2 align-items-end mb-3">
          <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">From Date</label>
            <input type="date" id="mhDateFrom" class="form-control form-control-sm">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">To Date</label>
            <input type="date" id="mhDateTo" class="form-control form-control-sm">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">Product</label>
            <select id="mhProduct" class="form-select form-select-sm">
              <option value="">All Products</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">Status</label>
            <select id="mhStatus" class="form-select form-select-sm">
              <option value="">All</option>
              <option value="running">Running</option>
              <option value="transferred">Transferred</option>
              <option value="removed">Removed</option>
            </select>
          </div>
          <div class="col-md-3 d-flex gap-1 justify-content-end">
            <button type="button" class="btn btn-sm btn-primary fw-semibold" id="mhApplyBtn">
              <i class="bi bi-funnel me-1"></i>Apply
            </button>
            <button type="button" class="btn btn-sm btn-light border" id="mhResetBtn" title="Reset Filters">
              <i class="bi bi-arrow-counterclockwise"></i>
            </button>
            <button type="button" class="btn btn-sm btn-dark fw-semibold" id="mhPrintBtn">
              <i class="bi bi-printer me-1"></i>Print
            </button>
          </div>
        </div>

        <div id="mhSummary" class="row g-2 mb-3"></div>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Product</th>
                <th>Batch #</th>
                <th>Started</th>
                <th>Ended</th>
                <th>Duration</th>
                <th class="text-end">Qty Produced</th>
                <th>Status</th>
                <th>By</th>
                <th>Remarks</th>
              </tr>
            </thead>
            <tbody id="mhBody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ══════════ MODAL 5: BATCH TRACE TIMELINE ══════════ --}}
<div class="modal fade" id="mbTraceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
      <div class="modal-header" style="background:#0f172a;color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-clock-history me-2"></i>Batch Routing Timeline</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div id="mbTraceHeader" class="p-3 bg-light border rounded mb-3"></div>
        <div id="mbTraceTimeline" class="br-timeline"></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
  let activeFilter = 'all';

  function applyBoardFilters() {
    const q = ($('#machineBoardSearch').val() || '').trim().toLowerCase();
    $('#machinesCardsGrid .mb-card').each(function() {
      const card = $(this);
      const state = card.data('state');
      const tokens = String(card.data('search') || '');
      const matchesFilter = (activeFilter === 'all') || (state === activeFilter);
      const matchesQuery = !q || tokens.indexOf(q) !== -1;
      card.toggle(matchesFilter && matchesQuery);
    });
  }

  $('.mb-pill').on('click', function() {
    $('.mb-pill').removeClass('active');
    $(this).addClass('active');
    activeFilter = $(this).data('filter');
    applyBoardFilters();
  });

  $('#machineBoardSearch').on('input', applyBoardFilters);

  // Add Machine
  $('#btnOpenAddMachine').on('click', function() {
    $('#mfId').val('');
    $('#machineForm')[0].reset();
    $('#mfStatus').val('active');
    $('#mfTitle').html('<i class="bi bi-cpu me-2"></i>Add Machine');
    $('#mfSubmitBtn').text('Save Machine');
    new bootstrap.Modal(document.getElementById('machineFormModal')).show();
  });

  // Edit Machine
  $(document).on('click', '.btn-edit-machine', function() {
    const b = $(this);
    $('#mfId').val(b.data('id'));
    $('#mfName').val(b.data('name'));
    $('#mfCode').val(b.data('code') || '');
    $('#mfStage').val(b.data('stage') || '');
    $('#mfCapacity').val(b.data('capacity') || '');
    $('#mfStatus').val(b.data('status') || 'active');
    $('#mfNotes').val(b.data('notes') || '');
    $('#mfTitle').html('<i class="bi bi-pencil-square me-2"></i>Edit Machine');
    $('#mfSubmitBtn').text('Update Machine');
    new bootstrap.Modal(document.getElementById('machineFormModal')).show();
  });

  $('#machineForm').on('submit', function(e) {
    e.preventDefault();
    const editId = $('#mfId').val();
    const url = editId
      ? "{{ url('/production/machines') }}/" + editId
      : "{{ route('production.machines.store') }}";
    const method = editId ? 'PUT' : 'POST';
    $('#mfSubmitBtn').prop('disabled', true);

    $.ajax({
      url: url,
      type: method,
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Saved', text: res.message, timer: 1400, showConfirmButton: false })
            .then(() => location.reload());
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to save machine.', 'error');
      },
      complete: function() { $('#mfSubmitBtn').prop('disabled', false); }
    });
  });

  // Delete Machine
  $(document).on('click', '.btn-del-machine', function() {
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
          Swal.fire({ icon: 'success', title: 'Done', text: res.message, timer: 1400, showConfirmButton: false })
            .then(() => location.reload());
        }
      });
    });
  });

  // Assign Own Production Batch Modal
  $(document).on('click', '.btn-assign-batch', function() {
    const b = $(this);
    const count = parseInt(b.data('active-count'), 10) || 0;
    $('#abMachineId').val(b.data('machine-id'));
    $('#abMachineTitle').text(b.data('machine-name'));
    $('#abProducts').val(null).trigger('change');
    $('#abRemarks').val('');
    if (count > 0) {
      $('#abMultiNoticeText').text(`This machine currently has ${count} running item(s) — multiple products are allowed.`);
      $('#abMultiNotice').removeClass('d-none');
    } else {
      $('#abMultiNotice').addClass('d-none');
    }
    new bootstrap.Modal(document.getElementById('assignBatchModal')).show();
  });

  if ($.fn.select2) {
    $('#abProducts').select2({ dropdownParent: $('#assignBatchModal'), placeholder: 'Search & select product(s)...', width: '100%' });
  }

  $('#assignBatchForm').on('submit', function(e) {
    e.preventDefault();
    const machineId = $('#abMachineId').val();
    const selected = $('#abProducts').val() || [];
    if (!selected.length) {
      Swal.fire('Warning', 'Please select at least one product.', 'warning');
      return;
    }
    const payload = { _token: "{{ csrf_token() }}", remarks: $('#abRemarks').val(), items: [] };
    selected.forEach(v => {
      const parts = String(v).split(':');
      payload.items.push({ product_id: parts[0], variant_id: parts[1] || '' });
    });
    $('#abSubmitBtn').prop('disabled', true);
    $.ajax({
      url: "{{ url('/production/machines') }}/" + machineId + "/assign-products",
      type: 'POST',
      data: payload,
      success: function(res) {
        if (res.success) {
          Swal.fire({ icon: 'success', title: 'Assigned', text: res.message, timer: 1500, showConfirmButton: false })
            .then(() => location.reload());
        } else {
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to assign product.', 'error');
      },
      complete: function() { $('#abSubmitBtn').prop('disabled', false); }
    });
  });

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

  // Remove running product from machine (no output recorded)
  $(document).on('click', '.btn-remove-running', function() {
    const id = $(this).data('id');
    Swal.fire({
      title: 'Remove product from machine?',
      text: 'No quantity will be recorded. Use "To WIP" in Batch Routing to record produced quantity.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, remove'
    }).then((r) => {
      if (!r.isConfirmed) return;
      $.ajax({
        url: "{{ url('/production/machine-items') }}/" + id,
        type: 'DELETE',
        data: { _token: "{{ csrf_token() }}" },
        success: function(res) {
          Swal.fire({ icon: 'success', title: 'Removed', text: res.message, timer: 1200, showConfirmButton: false })
            .then(() => location.reload());
        },
        error: function(xhr) { Swal.fire('Error', xhr.responseJSON?.message || 'Failed.', 'error'); }
      });
    });
  });

@include('admin_panel.production.partials.move_stage_modal_script')

  // Machine History Modal
  let currentMhId = null;

  function mhEsc(val) {
    return String(val ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function mhCurrentFilters() {
    return {
      date_from: $('#mhDateFrom').val() || '',
      date_to: $('#mhDateTo').val() || '',
      product_id: $('#mhProduct').val() || '',
      status: $('#mhStatus').val() || ''
    };
  }

  function mhQueryString(filters) {
    const params = new URLSearchParams();
    Object.keys(filters || {}).forEach(k => {
      if (filters[k]) params.append(k, filters[k]);
    });
    const qs = params.toString();
    return qs ? '?' + qs : '';
  }

  function loadMachineHistory(id, filters) {
    $('#mhHeader').html('<div class="text-muted small">Loading...</div>');
    $('#mhSummary').html('');
    $('#mhBody').html('<tr><td colspan="9" class="text-center text-muted py-3">Loading...</td></tr>');

    $.get("{{ url('/production/machines') }}/" + id + "/history" + mhQueryString(filters), function(res) {
      if (!res.success) return;
      const m = res.machine;
      const t = res.totals || {};

      $('#mhHeader').html(`
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <div class="fw-bold fs-6">${mhEsc(m.name)} ${m.code ? '<span class="badge bg-dark ms-1">' + mhEsc(m.code) + '</span>' : ''}</div>
            <div class="small text-muted">Default Process: <strong>${mhEsc(m.default_stage || 'Any')}</strong> | Capacity: ${mhEsc(m.capacity_note || '—')}</div>
          </div>
          <span class="badge bg-secondary text-uppercase">${mhEsc(m.status)}</span>
        </div>
      `);

      // Keep product filter options fresh for this machine without losing selection
      const selectedProduct = String($('#mhProduct').val() || '');
      let opts = '<option value="">All Products</option>';
      (res.products || []).forEach(p => {
        opts += `<option value="${mhEsc(p.id)}">${mhEsc(p.name)}</option>`;
      });
      $('#mhProduct').html(opts);
      if (selectedProduct) $('#mhProduct').val(selectedProduct);

      const totalQtyTxt = Number(t.total_qty || 0).toLocaleString(undefined, { maximumFractionDigits: 3 });
      $('#mhSummary').html(`
        <div class="col-6 col-md-3">
          <div class="border rounded p-2 px-3 bg-light h-100">
            <div class="text-muted small fw-semibold">Total Runs</div>
            <div class="fw-bold fs-5">${t.total_runs ?? 0}</div>
            <div class="small text-success">Ongoing: ${t.ongoing_count ?? 0}</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="border rounded p-2 px-3 bg-light h-100">
            <div class="text-muted small fw-semibold">Total Machine Time</div>
            <div class="fw-bold fs-5">${mhEsc(t.total_duration || '0s')}</div>
            <div class="small text-muted">Sum of all runs</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="border rounded p-2 px-3 bg-light h-100">
            <div class="text-muted small fw-semibold">Total Qty Produced</div>
            <div class="fw-bold fs-5">${totalQtyTxt}</div>
            <div class="small text-muted">Transferred output</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="border rounded p-2 px-3 bg-light h-100">
            <div class="text-muted small fw-semibold">Entries</div>
            <div class="fw-bold fs-5">${(res.rows || []).length}</div>
            <div class="small text-muted">${t.legacy_entries ? t.legacy_entries + ' legacy log entry(s)' : 'All run records'}</div>
          </div>
        </div>
      `);

      let rows = '';
      if (!res.rows || !res.rows.length) {
        rows = '<tr><td colspan="9" class="text-center text-muted py-3">No production history recorded on this machine for the selected filters.</td></tr>';
      } else {
        res.rows.forEach(l => {
          let badgeCls = 'bg-secondary';
          if (l.status === 'running') badgeCls = 'bg-success';
          else if (l.status === 'transferred') badgeCls = 'bg-primary';
          else if (l.status === 'removed') badgeCls = 'bg-danger';
          else if (l.status === 'legacy') badgeCls = 'bg-secondary';

          const endedCell = l.is_live
            ? '<span class="badge bg-success">Running</span>'
            : (l.ended_at ? `<span class="small">${mhEsc(l.ended_at)}</span>` : '<span class="text-muted">—</span>');

          const durationCell = l.duration
            ? `<span class="small fw-semibold">${mhEsc(l.duration)}${l.is_live ? ' <span class="text-success">(ongoing)</span>' : ''}</span>`
            : '<span class="text-muted">—</span>';

          const qtyTxt = Number(l.qty_produced || 0).toLocaleString(undefined, { maximumFractionDigits: 3 });
          const byTxt = mhEsc(l.started_by) + (l.ended_by ? ` <span class="text-muted">→ ${mhEsc(l.ended_by)}</span>` : '');
          const stageTxt = (l.source === 'legacy' && l.from_stage)
            ? `<div class="small text-muted">Stage: ${mhEsc(l.from_stage)} &rarr; ${mhEsc(l.to_stage)}</div>`
            : '';

          rows += `
            <tr>
              <td class="small fw-semibold">${mhEsc(l.product)}</td>
              <td class="fw-bold font-monospace small">${mhEsc(l.batch_no)}</td>
              <td class="small text-muted">${mhEsc(l.started_at)}</td>
              <td>${endedCell}</td>
              <td>${durationCell}</td>
              <td class="small fw-semibold text-end">${qtyTxt} ${mhEsc(l.unit || '')}</td>
              <td class="small"><span class="badge ${badgeCls}">${mhEsc(l.status_label || l.status)}</span></td>
              <td class="small text-muted">${byTxt}</td>
              <td class="small">
                ${l.remarks ? `<div class="text-muted" style="font-size:0.72rem;">${mhEsc(l.remarks)}</div>` : ''}
                ${stageTxt}
                ${(!l.remarks && !stageTxt) ? '<span class="text-muted">—</span>' : ''}
              </td>
            </tr>
          `;
        });
      }
      $('#mhBody').html(rows);
    }).fail(function(xhr) {
      $('#mhBody').html('<tr><td colspan="9" class="text-center text-danger py-3">Failed to load machine history.</td></tr>');
    });
  }

  $(document).on('click', '.btn-machine-history', function() {
    currentMhId = $(this).data('id');
    $('#mhDateFrom').val('');
    $('#mhDateTo').val('');
    $('#mhProduct').val('');
    $('#mhStatus').val('');
    new bootstrap.Modal(document.getElementById('machineHistoryModal')).show();
    loadMachineHistory(currentMhId, mhCurrentFilters());
  });

  $('#mhApplyBtn').on('click', function() {
    if (!currentMhId) return;
    loadMachineHistory(currentMhId, mhCurrentFilters());
  });

  $('#mhProduct, #mhStatus').on('change', function() {
    if (!currentMhId) return;
    loadMachineHistory(currentMhId, mhCurrentFilters());
  });

  $('#mhResetBtn').on('click', function() {
    $('#mhDateFrom').val('');
    $('#mhDateTo').val('');
    $('#mhProduct').val('');
    $('#mhStatus').val('');
    if (currentMhId) loadMachineHistory(currentMhId, mhCurrentFilters());
  });

  $('#mhPrintBtn').on('click', function() {
    if (!currentMhId) return;
    const url = "{{ url('/production/machines') }}/" + currentMhId + "/history/print" + mhQueryString(mhCurrentFilters());
    window.open(url, '_blank');
  });

  // Batch Trace Modal
  $(document).on('click', '.btn-mb-trace', function() {
    const id = $(this).data('id');
    $('#mbTraceHeader').html('<div class="text-muted">Loading...</div>');
    $('#mbTraceTimeline').html('');
    new bootstrap.Modal(document.getElementById('mbTraceModal')).show();

    $.get("{{ url('/production/batch-routing') }}/" + id + "/history", function(res) {
      if (!res.success) return;
      const b = res.batch;
      $('#mbTraceHeader').html(`
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <div>
            <div class="fw-bold fs-6">${b.batch_no} — ${b.product}</div>
            <div class="small text-muted">Produced On: <strong>${b.produced_at || b.produced_date}</strong> | Stage: <strong>${b.current_stage}</strong> | Machine: <strong>${b.machine}</strong></div>
          </div>
          <div class="text-end small">
            <div>Total: <strong>${b.qty_total} ${b.unit}</strong></div>
            <div>WIP: <strong class="text-danger">${b.qty_wip}</strong> | Warehouse: <strong class="text-success">${b.qty_warehouse}</strong></div>
          </div>
        </div>
      `);

      let html = '';
      if (!res.logs.length) {
        html = '<div class="text-muted small">No logs recorded yet.</div>';
      } else {
        res.logs.forEach(l => {
          html += `
            <div class="br-tl-item">
              <div class="br-tl-dot"></div>
              <div class="d-flex justify-content-between flex-wrap">
                <div class="fw-bold text-dark">${l.from_stage} &rarr; ${l.to_stage}</div>
                <small class="text-muted">${l.moved_at}</small>
              </div>
              <div class="small text-secondary mt-1">
                Qty: <strong>${l.qty_moved} ${l.unit || ''}</strong>
                &bull; Machine: <strong>${l.machine || '—'}</strong>
                &bull; Container: <strong>${l.container}</strong>
                &bull; By: ${l.moved_by}
              </div>
              ${l.remarks ? `<div class="small text-muted fst-italic mt-1">"${l.remarks}"</div>` : ''}
            </div>
          `;
        });
      }
      $('#mbTraceTimeline').html(html);
    });
  });
});
</script>
@endsection
