@extends('admin_panel.layout.app')

@section('title', 'Salary Sheet - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')

<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
    <div>
        <h5 class="fw-bold mb-0"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Monthly Salary Sheet &amp; Due Report ({{ $month }})</h5>
        <div class="small text-white-50">All Employees: Salary, Chutti Dates, Advance Dates, Paid &amp; Remaining Due</div>
    </div>
    <button onclick="window.print()" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-printer me-1"></i> Print Salary Sheet</button>
</div>

<div class="row g-3 mb-3 no-print">
    <div class="col-6 col-md-3">
        <div class="hr-card p-3">
            <div class="text-muted small fw-semibold">Total Earned (Present)</div>
            <div class="fs-5 fw-bold text-dark mt-1">Rs. {{ number_format($rows->sum('earned_salary'), 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hr-card p-3">
            <div class="text-muted small fw-semibold">Total Net Payable</div>
            <div class="fs-5 fw-bold text-primary mt-1">Rs. {{ number_format($rows->sum('net_salary'), 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hr-card p-3">
            <div class="text-muted small fw-semibold">Total Paid</div>
            <div class="fs-5 fw-bold text-success mt-1">Rs. {{ number_format($rows->sum('paid_amount'), 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hr-card p-3">
            <div class="text-muted small fw-semibold">Total Remaining Due</div>
            <div class="fs-5 fw-bold text-danger mt-1">Rs. {{ number_format($rows->sum('due_amount'), 2) }}</div>
        </div>
    </div>
</div>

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
            <label class="form-label small fw-semibold">Department</label>
            <select name="department_id" class="form-select form-select-sm">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" {{ ($departmentId ?? '') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Payment Status</label>
            <select name="payment_status" class="form-select form-select-sm">
                <option value="">All Employees</option>
                <option value="due" {{ ($paymentStatus ?? '') === 'due' ? 'selected' : '' }}>Payment Due / Pending</option>
                <option value="paid" {{ ($paymentStatus ?? '') === 'paid' ? 'selected' : '' }}>Paid Only</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Month</label>
            <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Load Sheet</button>
            <a href="{{ route('salary-sheet.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="hr-card p-3">
    <div class="text-center mb-3 d-none d-print-block">
        <h4 class="fw-bold mb-0">HR Management - Monthly Salary Sheet</h4>
        <div class="text-muted">Month: {{ $month }}</div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm align-middle mb-0">
            <thead>
            <tr>
                <th>Employee</th>
                <th>Department</th>
                <th class="text-end">Monthly Salary</th>
                <th class="text-end">Present / Earned</th>
                <th class="text-end">Chutti / Leave Ded.</th>
                <th class="text-end">Advance &amp; Dates</th>
                <th class="text-end">Net Salary</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Remaining Due</th>
                <th>Account</th>
                <th>Status</th>
                <th class="text-end no-print">Report</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $r->employee->full_name }}</div>
                        <div class="small text-muted">{{ $r->employee->employee_code }}</div>
                    </td>
                    <td>{{ $r->employee->department->name ?? '-' }}</td>
                    <td class="text-end fw-semibold">Rs. {{ number_format($r->gross_salary, 2) }}</td>
                    <td class="text-end">
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $r->present_days }} day(s)</span>
                        <div class="fw-bold text-primary">Rs. {{ number_format($r->earned_salary, 2) }}</div>
                    </td>
                    <td class="text-end text-danger">
                        Rs. {{ number_format($r->leave_deduction, 2) }}
                        @if($r->chutti_days > 0)
                            <div class="small text-muted">{{ $r->chutti_days }} day(s)</div>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="text-danger fw-semibold">Rs. {{ number_format($r->advance_deduction, 2) }}</div>
                        @foreach($r->advance_items as $ai)
                            <div class="small text-muted">{{ $ai['date'] }}: Rs. {{ number_format($ai['amount'], 0) }}</div>
                        @endforeach
                    </td>
                    <td class="text-end fw-bold text-primary">Rs. {{ number_format($r->net_salary, 2) }}</td>
                    <td class="text-end fw-semibold text-success">Rs. {{ number_format($r->paid_amount, 2) }}</td>
                    <td class="text-end fw-bold {{ $r->due_amount > 0 ? 'text-danger' : 'text-muted' }}">Rs. {{ number_format($r->due_amount, 2) }}</td>
                    <td class="small">{{ $r->account_title }}</td>
                    <td>
                        @php
                            $badgeClass = match($r->status) {
                                'paid' => 'bg-success',
                                'partial' => 'bg-info text-dark',
                                'generated' => 'bg-warning text-dark',
                                'pending' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                default => 'bg-secondary',
                            };
                            $statusLabel = match($r->status) {
                                'paid' => 'Paid',
                                'partial' => 'Partial',
                                'generated' => 'Unpaid (Generated)',
                                'pending' => 'Pending (Not Generated)',
                                default => 'No Salary Set',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                    </td>
                    <td class="text-end no-print text-nowrap">
                        @if($r->status !== 'no_structure')
                            <button type="button" class="btn btn-sm btn-outline-primary btn-sheet-details"
                                data-payroll-url="{{ $r->payroll_id ? route('payroll.details', $r->payroll_id) : '' }}"
                                data-preview-url="{{ route('payroll.preview', ['employee_id' => $r->employee->id, 'payroll_month' => $month]) }}">
                                <i class="bi bi-file-earmark-text"></i> Details
                            </button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="12" class="text-center text-muted py-4">No employees found.</td></tr>
            @endforelse
            </tbody>
            @if($rows->count() > 0)
            <tfoot>
            <tr class="table-light fw-bold">
                <td colspan="2" class="text-end">Totals:</td>
                <td class="text-end">Rs. {{ number_format($rows->sum('gross_salary'), 2) }}</td>
                <td class="text-end text-primary">Rs. {{ number_format($rows->sum('earned_salary'), 2) }}</td>
                <td class="text-end text-danger">Rs. {{ number_format($rows->sum('leave_deduction'), 2) }}</td>
                <td class="text-end text-danger">Rs. {{ number_format($rows->sum('advance_deduction'), 2) }}</td>
                <td class="text-end text-primary">Rs. {{ number_format($rows->sum('net_salary'), 2) }}</td>
                <td class="text-end text-success">Rs. {{ number_format($rows->sum('paid_amount'), 2) }}</td>
                <td class="text-end text-danger">Rs. {{ number_format($rows->sum('due_amount'), 2) }}</td>
                <td colspan="3"></td>
            </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- FULL REPORT MODAL --}}
<div class="modal fade" id="sheetDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-file-earmark-bar-graph me-2"></i>Full Salary, Chutti &amp; Advance Report</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sheetDetailsBody">
                <div class="text-center py-4 text-muted">Loading report...</div>
            </div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@section('scripts')
<script>
(function() {
    function fmt(n) {
        return 'Rs. ' + Number(n || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    document.querySelectorAll('.btn-sheet-details').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var payrollUrl = this.getAttribute('data-payroll-url');
            var previewUrl = this.getAttribute('data-preview-url');
            var url = payrollUrl || previewUrl;
            var body = document.getElementById('sheetDetailsBody');
            body.innerHTML = '<div class="text-center py-4 text-muted">Loading report...</div>';
            new bootstrap.Modal(document.getElementById('sheetDetailsModal')).show();

            fetch(url)
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (!res.success) {
                        body.innerHTML = '<div class="alert alert-warning">' + (res.message || 'Unable to load details.') + '</div>';
                        return;
                    }
                    var p = res.payroll || res.data;
                    var empName = res.payroll ? (p.employee_code + ' - ' + p.employee_name) : res.employee_name;
                    var dept = res.payroll ? (p.department + ' / ' + p.designation) : (res.department + ' / ' + res.designation);
                    var chuttiList = p.chutti_details || [];
                    var advList = p.advance_details || [];

                    var chuttiHtml = chuttiList.length
                        ? chuttiList.map(function(c) {
                            return '<tr><td>' + c.date_formatted + '</td><td><span class="badge bg-danger-subtle text-danger">' + c.type + '</span></td><td>' + c.days + '</td><td class="text-end text-danger fw-semibold">' + fmt(c.deduction) + '</td><td class="small text-muted">' + c.remarks + '</td></tr>';
                        }).join('')
                        : '<tr><td colspan="5" class="text-center text-muted py-2">No absents or unpaid leaves in this month.</td></tr>';

                    var advHtml = advList.length
                        ? advList.map(function(a) {
                            return '<tr><td>' + a.advance_date + '</td><td class="text-end text-danger fw-semibold">' + fmt(a.amount) + '</td><td class="small text-muted">' + (a.notes || '-') + '</td></tr>';
                        }).join('')
                        : '<tr><td colspan="3" class="text-center text-muted py-2">No advance taken.</td></tr>';

                    var paidAmt = res.payroll ? p.paid_amount : 0;
                    var dueAmt = res.payroll ? p.due_amount : p.net_salary;

                    body.innerHTML = ''
                        + '<div class="row g-2 mb-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">'
                        + '  <div class="col-md-6"><div class="small text-muted">Employee</div><div class="fw-bold">' + empName + '</div><div class="small text-muted">' + dept + '</div></div>'
                        + '  <div class="col-md-3"><div class="small text-muted">Month</div><div class="fw-bold">{{ $month }}</div><div class="small text-muted">Status: <strong>' + (p.payment_status || 'Pending') + '</strong></div></div>'
                        + '  <div class="col-md-3"><div class="small text-muted">Paid Account</div><div class="fw-bold">' + (p.payment_account || '-') + '</div><div class="small text-muted">Date: ' + (p.payment_date || '-') + '</div></div>'
                        + '</div>'
                        + '<h6 class="fw-bold mb-2"><i class="bi bi-calendar-x me-1 text-danger"></i>Chutti / Absent Dates Breakdown (Per Day: ' + fmt(p.per_day_salary) + ')</h6>'
                        + '<div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Date</th><th>Type</th><th>Day Cut</th><th class="text-end">Amount Cut</th><th>Remarks</th></tr></thead><tbody>' + chuttiHtml + '</tbody></table></div>'
                        + '<h6 class="fw-bold mb-2"><i class="bi bi-wallet2 me-1 text-warning"></i>Salary Advance Dates Breakdown</h6>'
                        + '<div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Advance Date</th><th class="text-end">Amount</th><th>Notes</th></tr></thead><tbody>' + advHtml + '</tbody></table></div>'
                        + '<div class="p-3 rounded-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">'
                        + '  <div class="d-flex justify-content-between small mb-1"><span>Monthly Gross Salary:</span><strong>' + fmt(p.gross_salary) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-1"><span>Earned Salary (' + (p.present_days || 0) + ' Present Days):</span><strong class="text-primary">' + fmt(p.earned_salary) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-1 text-danger"><span>Total Chutti Deduction:</span><strong>- ' + fmt(p.leave_deduction) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-1 text-danger"><span>Total Advance Deduction:</span><strong>- ' + fmt(p.advance_deduction) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small mb-2 text-danger"><span>Loan / Structure Deductions:</span><strong>- ' + fmt(Number(p.loan_deduction || 0) + Number(p.structure_deductions || 0)) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between border-top pt-2"><span class="fw-bold">Net Salary:</span><span class="fw-bold fs-5 text-primary">' + fmt(p.net_salary) + '</span></div>'
                        + '  <div class="d-flex justify-content-between small mt-1"><span>Paid Amount:</span><strong class="text-success">' + fmt(paidAmt) + '</strong></div>'
                        + '  <div class="d-flex justify-content-between small"><span>Remaining Due:</span><strong class="text-danger">' + fmt(dueAmt) + '</strong></div>'
                        + '</div>';
                });
        });
    });
})();
</script>
@endsection
