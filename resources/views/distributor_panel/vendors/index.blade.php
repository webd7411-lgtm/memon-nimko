@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                Vendor Directory
            </span>
            <h4 class="mb-0 fw-bold text-white">Distributor Vendors</h4>
            <p class="mb-0 text-white-50 small">Manage suppliers, payable balances, and vendor payments</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('Portal Purchases Create')
            <a href="{{ route('distributor.purchases.create') }}" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fas fa-cart-plus me-1"></i> New Vendor Purchase
            </a>
            @endcan
            @can('Portal Vendors Create')
            <button type="button" class="btn btn-teal btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addVendorModal">
                <i class="fas fa-plus me-1"></i> Add Vendor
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

    <!-- Summary & Search -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small fw-semibold">Total Vendors</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $vendors->total() }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small fw-semibold">Total Payable to Vendors</div>
                <div class="fs-4 fw-bold {{ $totalPayable > 0 ? 'text-danger' : 'text-success' }} mt-1">
                    Rs. {{ number_format($totalPayable, 2) }}
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <form method="GET" action="{{ route('distributor.vendors.index') }}" class="card border-0 shadow-sm rounded-4 p-3 h-100 d-flex justify-content-center">
                <div class="input-group">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search vendor name, company, phone...">
                    <button class="btn btn-teal" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Vendors Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Vendor Name</th>
                        <th>Company</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th class="text-end">Payable Balance</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    @forelse($vendors as $idx => $v)
                    <tr>
                        <td class="ps-3 text-muted">{{ $vendors->firstItem() + $idx }}</td>
                        <td class="fw-semibold text-dark">{{ $v->name }}</td>
                        <td class="text-muted">{{ $v->company_name ?: '-' }}</td>
                        <td>{{ $v->phone ?: '-' }}</td>
                        <td class="text-muted small">{{ Str::limit($v->address ?: '-', 40) }}</td>
                        <td class="text-end fw-bold {{ $v->current_balance > 0 ? 'text-danger' : 'text-success' }}">
                            Rs. {{ number_format($v->current_balance, 2) }}
                        </td>
                        <td class="text-center">
                            <span class="badge rounded-pill {{ $v->status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ ucfirst($v->status) }}
                            </span>
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('distributor.vendors.ledger', $v->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="View Ledger">
                                <i class="fas fa-book"></i> Ledger
                            </a>
                            @can('Portal Vendors Payment')
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2"
                                    onclick="openPayModal({{ $v->id }}, '{{ addslashes($v->name) }}', {{ $v->current_balance }})">
                                <i class="fas fa-money-bill-wave"></i> Pay
                            </button>
                            @endcan
                            @can('Portal Vendors Edit')
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2"
                                    onclick="openEditModal({{ json_encode($v) }})">
                                <i class="fas fa-edit"></i>
                            </button>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fas fa-truck fa-2x mb-2 opacity-50"></i>
                            <div>No vendors found. Click <strong>Add Vendor</strong> to create your first supplier.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($vendors->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $vendors->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Add Vendor Modal -->
<div class="modal fade" id="addVendorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('distributor.vendors.store') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2 text-teal"></i> Add New Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Vendor Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Ali Traders">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Company Name</label>
                    <input type="text" name="company_name" class="form-control" placeholder="Optional">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="0300-1234567">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Opening Payable (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="opening_balance" class="form-control" value="0">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="Optional">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Optional"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal rounded-pill px-4">Save Vendor</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Vendor Modal -->
<div class="modal fade" id="editVendorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editVendorForm" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-teal"></i> Edit Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Vendor Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit_v_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Company Name</label>
                    <input type="text" name="company_name" id="edit_v_company" class="form-control">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Phone</label>
                        <input type="text" name="phone" id="edit_v_phone" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Status</label>
                        <select name="status" id="edit_v_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email</label>
                    <input type="email" name="email" id="edit_v_email" class="form-control">
                </div>
                @php
                    $vUser = Auth::user();
                    $canEditOpeningBalance = false;
                    if ($vUser) {
                        try {
                            $canEditOpeningBalance = ($vUser->email === 'admin@admin.com') || ($vUser->usertype === 'admin') || (method_exists($vUser, 'hasRole') && $vUser->hasRole(['Super Admin', 'super-admin']));
                        } catch (\Throwable $e) {
                            $canEditOpeningBalance = ($vUser->email === 'admin@admin.com') || ($vUser->usertype === 'admin');
                        }
                    }
                @endphp
                <div class="mb-3">
                    <label class="form-label fw-semibold small">
                        Opening Balance (Rs.)
                        @if(!$canEditOpeningBalance)
                            <span class="badge bg-secondary-subtle text-secondary ms-1">Admin Only</span>
                        @endif
                    </label>
                    <input type="number" step="0.01" min="0" name="opening_balance" id="edit_v_opening_balance" class="form-control {{ !$canEditOpeningBalance ? 'bg-light' : '' }}" placeholder="0.00" {{ !$canEditOpeningBalance ? 'readonly' : '' }}>
                    <div class="form-text small">
                        @if($canEditOpeningBalance)
                            Changing opening balance adjusts the vendor's current payable balance automatically.
                        @else
                            Only Admin can edit the opening balance.
                        @endif
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Address</label>
                    <textarea name="address" id="edit_v_address" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal rounded-pill px-4">Update Vendor</button>
            </div>
        </form>
    </div>
</div>

<!-- Pay Vendor Modal -->
<div class="modal fade" id="payVendorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="payVendorForm" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-money-bill-wave me-2 text-success"></i> Pay Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border rounded-3 py-2 mb-3">
                    <div class="small text-muted">Paying to: <strong id="pay_v_name" class="text-dark"></strong></div>
                    <div class="small text-muted">Current Payable: <strong id="pay_v_bal" class="text-danger"></strong></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Amount (Rs.) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="pay_v_amount" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" name="date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Pay From Account <span class="text-danger">*</span></label>
                        <select name="account_id" class="form-select" required>
                            <option value="">-- Select Account --</option>
                            @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->title }} (Rs. {{ number_format($acc->opening_balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Optional reference or remarks"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4">Record Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(vendor) {
    document.getElementById('editVendorForm').action = "{{ url('distributor-portal/vendors') }}/" + vendor.id + "/update";
    document.getElementById('edit_v_name').value = vendor.name || '';
    document.getElementById('edit_v_company').value = vendor.company_name || '';
    document.getElementById('edit_v_phone').value = vendor.phone || '';
    document.getElementById('edit_v_email').value = vendor.email || '';
    document.getElementById('edit_v_address').value = vendor.address || '';
    document.getElementById('edit_v_status').value = vendor.status || 'active';
    document.getElementById('edit_v_opening_balance').value = parseFloat(vendor.opening_balance || 0).toFixed(2);
    new bootstrap.Modal(document.getElementById('editVendorModal')).show();
}

function openPayModal(id, name, bal) {
    document.getElementById('payVendorForm').action = "{{ url('distributor-portal/vendors') }}/" + id + "/payment";
    document.getElementById('pay_v_name').textContent = name;
    document.getElementById('pay_v_bal').textContent = 'Rs. ' + Number(bal).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('pay_v_amount').value = bal > 0 ? Number(bal).toFixed(2) : '';
    new bootstrap.Modal(document.getElementById('payVendorModal')).show();
}
</script>
@endsection
