@extends('admin_panel.layout.app')

@section('title', 'Loans - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-bank me-2"></i>Employee Loans</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addLoanModal">
            <i class="bi bi-plus-lg me-1"></i> Issue Loan
        </button>
    </div>
</div>

@include('hr._filter_bar', ['employees' => $employees, 'searchLabel' => 'Search Name / Code', 'fromLabel' => 'Issued From', 'toLabel' => 'Issued To', 'resetUrl' => route('loans.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Employee</th>
                <th>Issue Date</th>
                <th>Loan Amount</th>
                <th>Monthly Installment</th>
                <th>Total Paid</th>
                <th>Remaining Balance</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($loans as $loan)
                <tr>
                    <td class="fw-semibold">{{ $loan->employee->full_name ?? '-' }}</td>
                    <td>{{ $loan->issue_date->format('d M Y') }}</td>
                    <td class="fw-bold">Rs. {{ number_format($loan->loan_amount, 2) }}</td>
                    <td>Rs. {{ number_format($loan->installment_amount, 2) }}</td>
                    <td class="text-success">Rs. {{ number_format($loan->total_paid, 2) }}</td>
                    <td class="text-danger fw-bold">Rs. {{ number_format($loan->remaining_balance, 2) }}</td>
                    <td><span class="badge {{ $loan->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($loan->status) }}</span></td>
                    <td class="text-end">
                        @if($loan->status === 'active')
                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#repayLoanModal{{ $loan->id }}" title="Record Repayment"><i class="bi bi-cash"></i></button>
                        @endif
                        <form action="{{ route('loans.destroy', $loan) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete loan?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="repayLoanModal{{ $loan->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('loans.repay', $loan) }}" method="POST" class="modal-content">
                            @csrf
                            <div class="modal-header"><h6 class="modal-title fw-bold">Record Loan Repayment</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2 small text-muted">Remaining Balance: <strong>Rs. {{ number_format($loan->remaining_balance, 2) }}</strong></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Amount *</label><input type="number" step="0.01" name="amount" class="form-control" max="{{ $loan->remaining_balance }}" value="{{ min($loan->installment_amount, $loan->remaining_balance) }}" required></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Date *</label><input type="date" name="repayment_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Notes</label><input type="text" name="notes" class="form-control"></div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-success btn-sm">Save Repayment</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No loans issued.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addLoanModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('loans.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Issue Loan</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Employee *</label>
                    <select name="employee_id" class="form-select" required>
                        @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->full_name }}</option>@endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Loan Amount *</label><input type="number" step="0.01" name="loan_amount" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Monthly Installment *</label><input type="number" step="0.01" name="installment_amount" class="form-control" required></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Issue Date *</label><input type="date" name="issue_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Reason</label><textarea name="reason" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Issue Loan</button></div>
        </form>
    </div>
</div>
</div>
@endsection

