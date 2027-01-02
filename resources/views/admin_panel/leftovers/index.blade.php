@extends('admin_panel.layout.app')

@section('content')
<style>
    .lo-page { background:#f8fafc; min-height:100vh; padding-bottom:2.5rem; }
    .lo-hero { background:linear-gradient(135deg,#0f172a,#991b1b); color:#fff; border-radius:16px; padding:1.25rem 1.5rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
    .lo-hero h2 { margin:0; font-size:1.35rem; font-weight:800; }
    .lo-hero p { margin:.25rem 0 0; opacity:.8; font-size:.85rem; }
    .lo-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:.75rem; margin-bottom:1rem; }
    .lo-kpi { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.9rem 1rem; box-shadow:0 2px 10px rgba(15,23,42,.04); }
    .lo-kpi-label { font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:#64748b; font-weight:700; }
    .lo-kpi-val { font-size:1.5rem; font-weight:800; color:#0f172a; line-height:1.2; }
    .lo-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; box-shadow:0 2px 12px rgba(15,23,42,.04); }
    .lo-card-body { padding:1rem 1.1rem; }
    .lo-table th { background:#f8fafc; font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; padding:.7rem .75rem; white-space:nowrap; }
    .lo-table td { padding:.7rem .75rem; vertical-align:middle; font-size:.84rem; border-bottom:1px solid #f1f5f9; }
    .lo-badge { padding:4px 10px; border-radius:20px; font-size:.72rem; font-weight:700; display:inline-block; }
    .lo-badge.available { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
    .lo-badge.reused { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
    .lo-badge.disposed { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
    .lo-btn { border:none; border-radius:8px; font-weight:700; font-size:.8rem; padding:.45rem .9rem; cursor:pointer; display:inline-flex; align-items:center; gap:.35rem; text-decoration:none; }
    .lo-btn-primary { background:#b91c1c; color:#fff; }
    .lo-btn-light { background:#fff; color:#0f172a; border:1px solid #e2e8f0; }
    .lo-btn-sm { padding:.3rem .55rem; font-size:.72rem; }
</style>

<div class="lo-page">
    <div class="container-fluid px-3 px-md-4 py-3">
        <div class="lo-hero">
            <div>
                <h2><i class="bi bi-archive me-2"></i>Leftover Ledger</h2>
                <p>Production / packing se bachi hui qty — department aur batch wise, status ke sath.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('production.batch-routing.index') }}" class="lo-btn lo-btn-light">
                    <i class="bi bi-diagram-3"></i> Batch Routing
                </a>
                <button type="button" class="lo-btn lo-btn-primary" data-bs-toggle="modal" data-bs-target="#addLeftoverModal">
                    <i class="bi bi-plus-lg"></i> Add Leftover
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif

        <div class="lo-kpi-grid">
            <div class="lo-kpi">
                <div class="lo-kpi-label">Available Entries</div>
                <div class="lo-kpi-val text-success">{{ $summary['available_entries'] }}</div>
            </div>
            <div class="lo-kpi">
                <div class="lo-kpi-label">Available Qty</div>
                <div class="lo-kpi-val">{{ number_format($summary['available_qty'], 2) }}</div>
            </div>
            <div class="lo-kpi">
                <div class="lo-kpi-label">Reused Entries</div>
                <div class="lo-kpi-val text-primary">{{ $summary['reused_entries'] }}</div>
            </div>
            <div class="lo-kpi">
                <div class="lo-kpi-label">Disposed Entries</div>
                <div class="lo-kpi-val text-danger">{{ $summary['disposed_entries'] }}</div>
            </div>
        </div>

        <div class="lo-card mb-3">
            <div class="lo-card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold mb-1">Search</label>
                        <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Leftover no / batch / product">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="all">All</option>
                            @foreach(\App\Models\ProductionLeftover::STATUSES as $key => $label)
                                <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">Department</label>
                        <select name="department_id" class="form-select form-select-sm">
                            <option value="">All</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ (string) request('department_id') === (string) $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">From</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">To</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                    </div>
                    <div class="col-md-1 d-grid">
                        <button class="btn btn-sm btn-dark">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="lo-card">
            <div class="table-responsive">
                <table class="table lo-table mb-0">
                    <thead>
                        <tr>
                            <th>Leftover #</th>
                            <th>Date</th>
                            <th>Batch</th>
                            <th>Product</th>
                            <th>Department</th>
                            <th class="text-end">Total Qty</th>
                            <th class="text-end">Used</th>
                            <th class="text-end">Remaining</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Notes</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leftovers as $row)
                            <tr>
                                <td class="fw-bold">{{ $row->leftover_no }}</td>
                                <td>{{ $row->leftover_date ? $row->leftover_date->format('d M Y') : $row->created_at?->format('d M Y') }}</td>
                                <td>{{ $row->batch_no ?: '—' }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $row->product->item_name ?? 'Deleted Product' }}</div>
                                    @if($row->variant)
                                        <small class="text-muted">{{ $row->variant->size_label ?: $row->variant->variant_name }}</small>
                                    @endif
                                </td>
                                <td>{{ $row->department->name ?? '—' }}</td>
                                <td class="text-end fw-bold">{{ rtrim(rtrim(number_format($row->qty, 3), '0'), '.') }} {{ $row->unit }}</td>
                                <td class="text-end text-primary fw-semibold">{{ rtrim(rtrim(number_format($row->used_qty ?? 0, 3), '0'), '.') }} {{ $row->unit }}</td>
                                <td class="text-end text-success fw-bold">{{ rtrim(rtrim(number_format($row->remainingQty(), 3), '0'), '.') }} {{ $row->unit }}</td>
                                <td>{{ $row->reasonLabel() }}</td>
                                <td><span class="lo-badge {{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                                <td class="small text-muted" style="max-width:220px;">{{ $row->notes ?: '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('leftovers.status', $row->id) }}" class="d-flex gap-1 align-items-center">
                                        @csrf
                                        <select name="status" class="form-select form-select-sm" style="min-width:110px;">
                                            @foreach(\App\Models\ProductionLeftover::STATUSES as $key => $label)
                                                <option value="{{ $key }}" {{ $row->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="lo-btn lo-btn-light lo-btn-sm" title="Update status"><i class="bi bi-check2"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    Abhi koi leftover entry nahi hai. Batch Routing se "Leftover" button use karein.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addLeftoverModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:12px;border:none;">
            <div class="modal-header" style="background:#0f172a;color:#fff;">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2"></i>Add Leftover Entry</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('leftovers.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Date</label>
                            <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Product</label>
                            <select name="product_id" class="form-select" required>
                                <option value="">Select product...</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->item_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Department</label>
                            <select name="department_id" class="form-select">
                                <option value="">—</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Batch (optional)</label>
                            <select name="batch_id" class="form-select">
                                <option value="">—</option>
                                @foreach(\App\Models\ProductionBatch::orderByDesc('id')->limit(200)->get() as $batch)
                                    <option value="{{ $batch->id }}">{{ $batch->batch_no }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Qty</label>
                            <input type="number" name="qty" class="form-control" step="0.001" min="0.001" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Reason</label>
                            <select name="reason" class="form-select">
                                @foreach(\App\Models\ProductionLeftover::REASONS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Status</label>
                            <select name="status" class="form-select">
                                @foreach(\App\Models\ProductionLeftover::STATUSES as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional detail..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-danger fw-bold">Save to Ledger</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
