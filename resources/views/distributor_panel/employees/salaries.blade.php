@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('distributor.employees.index') }}" class="text-white-50 text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Employees
                </a>
                <span class="text-white-50">•</span>
                <span class="badge rounded-pill px-3 py-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                    {{ $employee->employee_code }}
                </span>
            </div>
            <h4 class="mb-0 mt-1 fw-bold text-white">{{ $employee->name }} — Salary History</h4>
            <p class="mb-0 text-white-50 small">
                {{ $employee->designation ?: 'Staff' }} • Monthly Salary: Rs. {{ number_format($employee->salary, 2) }}
            </p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end">
                <div class="small text-white-50">Total Paid</div>
                <div class="fs-4 fw-bold text-warning">Rs. {{ number_format($totalPaid, 2) }}</div>
            </div>
            <button type="button" class="btn btn-teal btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#paySalaryModal">
                <i class="fas fa-money-bill-wave me-1"></i> Pay Salary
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

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                    <tr>
                        <th class="ps-3">Voucher #</th>
                        <th>Payment Date</th>
                        <th>Salary Month</th>
                        <th>Account</th>
                        <th>Method</th>
                        <th>Notes</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    @forelse($salaries as $sal)
                    <tr>
                        <td class="ps-3 font-monospace fw-bold">{{ $sal->voucher_no }}</td>
                        <td>{{ $sal->payment_date ? $sal->payment_date->format('d M Y') : '-' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $sal->salary_month }}</span></td>
                        <td>{{ $sal->account->title ?? 'N/A' }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $sal->payment_method)) }}</td>
                        <td class="text-muted small">{{ $sal->notes ?: '-' }}</td>
                        <td class="text-end fw-bold text-success">Rs. {{ number_format($sal->amount, 2) }}</td>
                        <td class="text-end pe-3">
                            <form action="{{ route('distributor.employees.salary.destroy', $sal->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Reverse salary voucher {{ $sal->voucher_no }}? Amount will be refunded to account.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">
                                    <i class="fas fa-undo"></i> Reverse
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">No salary payments recorded for this employee yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($salaries->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $salaries->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Pay Salary Modal -->
<div class="modal fade" id="paySalaryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('distributor.employees.salary.store', $employee->id) }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-money-bill-wave me-2 text-success"></i> Pay {{ $employee->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Salary Month <span class="text-danger">*</span></label>
                        <input type="month" name="salary_month" class="form-control" value="{{ now()->format('Y-m') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Amount (Rs.) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $employee->salary > 0 ? number_format($employee->salary, 2, '.', '') : '' }}" required>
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
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Pay From Account <span class="text-danger">*</span></label>
                    <select name="account_id" class="form-select" required>
                        <option value="">-- Select Account --</option>
                        @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->title }} (Bal: Rs. {{ number_format($acc->opening_balance, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4">Pay Salary</button>
            </div>
        </form>
    </div>
</div>
@endsection
