@php
  $showContainerManage = $showContainerManage ?? false;
  $showMachineManage = $showMachineManage ?? false;
@endphp

{{-- ══════════ SHARED MODAL: MOVE / TRANSITION STAGE ══════════ --}}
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
              <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Target Stage <span class="text-danger">*</span></label>
              <select name="to_stage" id="trToStage" class="form-select" required>
                @foreach($stageStats as $st)
                  <option value="{{ $st['code'] }}" data-final="{{ $st['final'] ? '1' : '0' }}">{{ $st['name'] }}{{ $st['final'] ? ' (Adds to Finished Stock)' : '' }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Quantity to Move (<span id="trUnitLabel">Unit</span>) <span class="text-danger">*</span></label>
              <input type="number" step="0.001" min="0.001" name="qty_moved" id="trQtyMoved" class="form-control" required>
              <small class="text-muted" id="trSplitHint">Enter less than remaining WIP to split a partial batch.</small>
            </div>

            <div class="col-md-4">
              <label class="form-label mb-1 fw-bold text-secondary d-flex justify-content-between align-items-center" style="font-size:0.73rem;">
                <span>Container</span>
                @if($showContainerManage)
                  <a href="javascript:void(0)" class="text-success fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#containersModal">+ Manage</a>
                @endif
              </label>
              <select name="container_id" id="trContainerId" class="form-select container-dropdown">
                <option value="">-- None / Unchanged --</option>
                @foreach($activeContainers as $c)
                  <option value="{{ $c->id }}">{{ $c->name }}{{ $c->capacity_note ? ' (' . $c->capacity_note . ')' : '' }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Ctn Count</label>
              <input type="number" min="1" name="container_qty" id="trContainerQty" class="form-control" placeholder="e.g. 2">
            </div>

            <div class="col-md-3">
              <label class="form-label mb-1 fw-bold text-secondary d-flex justify-content-between align-items-center" style="font-size:0.73rem;">
                <span>Machine</span>
                @if($showMachineManage)
                  <a href="javascript:void(0)" class="text-success fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#machinesModal">+ Manage</a>
                @endif
              </label>
              <select name="machine_id" id="trMachineId" class="form-select machine-dropdown">
                <option value="">-- Auto (free machine on stage change) --</option>
                <option value="none">-- Clear / No Machine --</option>
                @foreach($activeMachines as $am)
                  <option value="{{ $am->id }}">{{ $am->name }}{{ $am->code ? ' [' . $am->code . ']' : '' }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Target Warehouse</label>
              <select name="warehouse_id" id="trWarehouseId" class="form-select">
                <option value="">Branch / Default</option>
                @foreach($warehouses as $w)
                  <option value="{{ $w->id }}">{{ $w->warehouse_name }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12">
              <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Remarks / Operator Notes</label>
              <input type="text" name="remarks" id="trRemarks" class="form-control" placeholder="e.g. Shifted from Drum to Finishing line 2">
            </div>

            <div class="col-12">
              <div id="trPacketBox" class="p-3 rounded border" style="background:#f8fafc;">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                  <div class="fw-bold small text-dark"><i class="bi bi-tags-fill me-1 text-success"></i> Packet / Bag Stickers</div>
                  <div class="d-flex align-items-center gap-2">
                    <span id="trPacketSummary" class="badge bg-secondary"></span>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="trAddPacketRowBtn">+ Add Row</button>
                  </div>
                </div>

                <div class="table-responsive bg-white rounded border">
                  <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th style="width:28%;">Bags / Containers</th>
                        <th style="width:36%;">Qty per Bag (<span class="tr-unit-text">Unit</span>)</th>
                        <th style="width:26%;">Subtotal</th>
                        <th style="width:10%;" class="text-end"></th>
                      </tr>
                    </thead>
                    <tbody id="trPacketRows"></tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="col-12">
              <div class="p-3 rounded border" style="background:#f8fafc;">
                <div class="fw-bold small text-dark mb-2"><i class="bi bi-cash-coin me-1 text-success"></i> Stage Costing (Optional — Finishing / Packing Charges)</div>
                <div class="row g-2">
                  <div class="col-md-4">
                    <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Cost Type</label>
                    <select name="cost_type" id="trCostType" class="form-select form-select-sm">
                      <option value="finishing">Finishing Cost</option>
                      <option value="packing">Packing Cost</option>
                      <option value="other">Other Routing Cost</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Amount (Rs)</label>
                    <input type="number" step="0.01" min="0" name="stage_cost" id="trStageCost" class="form-control form-control-sm" placeholder="0.00">
                  </div>
                  <div class="col-md-5">
                    <label class="form-label mb-1 fw-bold text-secondary" style="font-size:0.73rem;">Cost Note</label>
                    <input type="text" name="cost_notes" id="trCostNotes" class="form-control form-control-sm" placeholder="e.g. Packing labour / wrappers">
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div id="trWarehouseNotice" class="alert alert-success mt-3 mb-0 py-2 small d-none">
            <i class="bi bi-info-circle-fill me-1"></i>
            Moving to <strong>Warehouse</strong> will automatically add this quantity to your Finished Goods Stock (and mark the machine Idle if full WIP is moved).
          </div>
        </div>
        <div class="modal-footer bg-light d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-radius:0 0 12px 12px;">
          <div>
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" id="trPrintSlip" checked>
              <label class="form-check-label fw-semibold small text-dark" for="trPrintSlip">
                <i class="bi bi-printer me-1"></i>Print Container Token / Slip
              </label>
            </div>
            <div class="small text-muted" id="trPrintSlipHint">Will print 1 transfer token to attach to container</div>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success fw-bold px-4" id="trSubmitBtn">
              <i class="bi bi-check2-circle me-1"></i> Confirm Move
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
