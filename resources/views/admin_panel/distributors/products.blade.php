@extends('admin_panel.layout.app')

@section('content')
<style>
    .assign-prod-table .form-check-input {
        position: static !important;
        margin: 0 !important;
        float: none !important;
        width: 1.1rem;
        height: 1.1rem;
        vertical-align: middle;
        cursor: pointer;
    }
    .assign-prod-table .form-check-input:checked {
        background-color: #0f766e;
        border-color: #0f766e;
    }
    .assign-prod-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background-color: #f8f9fa;
    }
    .assign-prod-table tbody td {
        vertical-align: middle;
    }
    .assign-prod-row.is-selected {
        background-color: #f0fdfa;
    }
</style>

<div class="container-fluid py-4 px-3 px-md-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm text-white"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 55%, #0f766e 100%);">
        <div>
            <a href="{{ route('admin.distributors.index') }}" class="text-white-50 text-decoration-none small">
                <i class="fas fa-arrow-left me-1"></i> Back to Distributors
            </a>
            <h4 class="mb-0 mt-1 fw-bold text-white">Assigned Products: {{ $distributor->name }} ({{ $distributor->code }})</h4>
            <p class="mb-0 text-white-50 small">Select which products this distributor can see and order/purchase in the Distributor Portal</p>
        </div>
        <div>
            <span class="badge rounded-pill px-3 py-2 fs-6" style="background: rgba(20, 184, 166, 0.25); border: 1px solid rgba(20, 184, 166, 0.5); color: #5eead4;">
                <span id="selectedCountBadge">{{ count($assignedIds) }}</span> / {{ $products->count() }} Assigned
            </span>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
        <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <form action="{{ route('admin.distributors.products.sync', $distributor->id) }}" method="POST">
        @csrf
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="input-group input-group-sm" style="max-width: 320px;">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" id="productSearchInput" class="form-control" placeholder="Search product, category, brand..." oninput="filterProductRows()">
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="toggleAllVisible(true)">
                        <i class="fas fa-check-double me-1"></i> Select All
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="toggleAllVisible(false)">
                        <i class="fas fa-times me-1"></i> Clear All
                    </button>
                    <button type="submit" class="btn btn-sm text-white rounded-pill px-4 fw-semibold" style="background: #0f766e;">
                        <i class="fas fa-save me-1"></i> Save Assigned Products
                    </button>
                </div>
            </div>

            <div class="table-responsive" style="max-height: 65vh; overflow-y: auto;">
                <table class="table table-hover align-middle mb-0 assign-prod-table">
                    <thead class="table-light" style="font-size: 0.78rem; text-transform: uppercase;">
                        <tr>
                            <th class="text-center" style="width: 90px;">
                                <div class="d-inline-flex align-items-center justify-content-center gap-2">
                                    <input type="checkbox" id="selectAllProductsCb" class="form-check-input" title="Select / Clear all visible">
                                    <span>Assign</span>
                                </div>
                            </th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Unit</th>
                        </tr>
                    </thead>
                    <tbody id="assignProductsBody">
                        @forelse($products as $prod)
                        @php $isChecked = in_array($prod->id, $assignedIds); @endphp
                        <tr class="assign-prod-row {{ $isChecked ? 'is-selected' : '' }}" style="cursor: pointer;">
                            <td class="text-center">
                                <input type="checkbox" name="product_ids[]" value="{{ $prod->id }}"
                                       class="form-check-input prod-cb"
                                       {{ $isChecked ? 'checked' : '' }}>
                            </td>
                            <td class="fw-semibold text-dark">{{ $prod->item_name }}</td>
                            <td class="text-muted small">{{ $prod->category_relation->name ?? '-' }}</td>
                            <td class="text-muted small">{{ $prod->brand->name ?? '-' }}</td>
                            <td class="text-muted small">{{ $prod->unit->name ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No products found in catalog.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white py-3 d-flex justify-content-end">
                <button type="submit" class="btn text-white rounded-pill px-4 fw-semibold" style="background: #0f766e;">
                    <i class="fas fa-save me-1"></i> Save Assigned Products
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function getVisibleRows() {
    return Array.from(document.querySelectorAll('.assign-prod-row')).filter(row => row.style.display !== 'none');
}

function updateSelectedCount() {
    const allCbs = document.querySelectorAll('.prod-cb');
    const checkedCount = document.querySelectorAll('.prod-cb:checked').length;
    const badge = document.getElementById('selectedCountBadge');
    if (badge) {
        badge.textContent = checkedCount;
    }

    allCbs.forEach(cb => {
        const row = cb.closest('.assign-prod-row');
        if (row) {
            row.classList.toggle('is-selected', cb.checked);
        }
    });

    const master = document.getElementById('selectAllProductsCb');
    if (master) {
        const visibleRows = getVisibleRows();
        const visibleCbs = visibleRows.map(r => r.querySelector('.prod-cb')).filter(Boolean);
        const visibleChecked = visibleCbs.filter(cb => cb.checked).length;

        if (visibleCbs.length === 0) {
            master.checked = false;
            master.indeterminate = false;
        } else {
            master.checked = visibleChecked === visibleCbs.length;
            master.indeterminate = visibleChecked > 0 && visibleChecked < visibleCbs.length;
        }
    }
}

function toggleAllVisible(checked) {
    getVisibleRows().forEach(row => {
        const cb = row.querySelector('.prod-cb');
        if (cb) {
            cb.checked = checked;
        }
    });
    updateSelectedCount();
}

function filterProductRows() {
    const q = document.getElementById('productSearchInput').value.toLowerCase().trim();
    document.querySelectorAll('.assign-prod-row').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
    updateSelectedCount();
}

document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('assignProductsBody');
    const master = document.getElementById('selectAllProductsCb');

    if (master) {
        master.addEventListener('change', function () {
            toggleAllVisible(this.checked);
        });
    }

    if (tbody) {
        tbody.addEventListener('change', function (event) {
            if (event.target.classList.contains('prod-cb')) {
                updateSelectedCount();
            }
        });

        tbody.addEventListener('click', function (event) {
            if (event.target.closest('input[type="checkbox"], a, button, label')) {
                return;
            }
            const row = event.target.closest('.assign-prod-row');
            if (!row) return;
            const cb = row.querySelector('.prod-cb');
            if (!cb) return;
            cb.checked = !cb.checked;
            updateSelectedCount();
        });
    }

    updateSelectedCount();
});
</script>
@endsection
