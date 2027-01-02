@extends('admin_panel.layout.app')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

:root {
  --pc-green: #0e8349;
  --pc-green-hover: #0b6b3b;
  --pc-bg: #f8fafc;
  --pc-card-bg: #ffffff;
  --pc-border: #e2e8f0;
  --pc-text-dark: #0f172a;
  --pc-text-muted: #64748b;
  --pc-font: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.pc-container * {
  font-family: var(--pc-font);
  box-sizing: border-box;
}

.pc-container {
  background-color: var(--pc-bg);
  min-height: 100vh;
  padding: 1.25rem;
  overflow-x: hidden !important;
}

/* ══════════ TOP HEADER BAR ══════════ */
.pc-header-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #ffffff;
  border: 1px solid var(--pc-border);
  border-radius: 8px;
  padding: 0.85rem 1.25rem;
  margin-bottom: 1rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.03);
}

.pc-header-title {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
}

.pc-header-title h2 {
  font-size: 1.3rem;
  font-weight: 800;
  color: var(--pc-text-dark);
  margin: 0;
}

.pc-header-title .pc-icon {
  font-size: 1.4rem;
  color: var(--pc-green);
  line-height: 1;
}

.pc-badge-pill {
  background: #e0e7ff;
  color: #4338ca;
  font-size: 0.72rem;
  font-weight: 700;
  border-radius: 12px;
  padding: 3px 10px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  display: inline-block;
}

.pc-btn-back {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #475569;
  font-weight: 600;
  font-size: 0.85rem;
  padding: 0.45rem 1rem;
  border-radius: 6px;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  transition: all 0.2s ease;
}

.pc-btn-back:hover {
  background: #f1f5f9;
  color: #0f172a;
}

/* ══════════ CARDS ══════════ */
.pc-card {
  background: var(--pc-card-bg);
  border: 1px solid var(--pc-border);
  border-radius: 8px;
  padding: 1.25rem;
  margin-bottom: 1rem;
  box-shadow: 0 1px 2px rgba(0,0,0,0.02);
}

.pc-card-header {
  font-size: 0.98rem;
  font-weight: 700;
  color: var(--pc-text-dark);
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 0.75rem;
  margin-bottom: 1.1rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.pc-card-header i {
  color: var(--pc-green);
  font-size: 1.15rem;
  margin-right: 0.4rem;
}

.pc-label {
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
  margin-bottom: 0.4rem;
  display: block;
}

.pc-input, .pc-select {
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  padding: 0.55rem 0.75rem;
  font-size: 0.88rem;
  color: #0f172a;
  background-color: #ffffff;
  width: 100%;
  transition: border-color 0.2s;
}

.pc-input:focus, .pc-select:focus {
  border-color: var(--pc-green);
  outline: none;
  box-shadow: 0 0 0 3px rgba(14, 131, 73, 0.12);
}

.pc-input[readonly] {
  background-color: #f1f5f9;
  color: #475569;
  font-weight: 600;
}

/* ══════════ TABLE STYLING ══════════ */
.pc-table {
  width: 100%;
  border-collapse: collapse;
  border: 1px solid #e2e8f0;
}

.pc-table th {
  background-color: #ebf5f0 !important;
  color: #1e293b;
  font-size: 0.82rem;
  font-weight: 700;
  padding: 0.75rem 0.85rem;
  border-bottom: 1px solid #cbd5e1;
  border-right: 1px solid #e2e8f0;
  text-align: center;
}

.pc-table td {
  padding: 0.65rem 0.85rem;
  border-bottom: 1px solid #e2e8f0;
  border-right: 1px solid #e2e8f0;
  font-size: 0.88rem;
  color: #0f172a;
  vertical-align: middle;
}

.pc-table td:last-child, .pc-table th:last-child {
  border-right: none;
}

/* Select2 overrides for table */
.pc-container .select2-container--default .select2-selection--single {
  border: 1px solid #cbd5e1 !important;
  border-radius: 6px !important;
  height: 36px !important;
  padding: 3px 6px !important;
}

.pc-container .select2-container--default .select2-selection--single .select2-selection__rendered {
  color: #0f172a !important;
  font-size: 0.85rem !important;
  font-weight: 600 !important;
  line-height: 28px !important;
}

.pc-container .select2-container--default .select2-selection--single .select2-selection__arrow {
  height: 34px !important;
}

/* MOBILE RESPONSIVE */
.mobile-lbl { display: none; }

@media (max-width: 767.98px) {
  .pc-container {
    padding: 0.6rem 0.4rem !important;
  }

  .pc-header-bar {
    flex-direction: column !important;
    align-items: flex-start !important;
    gap: 0.75rem !important;
  }

  .pc-table, .pc-table tbody, .pc-table tr, .pc-table td {
    display: block !important;
    width: 100% !important;
  }

  .pc-table thead { display: none !important; }

  .pc-table tbody tr {
    background: #ffffff !important;
    border: 1px solid var(--pc-border) !important;
    border-radius: 8px !important;
    padding: 0.85rem !important;
    margin-bottom: 0.85rem !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04) !important;
    position: relative !important;
  }

  .pc-table td {
    padding: 0.35rem 0 !important;
    border: none !important;
    text-align: left !important;
  }

  .mobile-lbl {
    display: block !important;
    font-size: 0.72rem !important;
    font-weight: 700 !important;
    color: #64748b !important;
    margin-bottom: 0.2rem !important;
    text-transform: uppercase !important;
  }
}
</style>

