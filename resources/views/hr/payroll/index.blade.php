@extends('admin_panel.layout.app')

@section('title', 'Payroll & Salary Advance - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')

<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
    <div>
        <h5 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2"></i>Payroll &amp; Salary Advance</h5>
        <div class="small text-white-50">View Salary, Exact Chutti Dates &amp; Deductions, Advances &amp; Pay from Account</div>
    </div>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        @can('Salary Advance')
        <button class="btn btn-warning btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addAdvanceModal">
            <i class="bi bi-plus-circle me-1"></i> New Salary Advance
        </button>
        @endcan
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#generatePayrollModal">
            <i class="bi bi-gear-fill me-1"></i> Generate Payroll
        </button>
    </div>
</div>

{{-- SHARED NAME + DATE FILTER BAR --}}
<div class="hr-card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Employee Name</label>
            <select name="employee_id" class="form-select form-select-sm hr-select2">
                <option value="">All Employees</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ ($employeeId ?? '') == $emp->id ? 'selected' : '' }}>{{ $emp->employee_code }} - {{ $emp->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Payroll Month</label>
            <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">From Date</label>
            <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate ?? '' }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">To Date</label>
            <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate ?? '' }}">
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('payroll.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            <a href="{{ route('salary-sheet.index', ['month' => $month, 'employee_id' => $employeeId ?? '']) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Sheet
            </a>
        </div>
    </form>
</div>

<ul class="nav nav-pills mb-3 gap-2 no-print" id="payrollTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-payrolls" type="button">
            <i class="bi bi-receipt me-1"></i> Monthly Payroll ({{ $payrolls->count() }})
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-advances" type="button">
            <i class="bi bi-wallet2 me-1"></i> Salary Advances ({{ $advances->where('status', 'active')->count() }} Active)
        </button>
    </li>
</ul>

<div class="tab-content">
    {{-- TAB 1: MONTHLY PAYROLL --}}
    <div class="tab-pane fade show active" id="tab-payrolls">
        <div class="hr-card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Month</th>
                        <th>Monthly Salary</th>
                        <th>Present / Earned</th>
                        <th>Chutti / Leave Ded.</th>
                        <th>Advance Ded.</th>
                        <th>Loan / Other Ded.</th>
                        <th>Net Salary</th>
                        <th>Paid</th>
                        <th>Due</th>
                        <th>Account</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($payrolls as $p)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $p->employee->full_name ?? '-' }}</div>
                                <div class="small text-muted">{{ $p->employee->employee_code ?? '' }} &middot; {{ $p->employee->department->name ?? '' }}</div>
                            </td>
                            <td>{{ $p->payroll_month }}</td>
                            <td class="fw-semibold">Rs. {{ number_format($p->gross_salary, 2) }}</td>
                            <td>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $p->present_days }} day(s)</span>
                                <div class="fw-bold text-primary small">Rs. {{ number_format($p->earned_salary, 2) }}</div>
                            </td>
                            <td class="text-danger">
                                Rs. {{ number_format($p->leave_deduction, 2) }}
                                @if(($p->absent_days + $p->unpaid_leave_days) > 0)
                                    <div class="small text-muted">{{ $p->absent_days + $p->unpaid_leave_days }} day(s)</div>
                                @endif
                            </td>
                            <td class="text-danger fw-semibold">Rs. {{ number_format($p->advance_deduction, 2) }}</td>
                            <td class="text-danger">Rs. {{ number_format($p->structure_deductions + $p->loan_deduction, 2) }}</td>
                            <td class="fw-bold text-primary">Rs. {{ number_format($p->net_salary, 2) }}</td>
                            <td class="fw-semibold text-success">Rs. {{ number_format($p->paid_amount, 2) }}</td>
                            <td class="fw-bold {{ $p->due_amount > 0 ? 'text-danger' : 'text-muted' }}">Rs. {{ number_format($p->due_amount, 2) }}</td>
                            <td class="small">{{ $p->paymentAccount->title ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $p->payment_status === 'paid' ? 'bg-success' : ($p->payment_status === 'partial' ? 'bg-info text-dark' : 'bg-warning text-dark') }}">
                                    {{ ucfirst($p->payment_status) }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-payroll-details"
                                    data-url="{{ route('payroll.details', $p) }}"
                                    title="Full Chutti & Salary Report">
                                    <i class="bi bi-file-earmark-text"></i> Details
                                </button>
                                @if($p->payment_status !== 'paid')
                                    <button type="button" class="btn btn-sm btn-success fw-semibold"
                                        data-bs-toggle="modal"
                                        data-bs-target="#paySalaryModal{{ $p->id }}"
                                        title="Pay Salary from Account">
                                        <i class="bi bi-cash me-1"></i>Pay
                                    </button>
                                @endif
                                @if($p->paid_amount > 0)
                                    <button type="button" class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editPaymentModal{{ $p->id }}"
                                        title="Edit Payment">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                @endif
                                <form action="{{ route('payroll.destroy', $p) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete payroll and reverse advance/account balances?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete &amp; Reverse"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="text-center text-muted py-4">No payroll generated for {{ $month }}. Click "Generate Payroll" to generate.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 2: SALARY ADVANCES --}}
    <div class="tab-pane fade" id="tab-advances">
        <div class="hr-card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Advance Date</th>
                        <th>Advance Amount</th>
                        <th>Deducted</th>
                        <th>Remaining Balance</th>
                        <th>Notes</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($advances as $adv)
                        <tr>
                            <td class="fw-semibold">{{ $adv->employee->full_name ?? '-' }}</td>
                            <td>{{ $adv->advance_date->format('d M Y') }}</td>
                            <td class="fw-bold">Rs. {{ number_format($adv->advance_amount, 2) }}</td>
                            <td class="text-success fw-semibold">Rs. {{ number_format($adv->total_recovered_amount, 2) }}</td>
                            <td class="text-danger fw-bold">Rs. {{ number_format($adv->remaining_advance_balance, 2) }}</td>
                            <td class="small text-muted">{{ $adv->notes ?? '-' }}</td>
                            <td><span class="badge {{ $adv->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $adv->status === 'completed' ? 'Deducted' : 'Pending' }}</span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAdvModal{{ $adv->id }}"><i class="bi bi-pencil"></i></button>
                                <form action="{{ route('payroll.advances.destroy', $adv) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete salary advance?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No salary advances recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- FULL SALARY & CHUTTI REPORT MODAL --}}
