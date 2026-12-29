@extends('admin_panel.layout.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="fas fa-edit text-primary me-2"></i>Edit Recipe</h4>
            <small class="text-muted">Update recipe name, batch weight (KG), and raw materials</small>
        </div>
        <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Recipes
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form action="{{ route('recipes.update', $recipe->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Recipe Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $recipe->name) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">1 Batch Weight (KG) <span class="text-danger">*</span></label>
                        <input type="number" step="any" min="0.001" name="batch_weight_kg" id="batchWeightKg" class="form-control bg-light fw-bold" value="{{ old('batch_weight_kg', (float) $recipe->batch_weight_kg) }}" readonly required>
                        <small class="text-muted">Jitna raw material, utna hi batch weight (auto).</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fas fa-cubes text-primary me-1"></i> Raw Materials</h6>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="addRowBtn">
                    <i class="fas fa-plus me-1"></i> Add Raw Material
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="recipeItemsTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 60%;">Raw Material</th>
                                <th style="width: 30%;">Qty (Per Batch)</th>
                                <th style="width: 10%;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="recipeItemsBody">
                            @forelse($recipe->items as $item)
                                <tr>
                                    <td>
                                        <select name="raw_material_id[]" class="form-select" required>
                                            <option value="">Select Raw Material...</option>
                                            @foreach($rawMaterials as $rm)
                                                <option value="{{ $rm->id }}" {{ $item->raw_material_id == $rm->id ? 'selected' : '' }}>
                                                    {{ $rm->urdu_name ?: ('RM-' . $rm->id) }} ({{ $rm->unit }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0.001" name="qty[]" class="form-control" value="{{ (float) $item->qty }}" required>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Remove">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td>
                                        <select name="raw_material_id[]" class="form-select" required>
                                            <option value="">Select Raw Material...</option>
                                            @foreach($rawMaterials as $rm)
                                                <option value="{{ $rm->id }}">{{ $rm->urdu_name ?: ('RM-' . $rm->id) }} ({{ $rm->unit }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0.001" name="qty[]" class="form-control" placeholder="0.00" required>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Remove">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th class="text-end fw-bold">Total Raw Material Weight (Per Batch):</th>
                                <th>
                                    <span id="totalRecipeQty" class="fw-bold text-primary fs-6">0</span>
                                    <span class="text-muted fw-semibold">KG</span>
                                </th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a href="{{ route('recipes.index') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-success fw-semibold px-4">
                    <i class="fas fa-save me-1"></i> Update Recipe
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    const rmOptions = `<option value="">Select Raw Material Code...</option>@foreach($rawMaterials as $rm)<option value="{{ $rm->id }}">{{ addslashes($rm->urdu_name ?: ('RM-' . $rm->id)) }} ({{ addslashes($rm->unit) }})</option>@endforeach`;

    function initRecipeSelect2(scope) {
        if (window.jQuery && $.fn.select2) {
            $(scope).find('select[name="raw_material_id[]"]').select2({
                width: '100%',
                placeholder: 'Search Raw Material...',
                allowClear: true
            });
        }
    }

    initRecipeSelect2(document);

    function addRecipeRow(focusNew = false) {
        const tbody = document.getElementById('recipeItemsBody');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select name="raw_material_id[]" class="form-select" required>${rmOptions}</select>
            </td>
            <td>
                <input type="number" step="any" min="0.001" name="qty[]" class="form-control" placeholder="0.00" required>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Remove">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        initRecipeSelect2(tr);
        if (focusNew) {
            const sel = tr.querySelector('select[name="raw_material_id[]"]');
            if (window.jQuery && $.fn.select2 && sel) {
                $(sel).select2('open');
            } else if (sel) {
                sel.focus();
            }
        }
    }

    document.getElementById('addRowBtn').addEventListener('click', function () {
        addRecipeRow(true);
    });

    document.getElementById('recipeItemsBody').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && (e.target.matches('input[name="qty[]"]') || e.target.matches('select[name="raw_material_id[]"]'))) {
            e.preventDefault();
            addRecipeRow(true);
        }
    });

    function calculateTotalQty() {
        let total = 0;
        document.querySelectorAll('#recipeItemsBody input[name="qty[]"]').forEach(function (input) {
            const val = parseFloat(input.value);
            if (!isNaN(val) && val > 0) {
                total += val;
            }
        });
        const formatted = Number.isInteger(total) ? total : parseFloat(total.toFixed(3));
        const totalEl = document.getElementById('totalRecipeQty');
        if (totalEl) totalEl.textContent = formatted;
        const bwEl = document.getElementById('batchWeightKg');
        if (bwEl) bwEl.value = formatted;
    }

    document.getElementById('recipeItemsBody').addEventListener('input', function (e) {
        if (e.target.matches('input[name="qty[]"]')) {
            calculateTotalQty();
        }
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-row');
        if (!btn) return;
        const tbody = document.getElementById('recipeItemsBody');
        if (tbody.querySelectorAll('tr').length > 1) {
            btn.closest('tr').remove();
            calculateTotalQty();
        }
    });

    calculateTotalQty();
</script>
@endsection
