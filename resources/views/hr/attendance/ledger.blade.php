@extends('admin_panel.layout.app')

@section('title', 'Attendance Ledger - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
    <h5 class="fw-bold mb-0"><i class="bi bi-journal-text me-2"></i>Attendance Ledger</h5>
    <button onclick="window.print()" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-printer me-1"></i> Print Ledger</button>
</div>

<div class="hr-card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Month</label>
            <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Employee</label>
            <select name="employee_id" class="form-select form-select-sm">
                <option value="">All Employees</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ $employeeId == $emp->id ? 'selected' : '' }}>{{ $emp->employee_code }} - {{ $emp->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary btn-sm">Filter</button>
            <a href="{{ route('attendance.ledger') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="hr-card p-3 mb-4">
    <h6 class="fw-bold mb-3">Monthly Summary ({{ $month }})</h6>
    <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle mb-0 text-center">
            <thead>
            <tr>
                <th class="text-start">Employee</th>
                <th class="text-start">Department</th>
                <th>Present</th>
                <th>Late</th>
                <th>Half Day</th>
                <th>Leave</th>
                <th>Holiday</th>
                <th>Absent</th>
                <th>Total Marked</th>
            </tr>
            </thead>
            <tbody>
            @forelse($summary as $row)
                <tr>
                    <td class="text-start fw-semibold">{{ $row['employee']->full_name }}</td>
                    <td class="text-start">{{ $row['employee']->department->name ?? '-' }}</td>
                    <td class="text-success fw-bold">{{ $row['present'] }}</td>
                    <td class="text-warning fw-bold">{{ $row['late'] }}</td>
                    <td>{{ $row['half_day'] }}</td>
                    <td class="text-info fw-bold">{{ $row['leave'] }}</td>
                    <td>{{ $row['holiday'] }}</td>
                    <td class="text-danger fw-bold">{{ $row['absent'] }}</td>
                    <td class="fw-bold">{{ $row['total_days'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-muted py-3">No records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="hr-card p-3">
    <h6 class="fw-bold mb-3">Detailed Attendance Log</h6>
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0">
            <thead>
            <tr>
                <th>Date</th>
                <th>Employee</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Status</th>
                <th>Per Day Salary</th>
                <th>Deduction</th>
                <th>Remarks</th>
                <th class="text-end no-print">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($records as $r)
                <tr>
                    <td>{{ $r->attendance_date->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ $r->employee->full_name ?? '-' }}</td>
                    <td>{{ !in_array($r->status, ['absent', 'leave', 'holiday']) && $r->check_in ? \Carbon\Carbon::parse($r->check_in)->format('h:i A') : '-' }}</td>
                    <td>{{ !in_array($r->status, ['absent', 'leave', 'holiday']) && $r->check_out ? \Carbon\Carbon::parse($r->check_out)->format('h:i A') : '-' }}</td>
                    <td><span class="badge {{ $r->status === 'present' ? 'bg-success' : ($r->status === 'absent' ? 'bg-danger' : ($r->status === 'late' ? 'bg-warning text-dark' : 'bg-info')) }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span></td>
                    <td class="text-primary fw-semibold">{{ $r->daily_salary !== null ? 'Rs. ' . number_format($r->daily_salary, 2) : 'Auto' }}</td>
                    <td class="text-danger fw-semibold">{{ $r->deduction_amount !== null ? 'Rs. ' . number_format($r->deduction_amount, 2) : '-' }}</td>
                    <td class="small text-muted">{{ $r->remarks ?? '-' }}</td>
                    <td class="text-end no-print text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editLedgerAttModal{{ $r->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('attendance.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this attendance record?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-3">No attendance logs for this month.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($records as $r)
<div class="modal fade" id="editLedgerAttModal{{ $r->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('attendance.update', $r) }}" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Attendance - {{ $r->employee->full_name ?? '' }} ({{ $r->attendance_date->format('d M Y') }})</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border py-2 px-3 small mb-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock me-1 text-primary"></i><strong>Duty Timing:</strong></span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ duty_timing_label() }}</span>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status *</label>
                    <select name="status" class="form-select att-status-select" required>
                        @foreach(['present', 'late', 'absent', 'half_day', 'leave', 'holiday'] as $st)
                            <option value="{{ $st }}" {{ strtolower((string) $r->status) === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3 att-time-group">
                    <div class="col-6"><label class="form-label small fw-semibold">Actual Check In</label><input type="time" name="check_in" class="form-control" value="{{ $r->check_in ? \Carbon\Carbon::parse($r->check_in)->format('H:i') : duty_start_time() }}"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Actual Check Out</label><input type="time" name="check_out" class="form-control" value="{{ $r->check_out ? \Carbon\Carbon::parse($r->check_out)->format('H:i') : duty_end_time() }}"></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6 att-daily-group"><label class="form-label small fw-semibold">Per Day Salary (Rs.)</label><input type="number" step="0.01" min="0" name="daily_salary" class="form-control" value="{{ $r->daily_salary }}" placeholder="Blank = Auto"></div>
                    <div class="col-6 att-ded-group"><label class="form-label small fw-semibold">Deduction (Rs.)</label><input type="number" step="0.01" min="0" name="deduction_amount" class="form-control" value="{{ $r->deduction_amount }}" placeholder="Blank = Auto"></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Remarks</label><input type="text" name="remarks" class="form-control" value="{{ $r->remarks }}"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-primary btn-sm">Update</button>
            </div>
        </form>
    </div>
</div>
@endforeach

@section('scripts')
<script>
(function() {
    function toggleAttendanceModalFields(selectEl) {
        var modal = selectEl.closest('.modal');
        if (!modal) return;
        var st = selectEl.value;
        var timeGroup = modal.querySelector('.att-time-group');
        var dailyGroup = modal.querySelector('.att-daily-group');
        var dedGroup = modal.querySelector('.att-ded-group');
        if (timeGroup) {
            var showTime = (st === 'present' || st === 'late' || st === 'half_day');
            timeGroup.style.display = showTime ? '' : 'none';
        }
        if (dailyGroup) {
            var showDaily = (st !== 'absent' && st !== 'leave');
            dailyGroup.style.display = showDaily ? '' : 'none';
        }
        if (dedGroup) {
            var showDed = (st !== 'present' && st !== 'holiday');
            dedGroup.style.display = showDed ? '' : 'none';
        }
    }
    document.querySelectorAll('.att-status-select').forEach(function(sel) {
        toggleAttendanceModalFields(sel);
        sel.addEventListener('change', function() { toggleAttendanceModalFields(this); });
    });
    document.addEventListener('shown.bs.modal', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('modal')) {
            var sel = e.target.querySelector('.att-status-select');
            if (sel) toggleAttendanceModalFields(sel);
        }
    });
})();
</script>
@endsection
</div>
@endsection

