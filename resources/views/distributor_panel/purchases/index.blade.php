@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                Vendor Procurement
            </span>
            <h4 class="mb-0 fw-bold text-white">Vendor Purchases</h4>
            <p class="mb-0 text-white-50 small">Stock purchased from external vendors into your distributor inventory</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('Portal Vendors')
            <a href="{{ route('distributor.vendors.index') }}" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fas fa-truck me-1"></i> Manage Vendors
            </a>
            @endcan
            @can('Portal Purchases Create')
            <a href="{{ route('distributor.purchases.create') }}" class="btn btn-teal btn-sm rounded-pill px-3">
                <i class="fas fa-plus me-1"></i> New Vendor Purchase
            </a>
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

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">Total Purchases</div>
                <div class="fs-4 fw-bold text-dark mt-1">Rs. {{ number_format($totalPurchasesAmount, 2) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">Total Paid on Bills</div>
                <div class="fs-4 fw-bold text-success mt-1">Rs. {{ number_format($totalPaidAmount, 2) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small fw-semibold">Total Due on Bills</div>
                <div class="fs-4 fw-bold {{ $totalDueAmount > 0 ? 'text-danger' : 'text-success' }} mt-1">Rs. {{ number_format($totalDueAmount, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('distributor.purchases.index') }}" class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Invoice # or Vendor name...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Vendor</label>
                <select name="distributor_vendor_id" class="form-select">
                    <option value="">All Vendors</option>
                    @foreach($vendors as $v)
                    <option value="{{ $v->id }}" {{ request('distributor_vendor_id') == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">From</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted">To</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-teal rounded-pill px-3"><i class="fas fa-filter"></i></button>
                <a href="{{ route('distributor.purchases.index') }}" class="btn btn-light rounded-pill px-3">Reset</a>
            </div>
        </div>
    </form>

    <!-- Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                    <tr>
                        <th class="ps-3">Invoice #</th>
                        <th>Date</th>
                        <th>Vendor</th>
                        <th class="text-center">Items</th>
                        <th class="text-end">Grand Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Due</th>
                        <th class="text-center">Payment</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    @forelse($purchases as $p)
                    <tr>
                        <td class="ps-3 fw-bold font-monospace">
                            <a href="{{ route('distributor.purchases.show', $p->id) }}" class="text-decoration-none text-dark">{{ $p->invoice_no }}</a>
                        </td>
                        <td>{{ $p->purchase_date ? $p->purchase_date->format('d M Y') : '-' }}</td>
                        <td class="fw-semibold">{{ $p->vendor->name ?? 'N/A' }}</td>
                        @php $rowTO = (float) $p->items->sum('trade_offer'); @endphp
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $p->items->count() }}</span>
                            @if($rowTO > 0)
                                <div class="mt-1"><span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">+{{ number_format($rowTO, 0) }} Free</span></div>
                            @endif
                        </td>
                        <td class="text-end fw-bold">Rs. {{ number_format($p->grand_total, 2) }}</td>
                        <td class="text-end text-success">Rs. {{ number_format($p->paid_amount, 2) }}</td>
                        <td class="text-end {{ $p->due_amount > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">Rs. {{ number_format($p->due_amount, 2) }}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill {{ $p->payment_type === 'cash' ? 'bg-success-subtle text-success' : ($p->payment_type === 'partial' ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') }}">
                                {{ ucfirst($p->payment_type) }}
                            </span>
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('distributor.purchases.show', $p->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2">
                                <i class="fas fa-eye"></i> View
                            </a>
                            @can('Portal Purchases Edit')
                            <a href="{{ route('distributor.purchases.edit', $p->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            @endcan
                            @can('Portal Purchases Delete')
                            <form action="{{ route('distributor.purchases.destroy', $p->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete purchase {{ $p->invoice_no }}? This will reverse stock and vendor balance.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="fas fa-cart-arrow-down fa-2x mb-2 opacity-50"></i>
                            <div>No vendor purchases recorded yet.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($purchases->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $purchases->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
