@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm d-print-none"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('distributor.purchases.index') }}" class="text-white-50 text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Purchases
                </a>
                <span class="text-white-50">•</span>
                <span class="badge rounded-pill px-3 py-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                    {{ $purchase->invoice_no }}
                </span>
            </div>
            <h4 class="mb-0 mt-1 fw-bold text-white">Vendor Purchase Invoice</h4>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('distributor.purchases.edit', $purchase->id) }}" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
            <button onclick="window.print()" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <a href="{{ route('distributor.purchases.create') }}" class="btn btn-teal btn-sm rounded-pill px-3">
                <i class="fas fa-plus me-1"></i> New Purchase
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm d-print-none" role="alert">
        <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="row mb-4">
            <div class="col-md-6">
                <h5 class="fw-bold mb-1">{{ $distributor->name }}</h5>
                <div class="text-muted small">{{ $distributor->code }} • {{ $distributor->phone }}</div>
                <div class="text-muted small">{{ $distributor->address ?: $distributor->city }}</div>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <div class="fs-5 fw-bold font-monospace">{{ $purchase->invoice_no }}</div>
                <div class="text-muted small">Date: {{ $purchase->purchase_date ? $purchase->purchase_date->format('d M Y') : '-' }}</div>
                <div class="text-muted small">
                    Vendor: <strong class="text-dark">{{ $purchase->vendor->name ?? 'N/A' }}</strong>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Variant</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Scheme / T.O.</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-end">Disc %</th>
                        <th class="text-end">Disc / Unit</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchase->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="fw-semibold">{{ $item->product->item_name ?? 'Product #' . $item->product_id }}</td>
                        <td>{{ $item->variant->variant_name ?? $item->variant->name ?? 'Default' }}</td>
                        <td class="text-end">{{ number_format($item->qty, 2) }}</td>
                        <td class="text-end">
                            @if(($item->trade_offer ?? 0) > 0)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">+{{ number_format($item->trade_offer, 2) }} Free</span>
                            @else
                                <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td class="text-end">Rs. {{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end">{{ number_format($item->discount_percent ?? 0, 2) }}%</td>
                        <td class="text-end">Rs. {{ number_format($item->discount, 2) }}</td>
                        <td class="text-end fw-bold">Rs. {{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row mt-3">
            <div class="col-md-6">
                @if($purchase->notes)
                <div class="p-3 bg-light rounded-3 small">
                    <strong>Notes:</strong> {{ $purchase->notes }}
                </div>
                @endif
                @if($purchase->account)
                <div class="mt-2 small text-muted">
                    Paid via Account: <strong>{{ $purchase->account->title }}</strong>
                </div>
                @endif
            </div>
            <div class="col-md-6">
                <table class="table table-sm table-borderless ms-auto" style="max-width: 320px;">
                    <tr>
                        <td class="text-muted">Subtotal:</td>
                        <td class="text-end fw-semibold">Rs. {{ number_format($purchase->subtotal, 2) }}</td>
                    </tr>
                    @if($purchase->discount > 0)
                    <tr>
                        <td class="text-muted">Bill Discount:</td>
                        <td class="text-end text-success">- Rs. {{ number_format($purchase->discount, 2) }}</td>
                    </tr>
                    @endif
                    @if($purchase->extra_cost > 0)
                    <tr>
                        <td class="text-muted">Extra Cost:</td>
                        <td class="text-end">+ Rs. {{ number_format($purchase->extra_cost, 2) }}</td>
                    </tr>
                    @endif
                    <tr class="border-top">
                        <td class="fw-bold fs-5">Grand Total:</td>
                        <td class="text-end fw-bold fs-5">Rs. {{ number_format($purchase->grand_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Paid Amount:</td>
                        <td class="text-end text-success fw-semibold">Rs. {{ number_format($purchase->paid_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Due Balance:</td>
                        <td class="text-end {{ $purchase->due_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">Rs. {{ number_format($purchase->due_amount, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
