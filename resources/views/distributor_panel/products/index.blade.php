@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                Distribution Catalog
            </span>
            <h4 class="mb-0 fw-bold text-white">My Distribution Products</h4>
            <p class="mb-0 text-white-50 small">Separate product catalog exclusively for your distribution setup (isolated from Shop products)</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('Portal Purchases Create')
            <a href="{{ route('distributor.purchases.create') }}" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fas fa-cart-plus me-1"></i> New Vendor Purchase
            </a>
            @endcan
            @can('Portal Products Create')
            <button type="button" class="btn btn-teal btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="fas fa-plus me-1"></i> Add Product
            </button>
            @endcan
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
        <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
        <i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger rounded-4 border-0 shadow-sm">
        <ul class="mb-0 small">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Search -->
    <form method="GET" action="{{ route('distributor.products.index') }}" class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search distribution product name or code...">
                    <button class="btn btn-teal" type="submit"><i class="fas fa-search"></i></button>
                    @if(request('search'))
                    <a href="{{ route('distributor.products.index') }}" class="btn btn-light">Reset</a>
                    @endif
                </div>
            </div>
            <div class="col-md-6 text-md-end text-muted small">
                Showing <strong>{{ $products->total() }}</strong> distribution product(s)
            </div>
        </div>
    </form>

    <!-- Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                    <tr>
                        <th class="ps-3">Code</th>
                        <th>Product Name</th>
                        <th>Category / Brand</th>
                        <th>Unit</th>
                        <th>Variants</th>
                        <th class="text-end">Wholesale Rate</th>
                        <th class="text-end">Sale Rate</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    @forelse($products as $prod)
                    <tr>
                        <td class="ps-3 font-monospace small fw-bold text-primary">{{ $prod->item_code ?: '-' }}</td>
                        <td class="fw-semibold text-dark">
                            {{ $prod->item_name }}
                            @if((int)$prod->distributor_id === (int)$distributor->id)
                                <span class="badge bg-success-subtle text-success ms-1" style="font-size: 0.68rem;">Own</span>
                            @else
                                <span class="badge bg-info-subtle text-info ms-1" style="font-size: 0.68rem;">Assigned</span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $prod->category_relation->name ?? '-' }}
                            {{ $prod->brand ? ' • ' . $prod->brand->name : '' }}
                        </td>
                        <td>{{ $prod->unit->name ?? '-' }}</td>
                        <td>
                            @if($prod->variants->isNotEmpty())
                                @foreach($prod->variants as $v)
                                <span class="badge bg-light text-dark border">{{ $v->variant_name ?? $v->name }}</span>
                                @endforeach
                            @else
                                <span class="text-muted small">Default</span>
                            @endif
                        </td>
                        <td class="text-end">Rs. {{ number_format((float)($prod->wholesale_price ?? 0), 2) }}</td>
                        <td class="text-end fw-semibold">Rs. {{ number_format((float)($prod->price ?? 0), 2) }}</td>
                        <td class="text-end pe-3 text-nowrap">
                            @if((int)$prod->distributor_id === (int)$distributor->id)
                            @can('Portal Products Edit')
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2"
                                    onclick="openEditProductModal({{ json_encode([
                                        'id' => $prod->id,
                                        'item_name' => $prod->item_name,
                                        'item_code' => $prod->item_code,
                                        'unit_id' => $prod->unit_id,
                                        'category_id' => $prod->category_id,
                                        'brand_id' => $prod->brand_id,
                                        'wholesale_price' => $prod->wholesale_price,
                                        'price' => $prod->price,
                                    ]) }})">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            @endcan
                            @can('Portal Products Delete')
                            <form action="{{ route('distributor.products.destroy', $prod->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete product {{ addslashes($prod->item_name) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                            @else
                            <span class="text-muted small">Managed by Admin</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fas fa-box-open fa-2x mb-2 opacity-50"></i>
                            <div>No distribution products added yet. Click <strong>Add Product</strong> to create your separate distribution products.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $products->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('distributor.products.store') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-box-open me-2 text-teal"></i> Add Distribution Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <label class="form-label fw-semibold small">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="item_name" class="form-control" required placeholder="e.g. Babiano Diaper">
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Item Code</label>
                        <input type="text" name="item_code" class="form-control" placeholder="Auto">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Select --</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Brand</label>
                        <select name="brand_id" class="form-select">
                            <option value="">-- Select --</option>
                            @foreach($brands as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Unit</label>
                        <select name="unit_id" class="form-select">
                            <option value="">-- Select --</option>
                            @foreach($units as $un)
                            <option value="{{ $un->id }}">{{ $un->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Variant / Size</label>
                        <input type="text" name="variant_name" class="form-control" placeholder="e.g. Large, Pack of 10">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Cost / Purchase Rate (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="cost_price" class="form-control" value="0">
                    </div>
                </div>
                <div class="row g-2 mb-0">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Wholesale Rate (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="wholesale_price" class="form-control" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Retail Sale Rate (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal rounded-pill px-4">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editProductForm" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-teal"></i> Edit Distribution Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <label class="form-label fw-semibold small">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="item_name" id="edit_p_name" class="form-control" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Item Code</label>
                        <input type="text" name="item_code" id="edit_p_code" class="form-control">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Category</label>
                        <select name="category_id" id="edit_p_cat" class="form-select">
                            <option value="">-- Select --</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Brand</label>
                        <select name="brand_id" id="edit_p_brand" class="form-select">
                            <option value="">-- Select --</option>
                            @foreach($brands as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold small">Unit</label>
                        <select name="unit_id" id="edit_p_unit" class="form-select">
                            <option value="">-- Select --</option>
                            @foreach($units as $un)
                            <option value="{{ $un->id }}">{{ $un->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-0">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Wholesale Rate (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="wholesale_price" id="edit_p_wholesale" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Retail Sale Rate (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="price" id="edit_p_price" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal rounded-pill px-4">Update Product</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditProductModal(p) {
    document.getElementById('editProductForm').action = "{{ url('distributor-portal/products') }}/" + p.id + "/update";
    document.getElementById('edit_p_name').value = p.item_name || '';
    document.getElementById('edit_p_code').value = p.item_code || '';
    document.getElementById('edit_p_cat').value = p.category_id || '';
    document.getElementById('edit_p_brand').value = p.brand_id || '';
    document.getElementById('edit_p_unit').value = p.unit_id || '';
    document.getElementById('edit_p_wholesale').value = p.wholesale_price ?? 0;
    document.getElementById('edit_p_price').value = p.price ?? 0;
    new bootstrap.Modal(document.getElementById('editProductModal')).show();
}
</script>
@endsection
