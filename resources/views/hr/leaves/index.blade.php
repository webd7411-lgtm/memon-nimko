@extends('admin_panel.layout.app')

@section('title', 'Leaves - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-calendar2-minus me-2"></i>Leaves</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addLeaveModal">
            <i class="bi bi-plus-lg me-1"></i> Apply Leave
        </button>
    </div>
</div>

@include('hr._filter_bar', ['employees' => $employees, 'searchLabel' => 'Search Name / Code', 'fromLabel' => 'Start From', 'toLabel' => 'End To', 'resetUrl' => route('leaves.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Employee</th>
                <th>Type</th>
                <th>From</th>
                <th>To</th>
                <th>Days</th>
                <th>Deduction (Rs.)</th>
                <th>Reason</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($leaves as $lv)
                <tr>
                    <td class="fw-semibold">{{ $lv->employee->full_name ?? '-' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst($lv->leave_type) }}</span></td>
                    <td>{{ $lv->start_date->format('d M Y') }}</td>
                    <td>{{ $lv->end_date->format('d M Y') }}</td>
                    <td class="fw-bold">{{ $lv->total_days }}</td>
                    <td class="text-danger fw-semibold">
                        @if($lv->deduction_amount !== null)
                            Rs. {{ number_format($lv->deduction_amount, 2) }}
                        @elseif($lv->leave_type === 'unpaid')
                            <span class="badge bg-light text-dark border">Auto (Per Day)</span>
                        @else
                            <span class="text-muted">Rs. 0.00</span>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $lv->reason ?? '-' }}</td>
                    <td>
                        <span class="badge {{ $lv->status === 'approved' ? 'bg-success' : ($lv->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                            {{ ucfirst($lv->status) }}
                        </span>
                    </td>
                    <td class="text-end">
                        @if($lv->status === 'pending')
                            <form action="{{ route('leaves.approve', $lv) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-success" title="Approve"><i class="bi bi-check-lg"></i></button>
                            </form>
                            <form action="{{ route('leaves.reject', $lv) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-warning" title="Reject"><i class="bi bi-x-lg"></i></button>
                            </form>
                        @endif
                        <form action="{{ route('leaves.destroy', $lv) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete leave?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No leave requests found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addLeaveModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('leaves.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Apply Leave</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Employee *</label>
                    <select name="employee_id" class="form-select" required>
                        @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->full_name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Leave Type *</label>
                    <select name="leave_type" class="form-select">
                        <option value="casual">Casual</option>
                        <option value="sick">Sick</option>
                        <option value="annual">Annual</option>
                        <option value="unpaid">Unpaid</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Start Date *</label><input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">End Date *</label><input type="date" name="end_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Chutti Deduction Amount (Rs.)</label>
                    <input type="number" step="0.01" min="0" name="deduction_amount" class="form-control" placeholder="Leave blank for Auto (or enter e.g. 1500, 0 for paid)">
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Reason</label><textarea name="reason" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Submit</button></div>
        </form>
    </div>
</div>
</div>
@endsection

