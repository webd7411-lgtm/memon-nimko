@extends('admin_panel.layout.app')
@section('content')
<style>
    .wt-toggle .btn-check:checked + .btn {
        background-color: #0d6efd;
        color: #fff;
        border-color: #0d6efd;
    }
    .wt-toggle .btn {
        padding: 0.375rem 0.65rem;
        font-size: 0.8rem;
        font-weight: 700;
    }
    .variant-card {
        border: 1px solid #dee2e6;
        border-left: 4px solid #0d6efd;
        border-radius: 10px;
        background: #fff;
    }
</style>

<div class="container-fluid px-3 py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="fas fa-box text-primary me-2"></i>Create Product</h4>
            <small class="text-muted">Static Product Info (one time) + Multiple Variants with Unit, Carton Qty &amp; Weight (gm/kg)</small>
        </div>
        <a href="{{ route('product') }}" class="btn btn-outline-secondary fw-semibold">
            <i class="fas fa-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('store-product') }}" method="POST" enctype="multipart/form-data" id="createProductForm">
        @csrf

        {{-- ══════ STATIC ONE-TIME INFO ══════ --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-info-circle text-primary me-1"></i> Basic Info (One Time)
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Product Type <span class="text-danger">*</span></label>
                        <select name="product_type" class="form-select fw-semibold" required>
                            <option value="fg" {{ old('product_type', 'fg') === 'fg' ? 'selected' : '' }}>FG (Finished Goods)</option>
                            <option value="wip" {{ old('product_type') === 'wip' ? 'selected' : '' }}>WIP (Work in Progress)</option>
                        </select>
                        <small class="text-muted">WIP packing me show hoga.</small>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category_id" id="categorySelect" class="form-select">
                            <option value="">Select Category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Sub Category</label>
                        <select name="sub_category_id" id="subCategorySelect" class="form-select">
                            <option value="">Select Sub Category</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Brand</label>
                        <select name="brand_id" class="form-select">
                            <option value="">Select Brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" {{ old('brand_id') == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- ══════ MULTIPLE VARIANTS SECTION ══════ --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold mb-0"><i class="fas fa-layer-group text-success me-1"></i> Product Variants (Multiple Sizes / Packs)</h6>
                    <small class="text-muted">Har variant ka apna Name, Unit, Weight (gm/kg), Price, Cost, Opening Stock, Image &amp; Note set karein.</small>
                </div>
                <button type="button" class="btn btn-sm btn-primary fw-semibold" id="addVariantBtn">
                    <i class="fas fa-plus me-1"></i> Add Variant
                </button>
            </div>
            <div class="card-body">
                <input type="hidden" name="variant_default" id="variantDefaultInput" value="0">
                <div id="variantsContainer" class="d-flex flex-column gap-3">
                    {{-- First default variant row rendered by JS on load --}}
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a href="{{ route('product') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-success fw-semibold px-4">
                    <i class="fas fa-save me-1"></i> Save Product &amp; Variants
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    const userUnits = {!! json_encode($units->map(fn($u) => ['id' => $u->id, 'name' => $u->name])->values()) !!};
    let variantIdx = 0;

    function getUnitOptionsHtml(selectedVal) {
        let html = '<option value="">Select Unit...</option>';
        userUnits.forEach(function (u) {
            const val = String(u.name || '').toLowerCase();
            const sel = (val === String(selectedVal || '').toLowerCase()) ? ' selected' : '';
            html += `<option value="${val}"${sel}>${u.name}</option>`;
        });
        return html;
    }

    function addVariantRow(isFirst = false) {
        const idx = variantIdx++;
        const container = document.getElementById('variantsContainer');

        const div = document.createElement('div');
        div.className = 'variant-card p-3';
        div.setAttribute('data-idx', idx);
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary">Variant #${idx + 1}</span>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input variant-default-radio" type="radio" name="variant_default_radio" value="${idx}" ${isFirst ? 'checked' : ''}>
                        <label class="form-check-label small fw-semibold">Default</label>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger remove-variant-btn" ${isFirst ? 'style="display:none;"' : ''}>
                    <i class="fas fa-trash me-1"></i> Remove
                </button>
            </div>
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Variant Name <span class="text-danger">*</span></label>
                    <input type="text" name="variant_name[]" class="form-control form-control-sm" placeholder="e.g. Rs. 10 Sachet (12 Pcs)" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Unit Type <span class="text-danger">*</span></label>
                    <select name="variant_size_unit[]" class="form-select form-select-sm variant-unit-select" required>
                        ${getUnitOptionsHtml('')}
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Weight (gm / kg)</label>
                    <div class="input-group input-group-sm">
                        <input type="number" name="variant_size_value[]" min="0" step="any" class="form-control" value="0" placeholder="e.g. 50">
                        <div class="btn-group wt-toggle" role="group">
                            <input type="radio" class="btn-check" name="v_wt_unit_${idx}" id="v_gm_${idx}" value="gm" checked>
                            <label class="btn btn-outline-primary" for="v_gm_${idx}">gm</label>
                            <input type="radio" class="btn-check" name="v_wt_unit_${idx}" id="v_kg_${idx}" value="kg">
                            <label class="btn btn-outline-primary" for="v_kg_${idx}">kg</label>
                        </div>
                    </div>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold mb-1">Carton Qty</label>
                    <input type="number" min="1" step="1" class="form-control form-control-sm" value="12" placeholder="12">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Sale Price (PKR)</label>
                    <input type="number" name="variant_price[]" min="0" step="any" class="form-control form-control-sm" value="0" placeholder="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Cost Price (PKR)</label>
                    <input type="number" name="variant_cost_price[]" min="0" step="any" class="form-control form-control-sm" value="0" placeholder="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Opening Stock</label>
                    <input type="number" name="variant_stock[]" min="0" step="any" class="form-control form-control-sm" value="0" placeholder="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Barcode</label>
                    <input type="text" name="variant_barcode[]" class="form-control form-control-sm" placeholder="Auto if blank">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Product Image</label>
                    <input type="file" name="variant_image[]" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Note</label>
                    <input type="text" name="variant_note[]" class="form-control form-control-sm" placeholder="Optional variant note...">
                </div>
                <input type="hidden" name="variant_expiry_date[]" value="">
                <input type="hidden" name="variant_labour_cost[]" value="0">
            </div>
        `;
        container.appendChild(div);
        updateRemoveButtons();
    }

    function updateRemoveButtons() {
        const cards = document.querySelectorAll('#variantsContainer .variant-card');
        cards.forEach(c => {
            const btn = c.querySelector('.remove-variant-btn');
            if (btn) btn.style.display = cards.length > 1 ? '' : 'none';
        });
    }

    document.getElementById('addVariantBtn').addEventListener('click', function () {
        addVariantRow(false);
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-variant-btn');
        if (!btn) return;
        const cards = document.querySelectorAll('#variantsContainer .variant-card');
        if (cards.length > 1) {
            btn.closest('.variant-card').remove();
            updateRemoveButtons();
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('variant-default-radio')) {
            document.getElementById('variantDefaultInput').value = e.target.value;
        }
    });

    // Subcategories loader
    const categorySelect = document.getElementById('categorySelect');
    const subCategorySelect = document.getElementById('subCategorySelect');
    if (categorySelect && subCategorySelect) {
        categorySelect.addEventListener('change', function () {
            const catId = this.value;
            subCategorySelect.innerHTML = '<option value="">Loading...</option>';
            if (!catId) {
                subCategorySelect.innerHTML = '<option value="">Select Sub Category</option>';
                return;
            }
            fetch(`{{ url('/get-subcategories') }}/${catId}`)
                .then(r => r.json())
                .then(data => {
                    let html = '<option value="">Select Sub Category</option>';
                    (data || []).forEach(sc => {
                        html += `<option value="${sc.id}">${sc.name}</option>`;
                    });
                    subCategorySelect.innerHTML = html;
                })
                .catch(() => {
                    subCategorySelect.innerHTML = '<option value="">Select Sub Category</option>';
                });
        });
    }

    // Initialize with 1 default variant row
    addVariantRow(true);
</script>
@endsection