<div class="pc-container">

  {{-- ══════════ TOP HEADER BAR ══════════ --}}
  <div class="pc-header-bar">
    <div class="pc-header-title">
      <i class="bi bi-gear-wide-connected pc-icon"></i>
      <h2>Own Production Entry</h2>
      <span class="pc-badge-pill">New Batch Form</span>
    </div>

    <a href="{{ route('production.index') }}" class="pc-btn-back">
      <i class="bi bi-arrow-left"></i> Back to Batches
    </a>
  </div>

  <form action="{{ route('production.store') }}" method="POST">
    @csrf

    {{-- FLASH MESSAGES --}}
    @if(session()->has('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" style="border:none;border-radius:10px;">
      <strong><i class="bi bi-check-circle me-1"></i>Success!</strong> {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session()->has('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" style="border:none;border-radius:10px;">
      <strong><i class="bi bi-exclamation-triangle me-1"></i>Error!</strong> {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show mb-3" style="border:none;border-radius:10px;">
      <strong><i class="bi bi-exclamation-triangle me-1"></i>Error!</strong>
      <ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{$error}}</li>@endforeach</ul>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if($departments->isEmpty())
    <div class="alert alert-warning mb-3" style="border:none;border-radius:10px;">
      <strong><i class="bi bi-exclamation-triangle me-1"></i>No department found.</strong>
      Production happens in a department, so create a department first. Without it you cannot save a batch.
    </div>
    @endif

    {{-- ══════════ MAIN CARD: BATCH DETAILS ══════════ --}}
    <div class="pc-card">
      <div class="pc-card-header">
        <div><i class="bi bi-clipboard-data"></i> Production Batch Details</div>
      </div>

      <div class="row g-3">
        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label"><i class="bi bi-calendar-event me-1 text-success"></i> Production Date</label>
          <input type="date" name="production_date" value="{{ date('Y-m-d') }}" class="pc-input" required>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label"><i class="bi bi-diagram-3 me-1 text-success"></i> Production Department</label>
          <select name="department_id" id="productionDepartment" class="pc-select" required>
            <option value="">-- Select Department --</option>
            @foreach($departments as $department)
              <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>
                {{ $department->name }} ({{ $department->typeLabel() }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label"><i class="bi bi-hash me-1 text-success"></i> Batch / Entry #</label>
          <input type="text" name="entry_no" value="PROD-{{ date('Ymd-His') }}" class="pc-input" readonly>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label"><i class="bi bi-card-text me-1 text-success"></i> Notes</label>
          <input type="text" name="notes" class="pc-input" placeholder="Optional notes for batch...">
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label"><i class="bi bi-diagram-3 me-1 text-success"></i> First Department</label>
          <select name="initial_department_id" id="initialDepartmentSelect" class="pc-select">
            <option value="">Same as production department / auto</option>
            @foreach($departments as $department)
              <option value="{{ $department->id }}" {{ old('initial_department_id') == $department->id ? 'selected' : '' }}>
                {{ $department->name }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label"><i class="bi bi-layers me-1 text-success"></i> Routing Stage</label>
          <input type="text" class="pc-input" value="Department type se auto" readonly>
          <small class="text-muted d-block mt-1">Production / Packing / Finishing stage department create karte waqt set hota hai.</small>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label d-flex justify-content-between align-items-center">
            <span><i class="bi bi-box2 me-1 text-success"></i> Container (Optional)</span>
            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:0.72rem;font-weight:700;border-radius:6px;" data-bs-toggle="modal" data-bs-target="#quickContainerModal">
              <i class="bi bi-plus-lg"></i> New Container
            </button>
          </label>
          <select name="container_id" id="createContainerSelect" class="pc-select">
            <option value="">-- Select Container --</option>
            @foreach($containers ?? [] as $c)
              <option value="{{ $c->id }}">{{ $c->name }}{{ $c->capacity_note ? ' (' . $c->capacity_note . ')' : '' }}</option>
            @endforeach
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label class="pc-label"><i class="bi bi-123 me-1 text-success"></i> Container Count</label>
          <input type="number" name="container_qty" class="pc-input" min="1" placeholder="e.g. 3">
        </div>
      </div>
    </div>

    {{-- ══════════ MULTIPLE RECIPES SECTION ══════════ --}}
    <div class="pc-card">
      <div class="pc-card-header">
        <div><i class="bi bi-journal-text"></i> Recipes (Multiple Batches)</div>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" id="totalRecipesWeightBadge">Total: 0 KG</span>
      </div>

      <div class="table-responsive">
        <table class="pc-table" id="recipesTable">
          <thead>
            <tr>
              <th class="text-start" style="width:30%;">
                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                  <span>Recipe Name</span>
                  <button type="button" class="btn btn-sm btn-warning fw-bold py-1 px-2" style="font-size:0.74rem;" data-bs-toggle="modal" data-bs-target="#leftoverBatchesModal">
                    <i class="bi bi-archive me-1"></i> Leftover Batches
                    (<span id="leftoverBtnTotal">{{ rtrim(rtrim(number_format($availableLeftoverKg ?? 0, 3), '0'), '.') ?: '0' }}</span> KG)
                  </button>
                </div>
                <div id="selectedLeftoverSummary" class="small text-warning-emphasis fw-semibold mt-1" style="display:none;"></div>
                <div id="selectedLeftoverInputs"></div>
              </th>
              <th style="width:11%;">Batches</th>
              <th class="text-start" style="width:24%;">Leftover (Brand / Batch)</th>
              <th style="width:13%;">Use Leftover (KG)</th>
              <th style="width:15%;">Total Weight (KG)</th>
              <th style="width:7%;">Action</th>
            </tr>
          </thead>
          <tbody id="recipesBody">
            <tr class="recipe-entry-row">
              <td>
                <span class="mobile-lbl">Recipe Name</span>
                <select name="recipe_id[]" class="pc-select recipe-row-select">
                  <option value="">-- Select Recipe --</option>
                  @foreach($recipes ?? [] as $rcp)
                    <option value="{{ $rcp->id }}" data-weight="{{ (float)$rcp->batch_weight_kg }}">
                      {{ $rcp->name }} ({{ rtrim(rtrim(number_format($rcp->batch_weight_kg, 3), '0'), '.') }} KG / Batch)
                    </option>
                  @endforeach
                </select>
              </td>
              <td>
                <span class="mobile-lbl">Batches</span>
                <input type="number" name="batch_count[]" step="any" min="0.001" value="1" class="pc-input fw-bold text-center recipe-batch-input" placeholder="1">
              </td>
              <td>
                <span class="mobile-lbl">Leftover (Brand / Batch)</span>
                <select name="row_leftover_id[]" class="pc-select recipe-leftover-select">
                  <option value="">-- No Leftover --</option>
                  @foreach($availableLeftovers ?? [] as $lo)
                    @php
                      $remKg = $lo->remainingQty();
                      $remFmt = rtrim(rtrim(number_format($remKg, 3), '0'), '.');
                      $pName = $lo->product?->item_name ?? 'Leftover';
                      $vName = $lo->variant ? ' (' . ($lo->variant->size_label ?: $lo->variant->variant_name) . ')' : '';
                      $unitStr = $lo->unit ?: 'KG';
                      $deptStr = $lo->department ? ' | ' . $lo->department->name : '';
                    @endphp
                    <option value="{{ $lo->id }}"
                            data-max="{{ $remKg }}"
                            data-unit="{{ $unitStr }}"
                            data-no="{{ $lo->leftover_no }}">
                      {{ $pName }}{{ $vName }} — {{ $lo->leftover_no }} ({{ $remFmt }} {{ $unitStr }}){{ $deptStr }}
                    </option>
                  @endforeach
                </select>
                <div class="small text-muted mt-1 row-leftover-rem" style="font-size:0.72rem;"></div>
              </td>
              <td>
                <span class="mobile-lbl">Use Leftover (KG)</span>
                <input type="number" step="any" min="0" name="row_leftover_qty[]" class="pc-input fw-bold text-center recipe-leftover-qty" placeholder="0" disabled>
                <div class="text-danger fw-semibold mt-1 row-leftover-error d-none" style="font-size:0.72rem;"></div>
              </td>
              <td class="text-center fw-bold text-success recipe-row-weight">0 KG</td>
              <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm remove-recipe-row" style="background:#ef4444; border:none; border-radius:6px; width:30px; height:30px;" title="Remove recipe">
                  <i class="bi bi-trash-fill text-white"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="mt-3">
        <button type="button" class="btn btn-outline-success btn-sm fw-bold px-3 py-2" id="addRecipeRowBtn" style="border-radius:6px;">
          <i class="bi bi-plus-lg me-1"></i> Add Another Recipe
        </button>
      </div>
    </div>

    {{-- ══════════ OUTPUT MODE: TRANSFER STOCK / SELF PACKING ══════════ --}}
    <div class="pc-card">
      <div class="pc-card-header flex-wrap gap-2">
        <div><i class="bi bi-arrow-left-right"></i> Batch Action (Transfer Stock / Self Packing)</div>
        @if(($availableLeftoverKg ?? 0) > 0)
          <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-2" style="font-size:0.82rem;">
            <i class="bi bi-archive me-1"></i> Previous Leftover Remaining:
            <strong>{{ rtrim(rtrim(number_format($availableLeftoverKg, 3), '0'), '.') }} KG</strong>
          </span>
        @else
          <span class="badge bg-light text-muted border px-3 py-2" style="font-size:0.82rem;">
            <i class="bi bi-archive me-1"></i> Previous Leftover Remaining: 0 KG
          </span>
        @endif
      </div>

      <div class="d-flex flex-wrap gap-3 mb-3">
        <div class="form-check form-check-inline px-3 py-2 border rounded-3 bg-light">
          <input class="form-check-input" type="radio" name="batch_action_mode" id="modeTransfer" value="transfer" checked>
          <label class="form-check-label fw-bold text-success" for="modeTransfer">
            <i class="bi bi-arrow-left-right me-1"></i> Transfer Stock (Department to Department)
          </label>
        </div>
        <div class="form-check form-check-inline px-3 py-2 border rounded-3 bg-light">
          <input class="form-check-input" type="radio" name="batch_action_mode" id="modeSelfPacking" value="self_packing">
          <label class="form-check-label fw-bold text-primary" for="modeSelfPacking">
            <i class="bi bi-box-seam-fill me-1"></i> Self Packing (Brand, Bags, Damage &amp; Leftover)
          </label>
        </div>
      </div>

      {{-- Transfer Stock Box --}}
      <div id="transferStockBox">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="pc-label"><i class="bi bi-building me-1 text-success"></i> Transfer To Department</label>
            <select name="transfer_department_id" class="pc-select">
              <option value="">-- Select Target Department --</option>
              @foreach($departments as $department)
                <option value="{{ $department->id }}">{{ $department->name }} ({{ $department->typeLabel() }})</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      {{-- Self Packing Box (Multiple Brands + Recipe Selection) --}}
      <div id="selfPackingBox" style="display:none;">
        <div class="table-responsive mb-2">
          <table class="pc-table" id="selfPackingTable">
            <thead>
              <tr>
                <th class="text-start" style="width:24%;">Select Brand</th>
                <th class="text-start" style="width:26%;">Select Recipe (From Above)</th>
                <th style="width:12%;">1 Bag (KG)</th>
                <th style="width:12%;">Bags Ready</th>
                <th style="width:12%;">Damage (KG)</th>
                <th style="width:10%;">Packed</th>
                <th style="width:44px;">Action</th>
              </tr>
            </thead>
            <tbody id="selfPackingBody">
              <tr class="sp-entry-row">
                <td>
                  <select name="sp_brand_id[]" class="pc-select sp-brand-select">
                    <option value="">-- Select Brand --</option>
                    @foreach($brands ?? [] as $br)
                      <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                  </select>
                </td>
                <td>
                  <select name="sp_recipe_ref[]" class="pc-select sp-recipe-select">
                    <option value="all">All Recipes Combined</option>
                  </select>
                </td>
                <td>
                  <input type="number" step="any" min="0.001" name="sp_bag_weight_kg[]" class="pc-input sp-bag-weight fw-bold text-center" placeholder="e.g. 1">
                </td>
                <td>
                  <input type="number" step="1" min="0" name="sp_bags_count[]" class="pc-input sp-bags-count fw-bold text-center" placeholder="e.g. 45">
                </td>
                <td>
                  <input type="number" step="any" min="0" name="sp_damage_qty[]" class="pc-input sp-damage-qty fw-bold text-danger text-center" value="0" placeholder="0">
                </td>
                <td class="text-center fw-bold text-success sp-row-packed">0 KG</td>
                <td class="text-center">
                  <button type="button" class="btn btn-danger btn-sm remove-sp-row" style="background:#ef4444;border:none;border-radius:6px;width:30px;height:30px;" title="Remove row">
                    <i class="bi bi-trash-fill text-white"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mt-2">
          <button type="button" class="btn btn-outline-primary btn-sm fw-bold px-3 py-2" id="addSpRowBtn" style="border-radius:6px;">
            <i class="bi bi-plus-lg me-1"></i> Add Another Brand Packing
          </button>

          <div class="p-2 px-3 rounded-3" style="background:#f8fafc; border:1px solid #cbd5e1; font-size:0.84rem; min-width:270px;">
            <div class="d-flex justify-content-between gap-3"><span class="text-muted">Total Available:</span><strong class="text-dark" id="cSpAvailable">0 KG</strong></div>
            <div class="d-flex justify-content-between gap-3"><span class="text-muted">Total Packed:</span><strong class="text-success" id="cSpPacked">0 KG</strong></div>
            <div class="d-flex justify-content-between gap-3"><span class="text-muted">Total Damage:</span><strong class="text-danger" id="cSpDamage">0 KG</strong></div>
            <div class="d-flex justify-content-between gap-3 border-top pt-1 mt-1"><span class="fw-bold">Remaining (Leftover):</span><strong class="text-primary" id="cSpRemaining">0 KG</strong></div>
          </div>
        </div>
        <div id="spPerRecipeBreakdown" class="mt-2 d-flex flex-wrap gap-2"></div>
      </div>
    </div>

    {{-- ══════════ RAW MATERIALS CONSUMED ══════════ --}}
    <div class="pc-card">
      <div class="pc-card-header">
        <div><i class="bi bi-box-seam"></i> Raw Materials Consumed</div>
      </div>

      <div class="table-responsive">
        <table class="pc-table">
          <thead>
            <tr>
              <th class="text-start" style="width:65%;">Raw Material</th>
              <th style="width:30%;">Qty Used</th>
              <th style="width:50px;">Action</th>
            </tr>
          </thead>
          <tbody id="rmUsageBody">
            <tr class="rm-row manual-rm-row" id="rmManualTemplate" style="display:none;">
              <td>
                <span class="mobile-lbl">Raw Material / Product Ingredient</span>
                <input type="hidden" name="rm_type[]" class="rm-type" value="rm">
                <input type="hidden" name="rm_factor[]" class="rm-factor" value="1">
                <input type="hidden" name="rm_cost[]" class="rm-cost" value="0">
                <select name="rm_id[]" class="pc-select" style="width:100%;">
                  <option value="">Select Ingredient / Raw Material...</option>
                  <optgroup label="Raw Materials">
                    @foreach($rawMaterials as $rm)
                    <option value="{{ $rm->id }}" data-type="rm" data-stock="{{ $rm->currentStock() }}" data-cost="{{ $rm->lastPurchaseCost() }}" data-factor="{{ $rm->conversion_factor ?? 1 }}">
                      [Raw Material] {{ $rm->urdu_name ?: ('RM #' . $rm->id) }} (Purchase: {{ $rm->unit }}, Recipe: {{ $rm->consumption_unit ?? $rm->unit }}) [Stock: {{ $rm->currentStock() }}]
                    </option>
                    @endforeach
                  </optgroup>
                  <optgroup label="Semi-Finished / Base Products">
                    @foreach($products as $pItem)
                    <option value="{{ $pItem->id }}" data-type="product" data-stock="{{ $pItem->stock->qty ?? 0 }}" data-cost="{{ $pItem->price }}" data-factor="1">
                      [Product] {{ $pItem->item_code }} - {{ $pItem->item_name }}
                    </option>
                    @endforeach
                  </optgroup>
                </select>
              </td>
              <td>
                <span class="mobile-lbl">Qty Used</span>
                <input type="number" step="0.01" name="rm_qty[]" class="pc-input rm-qty text-center" value="0" min="0">
              </td>
              <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm remove-rm-row" style="background:#ef4444; border:none; border-radius:6px; width:30px; height:30px;" title="Remove">
                  <i class="bi bi-trash-fill text-white"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="mt-3 p-3 rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
        <div class="d-flex align-items-center flex-wrap gap-4">
          <div>
            <div class="text-muted small fw-semibold text-uppercase">Raw Material Cost</div>
            <div class="fw-bold fs-6 text-dark" id="totalRmCost">Rs 0.00</div>
          </div>
          <div>
            <div class="text-muted small fw-semibold text-uppercase">Labour Cost</div>
            <div class="fw-bold fs-6 text-success" id="totalLabourCost">Rs 0.00</div>
          </div>
          <div>
            <div class="text-muted small fw-semibold text-uppercase">Extra Cost</div>
            <div class="fw-bold fs-6 text-warning-emphasis" id="totalExtraCost">Rs 0.00</div>
          </div>
          <div>
            <div class="text-muted small fw-semibold text-uppercase">Total Batch Cost</div>
            <div class="fw-bold fs-5 text-primary" id="totalProdCost">Rs 0.00</div>
          </div>
          <div>
            <div class="text-muted small fw-semibold text-uppercase">Avg Cost / Unit</div>
            <div class="fw-bold fs-6 text-secondary" id="avgUnitCost">Rs 0.00</div>
          </div>
        </div>
      </div>

      <div class="mt-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <button type="button" class="btn btn-outline-success btn-sm fw-bold px-3 py-2" id="addRmRow" style="border-radius:6px;">
          <i class="bi bi-plus-lg me-1"></i> Add More Raw Material / Ingredient
        </button>

        <div class="d-flex align-items-center gap-3 ms-auto">
          <button type="submit" id="saveProductionBtn" class="btn text-white fw-bold px-4 py-2" style="background-color:#0e8349; border-radius:6px; box-shadow: 0 4px 10px rgba(14, 131, 73, 0.2);">
            <i class="bi bi-floppy-fill me-1"></i> Save Production Batch
          </button>
        </div>
      </div>
    </div>

  </form>

</div>
{{-- ══════════ LEFTOVER BATCHES MODAL ══════════ --}}
<div class="modal fade" id="leftoverBatchesModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px; overflow:hidden;">
      <div class="modal-header py-3 px-4" style="background:#0f172a; color:#fff;">
        <div>
          <h5 class="modal-title fw-bold mb-0 text-white"><i class="bi bi-archive me-2 text-warning"></i>Available Leftover Batches</h5>
          <small style="color:#cbd5e1;">Multiple batches select karein aur batayein kitna KG use karna hai.</small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-3">
        @if(($availableLeftovers ?? collect())->count() > 0)
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width:36px;"><input type="checkbox" class="form-check-input" id="selectAllLeftovers" title="Select All"></th>
                  <th>Leftover / Batch</th>
                  <th>Product / Dept</th>
                  <th>Date</th>
                  <th class="text-end">Available</th>
                  <th style="width:140px;" class="text-end">Use Qty (KG)</th>
                </tr>
              </thead>
              <tbody>
                @foreach($availableLeftovers as $lo)
                  @php $loRem = $lo->remainingQty(); @endphp
                  <tr>
                    <td>
                      <input type="checkbox" class="form-check-input leftover-check"
                             data-id="{{ $lo->id }}"
                             data-no="{{ $lo->leftover_no }}"
                             data-max="{{ $loRem }}">
                    </td>
                    <td>
                      <div class="fw-bold small">{{ $lo->leftover_no }}</div>
                      @if($lo->batch)
                        <div class="text-muted" style="font-size:0.72rem;">Batch: {{ $lo->batch->batch_no }}</div>
                      @endif
                    </td>
                    <td class="small">
                      <div>{{ $lo->product?->item_name ?? '—' }}</div>
                      @if($lo->department)
                        <div class="text-muted" style="font-size:0.72rem;">{{ $lo->department->name }}</div>
                      @endif
                    </td>
                    <td class="small text-muted">{{ $lo->leftover_date ? \Carbon\Carbon::parse($lo->leftover_date)->format('d M Y') : '—' }}</td>
                    <td class="text-end fw-bold text-success small">{{ rtrim(rtrim(number_format($loRem, 3), '0'), '.') }} {{ $lo->unit ?: 'KG' }}</td>
                    <td>
                      <input type="number" step="any" min="0" max="{{ $loRem }}"
                             class="form-control form-control-sm text-end fw-bold leftover-use-qty"
                             data-id="{{ $lo->id }}"
                             value=""
                             placeholder="0"
                             disabled>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="text-center text-muted py-4">
            <i class="bi bi-inbox fs-2 d-block mb-1"></i>
            Abhi koi available leftover batch nahi hai.
          </div>
        @endif
      </div>
      <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between">
        <div class="fw-bold small">
          Total Selected Leftover: <span class="text-primary fs-6" id="modalLeftoverTotal">0 KG</span>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Close</button>
          <button type="button" class="btn btn-warning fw-bold btn-sm px-3" id="applyLeftoversBtn">
            <i class="bi bi-check2-circle me-1"></i> Apply Selected
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('scripts')
<script>
$(document).ready(function() {
  $('.select2').select2({ width: '100%', placeholder: 'Select product...' });

  function formatRs(val) {
    return 'Rs ' + (parseFloat(val) || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
  }

  function syncRowLabourFromRate(row) {
    var qty = parseFloat(row.find('.qty-input').val()) || 0;
    var rate = parseFloat(row.find('.labour-per-pc-input').val()) || 0;
    var total = qty * rate;
    row.find('.labour-total-input').val(total > 0 ? total.toFixed(2) : '');
  }

  function syncRowLabourFromTotal(row) {
    var qty = parseFloat(row.find('.qty-input').val()) || 0;
    var totalLab = parseFloat(row.find('.labour-total-input').val()) || 0;
    var rate = qty > 0 ? (totalLab / qty) : 0;
    row.find('.labour-per-pc-input').val(rate > 0 ? rate.toFixed(2) : '');
  }

  function calcTotalCost() {
    var rmTotal = 0;
    var labourTotal = 0;
    var extraItemCost = 0;
    var totalQty = 0;

    $('.item-cost').each(function() { extraItemCost += parseFloat($(this).val()) || 0; });
    $('#productionItems tr').each(function() {
      totalQty += parseFloat($(this).find('.qty-input').val()) || 0;
      labourTotal += parseFloat($(this).find('.labour-total-input').val()) || 0;
    });

    $('.rm-row').each(function() {
      var qty = parseFloat($(this).find('.rm-qty').val()) || 0;
      var cost = parseFloat($(this).find('.rm-cost').val()) || 0;
      var factor = parseFloat($(this).find('.rm-factor').val()) || 1;
      if (factor <= 0) factor = 1;
      var rowTotal = qty * (cost / factor);
      $(this).find('.rm-total').text(rowTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
      rmTotal += rowTotal;
    });

    var total = rmTotal + labourTotal + extraItemCost;
    var avgUnit = totalQty > 0 ? (total / totalQty) : 0;
    $('#totalRmCost').text(formatRs(rmTotal));
    $('#totalLabourCost').text(formatRs(labourTotal));
    $('#totalExtraCost').text(formatRs(extraItemCost));
    $('#totalProdCost').text(formatRs(total));
    $('#avgUnitCost').text(formatRs(avgUnit));
  }

  $(document).on('input', '.item-cost', calcTotalCost);
  $(document).on('input', '.rm-qty, .rm-cost', function() {
    calcTotalCost();
  });

  $(document).on('input', '.labour-per-pc-input', function() {
    syncRowLabourFromRate($(this).closest('tr'));
    calcTotalCost();
  });

  $(document).on('input', '.labour-total-input', function() {
    syncRowLabourFromTotal($(this).closest('tr'));
    calcTotalCost();
  });

  $('#splitLumpSumBtn').click(function() {
    var lump = parseFloat($('#lumpSumLabourInput').val()) || 0;
    var rows = [];
    var totalQty = 0;
    $('#productionItems tr').each(function() {
      var q = parseFloat($(this).find('.qty-input').val()) || 0;
      if (q > 0) {
        rows.push({ row: $(this), qty: q });
        totalQty += q;
      }
    });
    if (totalQty <= 0 || rows.length === 0) {
      alert('Please enter product quantities first before splitting lump-sum labour.');
      return;
    }
    var assigned = 0;
    rows.forEach(function(item, idx) {
      var share = (idx === rows.length - 1)
        ? Math.round((lump - assigned) * 100) / 100
        : Math.round(((item.qty / totalQty) * lump) * 100) / 100;
      assigned += share;
      item.row.find('.labour-total-input').val(share.toFixed(2));
      item.row.find('.labour-per-pc-input').val((share / item.qty).toFixed(2));
    });
    calcTotalCost();
  });

  $(document).on('change', '#rmUsageBody select[name="rm_id[]"]', function() {
    var opt = $(this).find(':selected');
    var cost = opt.data('cost') || 0;
    var factor = opt.data('factor') || 1;
    var type = opt.data('type') || 'rm';
    var row = $(this).closest('tr');
    row.find('.rm-cost').val(cost);
    row.find('.rm-factor').val(factor);
    row.find('.rm-type').val(type);
    calcTotalCost();
  });

  $('#addRmRow').click(function() {
    var tmpl = document.getElementById('rmManualTemplate');
    var newRow = tmpl.cloneNode(true);
    newRow.style.display = '';
    newRow.className = 'rm-row manual-rm-row';
    newRow.id = '';
    newRow.querySelectorAll('input').forEach(function(el) { el.value = ''; el.readOnly = false; });
    newRow.querySelector('select').disabled = false;
    newRow.querySelector('.rm-type').value = 'rm';
    newRow.querySelector('.rm-factor').value = '1';
    newRow.querySelector('.rm-cost').value = '0';
    document.getElementById('rmUsageBody').appendChild(newRow);
  });

  $(document).on('click', '.remove-rm-row', function() {
    if ($('#rmUsageBody tr').length > 1) {
      $(this).closest('tr').remove();
      calcTotalCost();
    }
  });

  $(document).on('change', '.product-select', function() {
    let opt = $(this).find(':selected');
    let row = $(this).closest('tr');
    row.find('.code-display').val(opt.data('code') || '');
    row.find('.unit-display').val(opt.data('unit') || 'Pc');
    row.find('.selected-variant-id').val(opt.data('variant-id') || '');
    let defaultLab = parseFloat(opt.data('labour-cost') || 0);
    row.find('.labour-per-pc-input').val(defaultLab > 0 ? defaultLab.toFixed(2) : '');
    syncRowLabourFromRate(row);
    updateConversion(row);
    loadBomForRow(row);
    calcTotalCost();
  });

  var pendingBomAjax = {};

  function loadBomForRow(row) {
    var productId = row.find('.product-select').val();
    var opt = row.find('.product-select option:selected');
    var variantId = opt.data('variant-id') || row.find('.selected-variant-id').val() || '';
    var qty = parseFloat(row.find('.qty-input').val()) || 1;
    if (!productId) return;

    var varSizeVal = parseFloat(opt.data('size-value')) || 0;
    var multiplier = varSizeVal > 0 ? varSizeVal : 1;

    var rowId = row.attr('data-row-id');
    if (!rowId) {
      rowId = 'prow_' + Date.now() + '_' + Math.floor(Math.random() * 10000);
      row.attr('data-row-id', rowId);
    }

    // Abort previous AJAX for this product row to prevent duplicate BOM rows
    if (pendingBomAjax[rowId]) {
      pendingBomAjax[rowId].abort();
    }

    // Remove old BOM rows for THIS specific product row only
    $('#rmUsageBody .bom-row[data-parent-row="' + rowId + '"]').remove();

    var url = '/products/' + productId + '/bom-raw-materials';
    if (variantId) {
      url += '?variant_id=' + variantId;
    }

    pendingBomAjax[rowId] = $.ajax({
      url: url,
      type: 'GET',
      success: function(bom) {
        if (!bom || bom.length === 0) return;
        var tbody = document.getElementById('rmUsageBody');

        bom.forEach(function(item) {
          var tr = document.createElement('tr');
          tr.className = 'rm-row bom-row';
          tr.setAttribute('data-parent-row', rowId);
          var isProduct = !!item.ingredient_product_id;
          var itemId = isProduct ? item.ingredient_product_id : item.raw_material_id;
          var itemType = isProduct ? 'product' : 'rm';
          var itemName = isProduct 
            ? (item.ingredient_product ? (item.ingredient_product.item_code || ('Product #' + itemId)) + ' [Base Product]' : 'Product #' + itemId)
            : (item.raw_material ? (item.raw_material.urdu_name || ('RM #' + itemId)) + ' (' + (item.raw_material.consumption_unit || item.raw_material.unit || '') + ')' : 'RM #' + itemId);

          if (item.is_custom_variant_bom) {
            itemName += ' [Custom Variant Recipe]';
          }

          var factor = parseFloat(item.conversion_factor) || 1;
          if (factor <= 0) factor = 1;
          var itemCost = parseFloat(item.unit_cost) || 0;
          var effectiveQty = item.is_custom_variant_bom ? qty : (qty * multiplier);
          var requiredQty = (parseFloat(item.qty_per_unit) * effectiveQty);

          tr.innerHTML = '<td>' +
            '<input type="hidden" name="rm_type[]" class="rm-type" value="' + itemType + '">' +
            '<input type="hidden" name="rm_id[]" value="' + itemId + '">' +
            '<input type="hidden" name="rm_factor[]" class="rm-factor" value="' + factor + '">' +
            '<input type="hidden" name="rm_cost[]" class="rm-cost" value="' + itemCost.toFixed(2) + '">' +
            '<input type="text" class="pc-input fw-bold" value="' + itemName + '" readonly style="background:#f1f5f9; color:#0f172a;">' +
            '</td>' +
            '<td><input type="number" step="0.01" name="rm_qty[]" class="pc-input rm-qty text-center" value="' + requiredQty.toFixed(2) + '" min="0" readonly></td>' +
            '<td class="text-center"><button type="button" class="btn btn-danger btn-sm remove-rm-row" style="background:#ef4444; border:none; border-radius:6px; width:30px; height:30px;" title="Remove"><i class="bi bi-trash-fill text-white"></i></button></td>';

          tbody.insertBefore(tr, tbody.firstChild);
        });
        calcTotalCost();
      },
      complete: function() {
        pendingBomAjax[rowId] = null;
      }
    });
  }

  $(document).on('input', '.qty-input', function() {
    let row = $(this).closest('tr');
    syncRowLabourFromRate(row);
    updateConversion(row);
    loadBomForRow(row);
    calcTotalCost();
  });

  function updateConversion(row) {
    let qty = parseFloat(row.find('.qty-input').val()) || 0;
    let isGram = row.find('.product-select option:selected').data('is-gram') == '1';
    if (isGram && qty > 0) {
      let opt = row.find('.product-select option:selected');
      var varSizeVal = parseFloat(opt.data('size-value')) || 0;
      var multiplier = varSizeVal > 0 ? varSizeVal : 1;
      let grams = qty * multiplier * 1000;
      row.find('.conversion-display').text('(' + grams.toLocaleString() + ' grams to stock)');
    } else {
      row.find('.conversion-display').text('');
    }
  }

  $('#addRow').click(function() {
    let newRow = $('#productionItems tr:first').clone();
    newRow.removeAttr('data-row-id');
    newRow.find('input').val('');
    newRow.find('.conversion-display').text('');
    newRow.find('.selected-variant-id').val('');
    newRow.find('.select2-container').remove();
    $('#productionItems').append(newRow);
    newRow.find('.select2').select2({ width: '100%' });
    calcTotalCost();
  });

  $(document).on('click', '.remove-row', function() {
    if ($('#productionItems tr').length > 1) {
      let row = $(this).closest('tr');
      let rowId = row.attr('data-row-id');
      if (rowId) {
        $('#rmUsageBody .bom-row[data-parent-row="' + rowId + '"]').remove();
      }
      row.remove();
    }
    calcTotalCost();
  });
  $('form').on('submit', function(e) {
    if (typeof validateInlineLeftoverRows === 'function' && !validateInlineLeftoverRows(true)) {
      e.preventDefault();
      return false;
    }
    var btn = $('#saveProductionBtn');
    if (btn.prop('disabled')) return false;
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
  });

  $('#quickContainerSaveBtn').on('click', function() {
    let name = $('#qcName').val().trim();
    if (!name) {
      if (typeof Swal !== 'undefined') Swal.fire('Required', 'Please enter container name.', 'warning');
      else alert('Please enter container name.');
      return;
    }
    let btn = $(this);
    btn.prop('disabled', true);
    $.ajax({
      url: "{{ route('production.containers.store') }}",
      type: "POST",
      data: {
        _token: "{{ csrf_token() }}",
        name: name,
        code: $('#qcCode').val().trim(),
        capacity_note: $('#qcCapacity').val().trim()
      },
      success: function(res) {
        if (res.success && res.container) {
          let label = res.container.name + (res.container.capacity_note ? ' (' + res.container.capacity_note + ')' : '');
          let opt = new Option(label, res.container.id, true, true);
          $('#createContainerSelect').append(opt).trigger('change');
          $('#qcName, #qcCode, #qcCapacity').val('');
          bootstrap.Modal.getInstance(document.getElementById('quickContainerModal')).hide();
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'success', title: 'Container Created', text: res.message, timer: 1600, showConfirmButton: false });
          }
        }
      },
      error: function(xhr) {
        let msg = xhr.responseJSON?.message || 'Could not create container.';
        if (typeof Swal !== 'undefined') Swal.fire('Error', msg, 'error');
        else alert(msg);
      },
      complete: function() { btn.prop('disabled', false); }
    });
  });
  // ── Multiple Recipes Auto-Load & Aggregation ──
  const recipesData = {!! json_encode(($recipes ?? collect())->mapWithKeys(function($r) {
    return [$r->id => [
      'id' => $r->id,
      'name' => $r->name,
      'batch_weight_kg' => (float) $r->batch_weight_kg,
      'items' => $r->items->map(function($it) {
        $rm = $it->rawMaterial;
        return [
          'raw_material_id' => $it->raw_material_id,
          'name' => $rm ? (($rm->urdu_name ?: ('RM #' . $rm->id)) . ' (' . ($rm->consumption_unit ?? $rm->unit ?? '') . ')') : ('RM #' . $it->raw_material_id),
          'qty' => (float) $it->qty,
          'cost' => $rm ? (float) $rm->lastPurchaseCost() : 0,
          'factor' => ($rm && (float)$rm->conversion_factor > 0) ? (float) $rm->conversion_factor : 1,
        ];
      })->values()->all(),
    ]];
  })->all()) !!};

  window.modalLeftoverKg = 0;
  window.selectedLeftoverKg = 0;
  window.grandTotalRecipeKg = 0;

  function validateInlineLeftoverRows(showAlert) {
    let isValid = true;
    let firstError = '';
    const usedById = {};

    // Include any modal-selected leftover quantities first
    $('#selectedLeftoverInputs input[name^="use_leftover_qty["]').each(function() {
      const m = $(this).attr('name').match(/\[(\d+)\]/);
      if (m) {
        const lid = m[1];
        usedById[lid] = (usedById[lid] || 0) + (parseFloat($(this).val()) || 0);
      }
    });

    $('#recipesBody .recipe-entry-row').each(function() {
      const $row = $(this);
      const $sel = $row.find('.recipe-leftover-select');
      const $opt = $sel.find(':selected');
      const lid = $sel.val();
      const maxAvail = parseFloat($opt.data('max')) || 0;
      const unit = $opt.data('unit') || 'KG';
      const $qtyInp = $row.find('.recipe-leftover-qty');
      const $errBox = $row.find('.row-leftover-error');
      const $remBox = $row.find('.row-leftover-rem');
      const rawQty = parseFloat($qtyInp.val()) || 0;

      $qtyInp.removeClass('is-invalid border-danger');
      $errBox.addClass('d-none').text('');

      if (!lid) {
        $qtyInp.prop('disabled', true).val('').removeAttr('max');
        $remBox.text('');
        return;
      }

      $qtyInp.prop('disabled', false).attr('max', maxAvail);
      usedById[lid] = (usedById[lid] || 0) + rawQty;

      if (rawQty < 0) {
        isValid = false;
        const msg = 'Quantity 0 se kam nahi ho sakti.';
        if (!firstError) firstError = msg;
        $qtyInp.addClass('is-invalid border-danger');
        $errBox.removeClass('d-none').text(msg);
        $remBox.text('Available: ' + Number(maxAvail.toFixed(3)) + ' ' + unit);
      } else if (usedById[lid] > maxAvail + 0.0001) {
        isValid = false;
        const msg = 'Available (' + Number(maxAvail.toFixed(3)) + ' ' + unit + ') se zyada nahi daal sakte!';
        if (!firstError) firstError = msg;
        $qtyInp.addClass('is-invalid border-danger');
        $errBox.removeClass('d-none').text(msg);
        $remBox.text('Available: ' + Number(maxAvail.toFixed(3)) + ' ' + unit);
      } else {
        const remAfter = Math.max(0, Number((maxAvail - usedById[lid]).toFixed(3)));
        $remBox.html('Available: <strong>' + Number(maxAvail.toFixed(3)) + ' ' + unit + '</strong> &rarr; Remaining: <strong class="text-success">' + remAfter + ' ' + unit + '</strong>');
      }
    });

    if (!isValid && showAlert) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'error', title: 'Invalid Leftover Qty', text: firstError });
      } else {
        alert(firstError);
      }
    }
    return isValid;
  }

  function applyRecipesToForm() {
    $('#rmUsageBody .recipe-auto-row').remove();
    validateInlineLeftoverRows(false);

    let totalWeightKg = 0;
    let inlineLeftoverKg = 0;
    const aggregatedRm = {};

    $('#recipesBody .recipe-entry-row').each(function() {
      const $row = $(this);
      const recipeId = $row.find('.recipe-row-select').val();
      const batches = Math.max(0, parseFloat($row.find('.recipe-batch-input').val()) || 0);
      const lid = $row.find('.recipe-leftover-select').val();
      const maxAvail = parseFloat($row.find('.recipe-leftover-select option:selected').data('max')) || 0;
      const rawLoQty = lid ? (parseFloat($row.find('.recipe-leftover-qty').val()) || 0) : 0;
      const validLoQty = (lid && rawLoQty > 0 && !$row.find('.recipe-leftover-qty').hasClass('is-invalid') && rawLoQty <= maxAvail + 0.0001)
        ? rawLoQty : 0;

      let rowRecipeKg = 0;
      if (recipeId && recipesData[recipeId] && batches > 0) {
        const rcp = recipesData[recipeId];
        rowRecipeKg = rcp.batch_weight_kg * batches;
        totalWeightKg += rowRecipeKg;

        rcp.items.forEach(function(item) {
          const key = String(item.raw_material_id);
          const reqQty = item.qty * batches;
          if (!aggregatedRm[key]) {
            aggregatedRm[key] = {
              raw_material_id: item.raw_material_id,
              name: item.name,
              qty: 0,
              cost: item.cost,
              factor: item.factor,
            };
          }
          aggregatedRm[key].qty += reqQty;
        });
      }

      inlineLeftoverKg += validLoQty;
      const rowTotalKg = rowRecipeKg + validLoQty;

      if (validLoQty > 0 && rowRecipeKg > 0) {
        $row.find('.recipe-row-weight').html(
          Number(rowTotalKg.toFixed(3)) + ' KG' +
          '<div class="text-muted fw-normal" style="font-size:0.7rem;">' + Number(rowRecipeKg.toFixed(3)) + ' + ' + Number(validLoQty.toFixed(3)) + ' LO</div>'
        );
      } else if (validLoQty > 0) {
        $row.find('.recipe-row-weight').html(
          Number(validLoQty.toFixed(3)) + ' KG' +
          '<div class="text-primary fw-normal" style="font-size:0.7rem;">Leftover only</div>'
        );
      } else {
        $row.find('.recipe-row-weight').text(Number(rowRecipeKg.toFixed(3)) + ' KG');
      }
    });

    window.selectedLeftoverKg = Number((inlineLeftoverKg + (window.modalLeftoverKg || 0)).toFixed(3));
    const grandTotalKg = totalWeightKg + window.selectedLeftoverKg;
    window.grandTotalRecipeKg = grandTotalKg;
    if (window.selectedLeftoverKg > 0) {
      $('#totalRecipesWeightBadge').text('Total: ' + Number(grandTotalKg.toFixed(3)) + ' KG (' + Number(totalWeightKg.toFixed(3)) + ' + ' + Number(window.selectedLeftoverKg.toFixed(3)) + ' Leftover)');
    } else {
      $('#totalRecipesWeightBadge').text('Total: ' + Number(totalWeightKg.toFixed(3)) + ' KG');
    }

    const tbody = document.getElementById('rmUsageBody');
    Object.values(aggregatedRm).reverse().forEach(function(item) {
      const tr = document.createElement('tr');
      tr.className = 'rm-row recipe-auto-row';
      tr.innerHTML =
        '<td>' +
          '<input type="hidden" name="rm_type[]" class="rm-type" value="rm">' +
          '<input type="hidden" name="rm_id[]" value="' + item.raw_material_id + '">' +
          '<input type="hidden" name="rm_factor[]" class="rm-factor" value="' + item.factor + '">' +
          '<input type="hidden" name="rm_cost[]" class="rm-cost" value="' + item.cost.toFixed(2) + '">' +
          '<input type="text" class="pc-input fw-bold" value="' + $('<div>').text(item.name).html() + '" readonly style="background:#f1f5f9;color:#0f172a;">' +
        '</td>' +
        '<td><input type="number" step="any" name="rm_qty[]" class="pc-input rm-qty text-center fw-bold" value="' + Number(item.qty.toFixed(3)) + '" min="0"></td>' +
        '<td class="text-center"><button type="button" class="btn btn-danger btn-sm remove-rm-row" style="background:#ef4444;border:none;border-radius:6px;width:30px;height:30px;" title="Remove"><i class="bi bi-trash-fill text-white"></i></button></td>';
      if (tbody) tbody.insertBefore(tr, tbody.firstChild);
    });

    if (typeof calcTotalCost === 'function') calcTotalCost();
    syncSelfPackingRecipeDropdowns();
    recalcCreateSelfPacking();
  }

  $('#addRecipeRowBtn').on('click', function() {
    const $first = $('#recipesBody .recipe-entry-row:first').clone();
    $first.find('.recipe-row-select').val('');
    $first.find('.recipe-batch-input').val('1');
    $first.find('.recipe-leftover-select').val('');
    $first.find('.recipe-leftover-qty').val('').prop('disabled', true).removeClass('is-invalid border-danger').removeAttr('max');
    $first.find('.row-leftover-error').addClass('d-none').text('');
    $first.find('.row-leftover-rem').text('');
    $first.find('.recipe-row-weight').text('0 KG');
    $('#recipesBody').append($first);
  });

  $(document).on('click', '.remove-recipe-row', function() {
    if ($('#recipesBody .recipe-entry-row').length > 1) {
      $(this).closest('.recipe-entry-row').remove();
    } else {
      const $row = $(this).closest('.recipe-entry-row');
      $row.find('.recipe-row-select').val('');
      $row.find('.recipe-batch-input').val('1');
      $row.find('.recipe-leftover-select').val('');
      $row.find('.recipe-leftover-qty').val('').prop('disabled', true).removeClass('is-invalid border-danger').removeAttr('max');
      $row.find('.row-leftover-error').addClass('d-none').text('');
      $row.find('.row-leftover-rem').text('');
      $row.find('.recipe-row-weight').text('0 KG');
    }
    applyRecipesToForm();
  });

  $(document).on('change', '.recipe-row-select', applyRecipesToForm);
  $(document).on('input change', '.recipe-batch-input', applyRecipesToForm);
  $(document).on('change', '.recipe-leftover-select', function() {
    const $row = $(this).closest('.recipe-entry-row');
    if (!$(this).val()) {
      $row.find('.recipe-leftover-qty').val('');
    }
    applyRecipesToForm();
  });
  $(document).on('input change', '.recipe-leftover-qty', applyRecipesToForm);

  // ── Sync Self Packing Recipe Dropdowns from Above Recipes ──
  function getActiveRecipeOptions() {
    const list = [];
    $('#recipesBody .recipe-entry-row').each(function(idx) {
      const $r = $(this);
      const rid = $r.find('.recipe-row-select').val();
      const batches = Math.max(0, parseFloat($r.find('.recipe-batch-input').val()) || 0);
      if (!rid || !recipesData[rid] || batches <= 0) return;
      const rcp = recipesData[rid];
      const kg = Number((rcp.batch_weight_kg * batches).toFixed(3));
      list.push({
        key: 'row_' + idx + '_' + rid,
        recipeId: rid,
        label: 'Row #' + (idx + 1) + ': ' + rcp.name + ' (' + kg + ' KG)',
        shortName: rcp.name,
        kg: kg,
      });
    });
    if ((window.selectedLeftoverKg || 0) > 0) {
      list.push({
        key: 'leftover',
        recipeId: '',
        label: 'Reused Leftover (' + Number(window.selectedLeftoverKg.toFixed(3)) + ' KG)',
        shortName: 'Reused Leftover',
        kg: Number(window.selectedLeftoverKg.toFixed(3)),
      });
    }
    return list;
  }

  function buildSpRecipeOptionsHtml(selectedVal) {
    const opts = getActiveRecipeOptions();
    const totalKg = Number((parseFloat(window.grandTotalRecipeKg) || 0).toFixed(3));
    let html = '<option value="all">All Recipes Combined (' + totalKg + ' KG)</option>';
    opts.forEach(function(o) {
      const sel = (String(selectedVal) === String(o.key)) ? ' selected' : '';
      html += '<option value="' + o.key + '" data-kg="' + o.kg + '" data-name="' + $('<div>').text(o.shortName).html() + '"' + sel + '>' + $('<div>').text(o.label).html() + '</option>';
    });
    return html;
  }

  function syncSelfPackingRecipeDropdowns() {
    $('#selfPackingBody .sp-recipe-select').each(function() {
      const $sel = $(this);
      const prev = $sel.val() || 'all';
      $sel.html(buildSpRecipeOptionsHtml(prev));
      if (!$sel.val()) $sel.val('all');
    });
  }

  // ── Toggle Transfer Stock vs Self Packing ──
  function recalcCreateSelfPacking() {
    const availKg = parseFloat(window.grandTotalRecipeKg) || 0;
    let totalPacked = 0;
    let totalDamage = 0;
    const usedByKey = {};

    $('#selfPackingBody .sp-entry-row').each(function() {
      const $r = $(this);
      const bagWt = parseFloat($r.find('.sp-bag-weight').val()) || 0;
      const bags = parseInt($r.find('.sp-bags-count').val(), 10) || 0;
      const dmg = parseFloat($r.find('.sp-damage-qty').val()) || 0;
      const packed = bagWt * bags;
      const refKey = $r.find('.sp-recipe-select').val() || 'all';

      $r.find('.sp-row-packed').text(Number(packed.toFixed(3)) + ' KG');
      totalPacked += packed;
      totalDamage += dmg;

      if (refKey !== 'all') {
        usedByKey[refKey] = (usedByKey[refKey] || 0) + packed + dmg;
      }
    });

    const rem = availKg - totalPacked - totalDamage;

    $('#cSpAvailable').text(Number(availKg.toFixed(3)) + ' KG');
    $('#cSpPacked').text(Number(totalPacked.toFixed(3)) + ' KG');
    $('#cSpDamage').text(Number(totalDamage.toFixed(3)) + ' KG');
    $('#cSpRemaining')
      .text(Number(rem.toFixed(3)) + ' KG')
      .toggleClass('text-danger', rem < 0)
      .toggleClass('text-primary', rem >= 0);

    // Show per-recipe remaining badges when specific recipes are selected
    const $brk = $('#spPerRecipeBreakdown');
    const activeOpts = getActiveRecipeOptions();
    if (Object.keys(usedByKey).length > 0 && activeOpts.length > 0) {
      let bHtml = '';
      activeOpts.forEach(function(o) {
        if (usedByKey[o.key] !== undefined) {
          const rRem = Number((o.kg - usedByKey[o.key]).toFixed(3));
          const cls = rRem < 0 ? 'bg-danger-subtle text-danger border-danger' : 'bg-info-subtle text-dark border-info';
          bHtml += '<span class="badge border px-2 py-1 ' + cls + '" style="font-size:0.76rem;">' +
            $('<div>').text(o.label).html() + ' &rarr; Remaining: <strong>' + rRem + ' KG</strong></span>';
        }
      });
      $brk.html(bHtml);
    } else {
      $brk.empty();
    }
  }

  $('#addSpRowBtn').on('click', function() {
    const $first = $('#selfPackingBody .sp-entry-row:first').clone();
    $first.find('.sp-brand-select').val('');
    $first.find('.sp-recipe-select').html(buildSpRecipeOptionsHtml('all'));
    $first.find('.sp-bag-weight').val('');
    $first.find('.sp-bags-count').val('');
    $first.find('.sp-damage-qty').val('0');
    $first.find('.sp-row-packed').text('0 KG');
    $('#selfPackingBody').append($first);
    recalcCreateSelfPacking();
  });

  $(document).on('click', '.remove-sp-row', function() {
    if ($('#selfPackingBody .sp-entry-row').length > 1) {
      $(this).closest('.sp-entry-row').remove();
    } else {
      const $r = $(this).closest('.sp-entry-row');
      $r.find('.sp-brand-select').val('');
      $r.find('.sp-recipe-select').val('all');
      $r.find('.sp-bag-weight').val('');
      $r.find('.sp-bags-count').val('');
      $r.find('.sp-damage-qty').val('0');
      $r.find('.sp-row-packed').text('0 KG');
    }
    recalcCreateSelfPacking();
  });

  $('input[name="batch_action_mode"]').on('change', function() {
    if (this.value === 'self_packing') {
      $('#transferStockBox').hide();
      $('#selfPackingBox').slideDown(150);
      syncSelfPackingRecipeDropdowns();
      recalcCreateSelfPacking();
    } else {
      $('#selfPackingBox').hide();
      $('#transferStockBox').slideDown(150);
    }
  });

  $(document).on('input change', '.sp-bag-weight, .sp-bags-count, .sp-damage-qty, .sp-recipe-select, .recipe-row-select, .recipe-batch-input', recalcCreateSelfPacking);

  // ── Leftover Batches Modal Logic ──
  function recalcLeftoverModal() {
    let total = 0;
    $('.leftover-check:checked').each(function() {
      const id = $(this).data('id');
      const $inp = $('.leftover-use-qty[data-id="' + id + '"]');
      const max = parseFloat($(this).data('max')) || 0;
      let val = parseFloat($inp.val()) || 0;
      if (val > max) { val = max; $inp.val(max); }
      if (val < 0) { val = 0; $inp.val(0); }
      total += val;
    });
    $('#modalLeftoverTotal').text(Number(total.toFixed(3)) + ' KG');
  }

  $('#selectAllLeftovers').on('change', function() {
    const checked = this.checked;
    $('.leftover-check').prop('checked', checked).each(function() {
      const id = $(this).data('id');
      const max = parseFloat($(this).data('max')) || 0;
      const $inp = $('.leftover-use-qty[data-id="' + id + '"]');
      $inp.prop('disabled', !checked).val(checked ? max : '');
    });
    recalcLeftoverModal();
  });

  $(document).on('change', '.leftover-check', function() {
    const id = $(this).data('id');
    const max = parseFloat($(this).data('max')) || 0;
    const $inp = $('.leftover-use-qty[data-id="' + id + '"]');
    if (this.checked) {
      $inp.prop('disabled', false);
      if (!$inp.val()) $inp.val(max);
    } else {
      $inp.prop('disabled', true).val('');
    }
    recalcLeftoverModal();
  });

  $(document).on('input change', '.leftover-use-qty', recalcLeftoverModal);

  $('#applyLeftoversBtn').on('click', function() {
    let total = 0;
    let count = 0;
    let inputsHtml = '';

    $('.leftover-check:checked').each(function() {
      const id = $(this).data('id');
      const qty = parseFloat($('.leftover-use-qty[data-id="' + id + '"]').val()) || 0;
      if (qty > 0) {
        total += qty;
        count++;
        inputsHtml += '<input type="hidden" name="use_leftover_qty[' + id + ']" value="' + qty + '">';
      }
    });

    window.modalLeftoverKg = total;
    $('#selectedLeftoverInputs').html(inputsHtml);
    if (count > 0) {
      $('#selectedLeftoverSummary')
        .html('<i class="bi bi-check-circle-fill text-success me-1"></i> Using ' + Number(total.toFixed(3)) + ' KG from ' + count + ' leftover batch(es)')
        .show();
    } else {
      $('#selectedLeftoverSummary').hide().empty();
    }

    applyRecipesToForm();
    recalcCreateSelfPacking();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('leftoverBatchesModal')).hide();
  });
});
</script>

{{-- Quick Create Container Modal --}}
<div class="modal fade" id="quickContainerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 15px 40px rgba(0,0,0,0.15);">
      <div class="modal-header" style="background:linear-gradient(135deg,#090d16,#0f766e);color:#fff;border-radius:12px 12px 0 0;">
        <h5 class="modal-title fw-bold"><i class="bi bi-box2-fill me-2"></i>Create Custom Container</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="pc-label">Container Name <span class="text-danger">*</span></label>
          <input type="text" id="qcName" class="pc-input" placeholder="e.g. Drum, Tora, Steel Bin, Crate">
        </div>
        <div class="row g-3">
          <div class="col-md-5">
            <label class="pc-label">Short Code</label>
            <input type="text" id="qcCode" class="pc-input" placeholder="e.g. DRM">
          </div>
          <div class="col-md-7">
            <label class="pc-label">Capacity / Size Note</label>
            <input type="text" id="qcCapacity" class="pc-input" placeholder="e.g. 50 KG, 200 Ltr">
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light" style="border-radius:0 0 12px 12px;">
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="quickContainerSaveBtn" class="btn btn-success fw-bold px-4"><i class="bi bi-check2-circle me-1"></i> Save Container</button>
      </div>
    </div>
  </div>
</div>

@endsection
