@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('distributor.vendors.index') }}" class="text-white-50 text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Vendors
                </a>
                <span class="text-white-50">•</span>
                <span class="badge rounded-pill px-3 py-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                    Vendor Ledger
                </span>
            </div>
            <h4 class="mb-0 mt-1 fw-bold text-white">{{ $vendor->name }}</h4>
            <p class="mb-0 text-white-50 small">
                {{ $vendor->company_name ? $vendor->company_name . ' • ' : '' }}
                {{ $vendor->phone ?: 'No phone' }}
            </p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end">
                <div class="small text-white-50">Current Payable Balance</div>
                <div class="fs-4 fw-bold text-warning">Rs. {{ number_format($vendor->current_balance, 2) }}</div>
            </div>
            <button type="button" class="btn btn-teal btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#payVendorModal">
                <i class="fas fa-money-bill-wave me-1"></i> Pay Vendor
            </button>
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

    <!-- Date Filter -->
    <form method="GET" action="{{ route('distributor.vendors.ledger', $vendor->id) }}" class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">From Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">To Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-teal rounded-pill px-3"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="{{ route('distributor.vendors.ledger', $vendor->id) }}" class="btn btn-light rounded-pill px-3">Reset</a>
            </div>
        </div>
    </form>

    <!-- Ledger Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                    <tr>
                        <th class="ps-3">Date</th>
                        <th>Type</th>
                        <th>Reference</th>
                        <th>Description</th>
                        <th class="text-end">Debit (Paid)</th>
                        <th class="text-end">Credit (Bill)</th>
                        <th class="text-end pe-3">Balance</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    @forelse($ledgers as $row)
                    <tr>
                        <td class="ps-3 text-nowrap">{{ $row->date ? $row->date->format('d M Y') : '-' }}</td>
                        <td>
                            <span class="badge rounded-pill {{ $row->type === 'payment' ? 'bg-success-subtle text-success' : ($row->type === 'purchase' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary') }}">
                                {{ ucwords(str_replace('_', ' ', $row->type)) }}
                            </span>
                        </td>
                        <td class="font-monospace small">{{ $row->reference_no ?: '-' }}</td>
                        <td>{{ $row->description }}</td>
                        <td class="text-end text-success fw-semibold">
                            {{ $row->debit > 0 ? 'Rs. ' . number_format($row->debit, 2) : '-' }}
                        </td>
                        <td class="text-end text-danger fw-semibold">
                            {{ $row->credit > 0 ? 'Rs. ' . number_format($row->credit, 2) : '-' }}
                        </td>
                        <td class="text-end pe-3 fw-bold">Rs. {{ number_format($row->balance, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">No ledger entries found for this vendor.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($ledgers->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $ledgers->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Pay Vendor Modal -->
<div class="modal fade" id="payVendorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('distributor.vendors.payment.store', $vendor->id) }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-money-bill-wave me-2 text-success"></i> Pay {{ $vendor->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Amount (Rs.) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $vendor->current_balance > 0 ? number_format($vendor->current_balance, 2, '.', '') : '' }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Date <span class="text-danger">*</span></label>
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
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4">Record Payment</button>
            </div>
        </form>
    </div>
</div>
@endsection