<div class="modal fade" id="payrollDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-file-earmark-bar-graph me-2"></i>Full Salary &amp; Chutti Report</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="payrollDetailsBody">
                <div class="text-center py-4 text-muted">Loading report...</div>
            </div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Report</button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- PAY SALARY MODALS --}}
@foreach($payrolls as $p)
    @php
        $remDue = max(0, round((float) $p->net_salary - (float) $p->paid_amount, 2));
    @endphp
    @if($p->payment_status !== 'paid' && $remDue > 0)
    <div class="modal fade" id="paySalaryModal{{ $p->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('payroll.mark_paid', $p) }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-cash-stack me-2"></i>Pay Salary - {{ $p->employee->full_name ?? '-' }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 rounded-3 mb-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Monthly Gross Salary:</span>
                            <strong class="text-dark">Rs. {{ number_format($p->gross_salary, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Earned Salary ({{ $p->present_days }} Present Days):</span>
                            <strong class="text-primary">Rs. {{ number_format($p->earned_salary, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Chutti / Absents ({{ $p->absent_days + $p->unpaid_leave_days }} days):</span>
                            <strong class="text-danger">- Rs. {{ number_format($p->leave_deduction, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Advance Deducted:</span>
                            <strong class="text-danger">- Rs. {{ number_format($p->advance_deduction, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Loan / Other Deductions:</span>
                            <strong class="text-danger">- Rs. {{ number_format($p->structure_deductions + $p->loan_deduction, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-2 mb-1">
                            <span class="fw-semibold">Net Salary:</span>
                            <span class="fw-bold text-primary">Rs. {{ number_format($p->net_salary, 2) }}</span>
                        </div>
                        @if($p->paid_amount > 0)
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Already Paid:</span>
                            <strong class="text-success">Rs. {{ number_format($p->paid_amount, 2) }}</strong>
                        </div>
                        @endif
                        <div class="d-flex justify-content-between border-top pt-2">
                            <span class="fw-bold">Remaining Due:</span>
                            <span class="fw-bold fs-5 text-success">Rs. {{ number_format($remDue, 2) }}</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pay Amount (Rs.) *</label>
                        <input type="number" step="0.01" min="0.01" max="{{ $remDue }}" name="pay_amount" class="form-control fw-bold" value="{{ $remDue }}" required>
                        <div class="form-text small">Enter full amount or partial amount (e.g. half now, remaining later).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pay From Account *</label>
                        <select name="payment_account_id" class="form-select" required>
                            <option value="">-- Select Cash / Bank Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->title }} (Bal: Rs. {{ number_format($acc->opening_balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold"><i class="bi bi-check-lg me-1"></i>Confirm &amp; Pay</button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endforeach

{{-- EDIT PAYMENT MODALS --}}
@foreach($payrolls as $p)
    @if($p->paid_amount > 0)
    <div class="modal fade" id="editPaymentModal{{ $p->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('payroll.update_payment', $p) }}" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Payment - {{ $p->employee->full_name ?? '-' }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2 small text-muted">Net Salary: <strong>Rs. {{ number_format($p->net_salary, 2) }}</strong></div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Paid Amount (Rs.) *</label>
                        <input type="number" step="0.01" min="0" max="{{ $p->net_salary }}" name="paid_amount" class="form-control fw-bold" value="{{ $p->paid_amount }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Paid From Account</label>
                        <select name="payment_account_id" class="form-select">
                            <option value="">-- Select Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ $p->payment_account_id == $acc->id ? 'selected' : '' }}>{{ $acc->title }} (Bal: Rs. {{ number_format($acc->opening_balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ $p->payment_date ? $p->payment_date->format('Y-m-d') : date('Y-m-d') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Update Payment</button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endforeach

{{-- EDIT ADVANCE MODALS --}}
@foreach($advances as $adv)
<div class="modal fade" id="editAdvModal{{ $adv->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('payroll.advances.update', $adv) }}" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Salary Advance</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Advance Amount (Rs.) *</label>
                    <input type="number" step="0.01" name="advance_amount" class="form-control" value="{{ $adv->advance_amount }}" required {{ $adv->status === 'completed' ? 'readonly' : '' }}>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Notes</label>
                    <textarea name="notes" class="form-control" rows="2">{{ $adv->notes }}</textarea>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
        </form>
    </div>
</div>
@endforeach

{{-- GENERATE PAYROLL MODAL --}}
<div class="modal fade" id="generatePayrollModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('payroll.generate') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Generate Monthly Payroll</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Payroll Month *</label>
                        <input type="month" name="payroll_month" id="genPayrollMonth" class="form-control" value="{{ $month }}" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Employee</label>
                        <select name="employee_id" id="genPayrollEmp" class="form-select">
                            <option value="">All Active Employees</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- LIVE SALARY BREAKDOWN PREVIEW + CHUTTI DATES --}}
                <div id="payrollPreviewBox" class="p-3 rounded-3 mb-3 d-none" style="background:#f8fafc;border:1px solid #cbd5e1;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-primary"><i class="bi bi-calculator me-1"></i>Salary &amp; Chutti Breakdown Preview</span>
                        <span class="badge bg-light text-dark border" id="pvPerDay">Per Day: Rs. 0.00</span>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Monthly Gross Salary:</span><strong id="pvGross">Rs. 0.00</strong></div>
                            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Present (<span id="pvPresentDays">0</span> days) Earned:</span><strong class="text-primary" id="pvEarned">Rs. 0.00</strong></div>
                            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Chutti / Absents (<span id="pvDays">0</span> days):</span><strong class="text-danger" id="pvLeaveDed">- Rs. 0.00</strong></div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Active Advance Deduction:</span><strong class="text-danger" id="pvAdvDed">- Rs. 0.00</strong></div>
                            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Loan / Other Deductions:</span><strong class="text-danger" id="pvOtherDed">- Rs. 0.00</strong></div>
                        </div>
                    </div>
                    <div id="pvChuttiTableWrap" class="mb-2 d-none">
                        <div class="small fw-semibold text-muted mb-1">Chutti Dates Details:</div>
                        <div class="table-responsive" style="max-height:140px;">
                            <table class="table table-sm table-bordered mb-0 bg-white">
                                <thead><tr><th>Date</th><th>Type</th><th>Day</th><th class="text-end">Cut Amount</th><th>Remarks</th></tr></thead>
                                <tbody id="pvChuttiRows"></tbody>
                            </table>
                        </div>
                    </div>
                    <div id="pvAdvanceTableWrap" class="mb-2 d-none">
                        <div class="small fw-semibold text-muted mb-1">Salary Advance Dates Details:</div>
                        <div class="table-responsive" style="max-height:140px;">
                            <table class="table table-sm table-bordered mb-0 bg-white">
                                <thead><tr><th>Advance Date</th><th class="text-end">Amount</th><th>Notes</th></tr></thead>
                                <tbody id="pvAdvanceRows"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2">
                        <span class="fw-bold">Net Salary:</span>
                        <strong class="text-primary fs-6" id="pvNet">Rs. 0.00</strong>
                    </div>
                    <div id="pvAlreadyPaidRow" class="d-none mt-1">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Already Paid:</span>
                            <strong class="text-success" id="pvAlreadyPaid">Rs. 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-1 mt-1">
                            <span class="fw-bold">Remaining Due:</span>
                            <strong class="fs-5 text-danger" id="pvRemainingDue">Rs. 0.00</strong>
                        </div>
                    </div>
                    <div id="pvPaidNotice" class="alert alert-success small py-2 px-3 mt-2 mb-0 d-none"></div>
                </div>
                <div id="payrollPreviewErr" class="alert alert-warning small d-none mb-3"></div>

                <div class="row g-2 mb-1">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Pay From Account (Optional - leave blank to pay later)</label>
                        <select name="payment_account_id" id="genPayAccount" class="form-select">
                            <option value="">-- Generate Only (Pay Later) --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->title }} (Bal: Rs. {{ number_format($acc->opening_balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5 d-none" id="genPayAmountWrap">
                        <label class="form-label small fw-semibold">Pay Amount (Rs.)</label>
                        <input type="number" step="0.01" min="0.01" name="pay_amount" id="genPayAmount" class="form-control fw-bold" placeholder="Enter amount to pay">
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Generate Payroll</button></div>
        </form>
    </div>
</div>

{{-- ADD SALARY ADVANCE MODAL --}}
@can('Salary Advance')
<div class="modal fade" id="addAdvanceModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('payroll.advances.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Employee Salary Advance</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Employee *</label>
                    <select name="employee_id" class="form-select" required>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Advance Amount (Rs.) *</label>
                        <input type="number" step="0.01" name="advance_amount" class="form-control" required placeholder="20000">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Advance Date *</label>
                        <input type="date" name="advance_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-warning btn-sm fw-bold">Save Advance</button></div>
        </form>
    </div>
</div>
@endcan

</div>
@endsection

@section('scripts')
<script>
(function() {
    function fmt(n) {
        return 'Rs. ' + Number(n || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function loadPayrollPreview() {
        var empId = document.getElementById('genPayrollEmp').value;
        var month = document.getElementById('genPayrollMonth').value;
        var box = document.getElementById('payrollPreviewBox');
        var err = document.getElementById('payrollPreviewErr');

        if (!empId || !month) {
            box.classList.add('d-none');
            err.classList.add('d-none');
            var genBtn = document.querySelector('#generatePayrollModal button[type="submit"]');
            if (genBtn) genBtn.disabled = false;
            return;
        }

        fetch("{{ route('payroll.preview') }}?employee_id=" + encodeURIComponent(empId) + "&payroll_month=" + encodeURIComponent(month))
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (!res.success) {
                    box.classList.add('d-none');
                    err.textContent = res.message || 'Unable to load preview.';
                    err.classList.remove('d-none');
                    return;
                }
                err.classList.add('d-none');
                var d = res.data;
                document.getElementById('pvGross').textContent = fmt(d.gross_salary);
                document.getElementById('pvPresentDays').textContent = d.present_days;
                document.getElementById('pvEarned').textContent = fmt(d.earned_salary);
                document.getElementById('pvPerDay').textContent = 'Per Day: ' + fmt(d.per_day_salary);
                document.getElementById('pvDays').textContent = d.effective_cut_days;
                document.getElementById('pvLeaveDed').textContent = '- ' + fmt(d.leave_deduction);
                document.getElementById('pvAdvDed').textContent = '- ' + fmt(d.advance_deduction);
                document.getElementById('pvOtherDed').textContent = '- ' + fmt(Number(d.loan_deduction) + Number(d.structure_deductions));
                document.getElementById('pvNet').textContent = fmt(d.net_salary);
                var alreadyRow = document.getElementById('pvAlreadyPaidRow');
                var paidNotice = document.getElementById('pvPaidNotice');
                var genSubmitBtn = document.querySelector('#generatePayrollModal button[type="submit"]');
                var payAmtInp = document.getElementById('genPayAmount');

                if (d.already_generated) {
                    alreadyRow.classList.remove('d-none');
                    document.getElementById('pvAlreadyPaid').textContent = fmt(d.already_paid);
                    document.getElementById('pvRemainingDue').textContent = fmt(d.remaining_due);
                    document.getElementById('pvRemainingDue').className = d.remaining_due > 0 ? 'fs-5 text-danger' : 'fs-5 text-success';

                    paidNotice.classList.remove('d-none');
                    if (d.remaining_due <= 0) {
                        paidNotice.className = 'alert alert-success small py-2 px-3 mt-2 mb-0';
                        paidNotice.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i><strong>Already Paid!</strong> Salary for this month is already paid (Due: Rs. 0.00).';
                    } else {
                        paidNotice.className = 'alert alert-warning small py-2 px-3 mt-2 mb-0';
                        paidNotice.innerHTML = '<i class="bi bi-info-circle-fill me-1"></i>Payroll already generated. Remaining Due is <strong>' + fmt(d.remaining_due) + '</strong> — use the <strong>Pay</strong> button on the table row to pay remaining due.';
                    }
                    if (genSubmitBtn) genSubmitBtn.disabled = true;
                } else {
                    alreadyRow.classList.add('d-none');
                    paidNotice.classList.add('d-none');
                    if (genSubmitBtn) genSubmitBtn.disabled = false;
                }

                if (payAmtInp) {
                    var targetAmt = d.already_generated ? d.remaining_due : d.net_salary;
                    payAmtInp.value = Number(targetAmt).toFixed(2);
                    payAmtInp.max = Number(targetAmt).toFixed(2);
                }

                var chuttiWrap = document.getElementById('pvChuttiTableWrap');
                var chuttiRows = document.getElementById('pvChuttiRows');
                chuttiRows.innerHTML = '';
                if (d.chutti_details && d.chutti_details.length > 0) {
                    d.chutti_details.forEach(function(item) {
                        chuttiRows.innerHTML += '<tr><td>' + item.date_formatted + '</td><td>' + item.type + '</td><td>' + item.days + '</td><td class="text-end text-danger">' + fmt(item.deduction) + '</td><td class="small text-muted">' + item.remarks + '</td></tr>';
                    });
                    chuttiWrap.classList.remove('d-none');
                } else {
                    chuttiWrap.classList.add('d-none');
                }

                var advWrap = document.getElementById('pvAdvanceTableWrap');
                var advRows = document.getElementById('pvAdvanceRows');
                advRows.innerHTML = '';
                if (d.advance_details && d.advance_details.length > 0) {
                    d.advance_details.forEach(function(a) {
                        advRows.innerHTML += '<tr><td>' + a.advance_date + '</td><td class="text-end text-danger fw-semibold">' + fmt(a.amount) + '</td><td class="small text-muted">' + (a.notes || '-') + '</td></tr>';
                    });
                    advWrap.classList.remove('d-none');
                } else {
                    advWrap.classList.add('d-none');
                }

                box.classList.remove('d-none');
            });
    }

    var empSel = document.getElementById('genPayrollEmp');
    var monthInp = document.getElementById('genPayrollMonth');
    var accSel = document.getElementById('genPayAccount');
    function toggleGenPayAmount() {
        var wrap = document.getElementById('genPayAmountWrap');
        var inp = document.getElementById('genPayAmount');
        if (!wrap || !accSel || !empSel) return;
        var show = Boolean(accSel.value && empSel.value);
        wrap.classList.toggle('d-none', !show);
        if (inp) inp.disabled = !show;
    }
    if (empSel) empSel.addEventListener('change', function() { loadPayrollPreview(); toggleGenPayAmount(); });
    if (monthInp) monthInp.addEventListener('change', loadPayrollPreview);
    if (accSel) accSel.addEventListener('change', toggleGenPayAmount);

    document.querySelectorAll('.btn-payroll-details').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var url = this.getAttribute('data-url');
            var body = document.getElementById('payrollDetailsBody');
            body.innerHTML = '<div class="text-center py-4 text-muted">Loading report...</div>';
            var modal = new bootstrap.Modal(document.getElementById('payrollDetailsModal'));
            modal.show();

            fetch(url)
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (!res.success) {
                        body.innerHTML = '<div class="alert alert-danger">Failed to load details.</div>';
                        return;
                    }
                    var p = res.payroll;
                    var chuttiHtml = '';
                    if (p.chutti_details && p.chutti_details.length > 0) {
                        p.chutti_details.forEach(function(c) {
                            chuttiHtml += '<tr><td>' + c.date_formatted + '</td><td><span class="badge bg-danger-subtle text-danger">' + c.type + '</span></td><td>' + c.days + '</td><td class="text-end text-danger fw-semibold">' + fmt(c.deduction) + '</td><td class="small text-muted">' + c.remarks + '</td></tr>';
                        });
                    } else {
                        chuttiHtml = '<tr><td colspan="5" class="text-center text-muted py-2">No absents or unpaid leaves in this month (0 Chutti).</td></tr>';
                    }

                    var advHtml = '';
                    if (p.advance_details && p.advance_details.length > 0) {
                        p.advance_details.forEach(function(a) {
                            advHtml += '<tr><td>' + a.advance_date + '</td><td class="text-end text-danger fw-semibold">' + fmt(a.amount) + '</td><td class="small text-muted">' + (a.notes || '-') + '</td></tr>';
                        });
                    } else {
                        advHtml = '<tr><td colspan="3" class="text-center text-muted py-2">No advance deducted.</td></tr>';
                    }

                    body.innerHTML = ''
                        + '<div class="row g-2 mb-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">'
                        + '  <div class="col-md-6"><div class="small text-muted">Employee</div><div class="fw-bold">' + p.employee_code + ' - ' + p.employee_name + '</div><div class="small text-muted">' + p.department + ' / ' + p.designation + '</div></div>'
                        + '  <div class="col-md-3"><div class="small text-muted">Payroll Month</div><div class="fw-bold">' + p.month + '</div><div class="small text-muted">Status: <strong>' + p.payment_status + '</strong></div></div>'
                        + '  <div class="col-md-3"><div class="small text-muted">Paid From Account</div><div class="fw-bold">' + p.payment_account + '</div><div class="small text-muted">Date: ' + p.payment_date + '</div></div>'
                        + '</div>'
                        + '<h6 class="fw-bold mb-2"><i class="bi bi-calendar-x me-1 text-danger"></i>Chutti / Absent Dates Breakdown (Per Day: ' + fmt(p.per_day_salary) + ')</h6>'
                        + '<div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Date</th><th>Type</th><th>Day Cut</th><th class="text-end">Amount Cut</th><th>Remarks</th></tr></thead><tbody>' + chuttiHtml + '</tbody></table></div>'
                        + '<h6 class="fw-bold mb-2"><i class="bi bi-wallet2 me-1 text-warning"></i>Salary Advance Deducted</h6>'
                        + '<div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Advance Date</th><th class="text-end">Deducted Amount</th><th>Notes</th></tr></thead><tbody>' + advHtml + '</tbody></table></div>'
                        + '<div class="p-3 rounded-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">'
                        + '  <div class="d-flex justify-content-between small mb-1"><span>Monthly Gross Salary:</span><strong>' + fmt(p.gross_salary) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-1"><span>Earned Salary (' + (p.present_days || 0) + ' Present Days):</span><strong class="text-primary">' + fmt(p.earned_salary) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-1 text-danger"><span>Total Chutti Deduction (' + (p.absent_days + p.unpaid_leave_days) + ' days):</span><strong>- ' + fmt(p.leave_deduction) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-1 text-danger"><span>Total Advance Deduction:</span><strong>- ' + fmt(p.advance_deduction) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-2 text-danger"><span>Loan / Structure Deductions:</span><strong>- ' + fmt(p.loan_deduction + p.structure_deductions) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between border-top pt-2"><span class="fw-bold fs-6">Final Net Salary:</span><span class="fw-bold fs-5 text-primary">' + fmt(p.net_salary) + '</span></div>'
                        + '  <div class="d-flex justify-content-between small mt-1"><span>Paid Amount:</span><strong class="text-success">' + fmt(p.paid_amount) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small"><span>Remaining Due:</span><strong class="text-danger">' + fmt(p.due_amount) + '</strong></div>'
                        + '</div>';
                });
        });
    });
})();
</script>
@endsection
