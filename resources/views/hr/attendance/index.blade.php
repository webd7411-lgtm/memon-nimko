@extends('admin_panel.layout.app')

@section('title', 'Attendance - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-calendar-check me-2"></i>Daily Attendance</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#markAttModal">
            <i class="bi bi-plus-lg me-1"></i> Mark Attendance
        </button>
    </div>
</div>

<div class="hr-card p-3 mb-3">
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
            <label class="form-label small fw-semibold">Status (Present/Absent)</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="present" {{ ($status ?? '') === 'present' ? 'selected' : '' }}>Present</option>
                <option value="absent" {{ ($status ?? '') === 'absent' ? 'selected' : '' }}>Absent</option>
                <option value="late" {{ ($status ?? '') === 'late' ? 'selected' : '' }}>Late</option>
                <option value="half_day" {{ ($status ?? '') === 'half_day' ? 'selected' : '' }}>Half Day</option>
                <option value="leave" {{ ($status ?? '') === 'leave' ? 'selected' : '' }}>Leave</option>
                <option value="holiday" {{ ($status ?? '') === 'holiday' ? 'selected' : '' }}>Holiday</option>
            </select>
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
            <a href="{{ route('attendance.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            <a href="{{ route('attendance.ledger') }}" class="btn btn-outline-info btn-sm">Ledger</a>
        </div>
    </form>
</div>

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Employee</th>
                <th>Department</th>
                <th>Shift</th>
                <th>Date</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Status</th>
                <th>Per Day Salary</th>
                <th>Deduction (Rs.)</th>
                <th>Remarks</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($attendances as $att)
                <tr>
                    <td class="fw-semibold">{{ $att->employee->full_name ?? '-' }}</td>
                    <td>{{ $att->employee->department->name ?? '-' }}</td>
                    <td>{{ $att->shift->name ?? '-' }}</td>
                    <td>{{ $att->attendance_date->format('d M Y') }}</td>
                    <td>{{ !in_array($att->status, ['absent', 'leave', 'holiday']) && $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '-' }}</td>
                    <td>{{ !in_array($att->status, ['absent', 'leave', 'holiday']) && $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '-' }}</td>
                    <td>
                        <span class="badge {{ $att->status === 'present' ? 'bg-success' : ($att->status === 'absent' ? 'bg-danger' : ($att->status === 'late' ? 'bg-warning text-dark' : 'bg-info')) }}">
                            {{ ucfirst(str_replace('_', ' ', $att->status)) }}
                        </span>
                    </td>
                    <td class="text-primary fw-semibold">
                        @if($att->daily_salary !== null)
                            Rs. {{ number_format($att->daily_salary, 2) }}
                        @else
                            <span class="badge bg-light text-dark border">Auto</span>
                        @endif
                    </td>
                    <td class="text-danger fw-semibold">
                        @if($att->deduction_amount !== null)
                            Rs. {{ number_format($att->deduction_amount, 2) }}
                        @elseif(in_array($att->status, ['absent', 'half_day']))
                            <span class="badge bg-light text-dark border">Auto</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $att->remarks ?? '-' }}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAttModal{{ $att->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('attendance.destroy', $att) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete record?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-muted py-4">No attendance marked for {{ $date }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Edit modals: kept outside the table so the browser does not relocate them (fixes broken/blank edit form) --}}
@foreach($attendances as $att)
    @php
        $currentStatus = strtolower(trim((string) $att->status));
        if ($currentStatus === '') {
            $currentStatus = 'present';
        }
        $statuses = ['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'half_day' => 'Half Day', 'leave' => 'Leave', 'holiday' => 'Holiday'];
        if ($currentStatus !== '' && !array_key_exists($currentStatus, $statuses)) {
            $statuses[$currentStatus] = ucfirst(str_replace('_', ' ', $currentStatus));
        }
        $checkInVal  = $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('H:i') : duty_start_time();
        $checkOutVal = $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('H:i') : duty_end_time();
    @endphp
    <div class="modal fade" id="editAttModal{{ $att->id }}" tabindex="-1" aria-labelledby="editAttLabel{{ $att->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('attendance.update', $att) }}" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="editAttLabel{{ $att->id }}">
                        Edit Attendance &ndash; {{ $att->employee->full_name ?? '' }} ({{ $att->attendance_date->format('d M Y') }})
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border py-2 px-3 small mb-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-clock me-1 text-primary"></i><strong>Duty Timing:</strong></span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ duty_timing_label() }}</span>
                    </div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Status *</label>
                        <select name="status" class="form-select att-status-select" required>
                            @foreach($statuses as $stValue => $stLabel)
                                <option value="{{ $stValue }}" {{ $currentStatus === $stValue ? 'selected' : '' }}>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3 att-time-group">
                        <div class="col-6"><label class="form-label small fw-semibold">Actual Check In</label><input type="time" name="check_in" class="form-control" value="{{ $checkInVal }}"></div>
                        <div class="col-6"><label class="form-label small fw-semibold">Actual Check Out</label><input type="time" name="check_out" class="form-control" value="{{ $checkOutVal }}"></div>
                    </div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Shift</label>
                        <select name="shift_id" class="form-select">
                            <option value="">-- Optional --</option>
                            @foreach($shifts as $sh)
                                <option value="{{ $sh->id }}" {{ (int) $att->shift_id === (int) $sh->id ? 'selected' : '' }}>{{ $sh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6 att-daily-group"><label class="form-label small fw-semibold">Per Day Salary (Rs.)</label><input type="number" step="0.01" min="0" name="daily_salary" class="form-control" value="{{ $att->daily_salary }}" placeholder="Blank = Auto"></div>
                        <div class="col-6 att-ded-group"><label class="form-label small fw-semibold">Deduction (Rs.)</label><input type="number" step="0.01" min="0" name="deduction_amount" class="form-control" value="{{ $att->deduction_amount }}" placeholder="Blank = Auto"></div>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Remarks</label><input type="text" name="remarks" class="form-control" value="{{ $att->remarks }}"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check2 me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<div class="modal fade" id="markAttModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('attendance.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Mark Attendance</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-light border py-2 px-3 small mb-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock me-1 text-primary"></i><strong>Duty Timing:</strong></span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ duty_timing_label() }}</span>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Employee *</label>
                    <select name="employee_id" class="form-select" required>
                        @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->full_name }}</option>@endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Date *</label><input type="date" name="attendance_date" class="form-control" value="{{ $date }}" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Status *</label>
                        <select name="status" class="form-select att-status-select">
                            <option value="present">Present</option>
                            <option value="late">Late</option>
                            <option value="absent">Absent</option>
                            <option value="half_day">Half Day</option>
                            <option value="leave">Leave</option>
                            <option value="holiday">Holiday</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3 att-time-group">
                    <div class="col-6"><label class="form-label small fw-semibold">Actual Check In</label><input type="time" name="check_in" class="form-control" value="{{ duty_start_time() }}"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Actual Check Out</label><input type="time" name="check_out" class="form-control" value="{{ duty_end_time() }}"></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Shift</label>
                    <select name="shift_id" class="form-select">
                        <option value="">-- Optional --</option>
                        @foreach($shifts as $sh)<option value="{{ $sh->id }}">{{ $sh->name }}</option>@endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6 att-daily-group">
                        <label class="form-label small fw-semibold">Per Day Salary (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="daily_salary" class="form-control" placeholder="Blank = Auto">
                    </div>
                    <div class="col-6 att-ded-group">
                        <label class="form-label small fw-semibold">Deduction (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="deduction_amount" class="form-control" placeholder="Blank = Auto">
                    </div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Remarks</label><input type="text" name="remarks" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
</div>
@endsection

@section('scripts')
<script>
(function() {
    function toggleAttendanceModalFields(selectEl) {
        var modal = selectEl.closest('.modal');
        if (!modal) return;
        var st = (selectEl.value || '').trim().toLowerCase();
        var timeGroup = modal.querySelector('.att-time-group');
        var dailyGroup = modal.querySelector('.att-daily-group');
        var dedGroup = modal.querySelector('.att-ded-group');

        // Only hide/show the groups. Inputs stay enabled so their values are always
        // submitted; the controller normalises irrelevant values for each status.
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

    function initAttendanceModal(modal) {
        var sel = modal.querySelector('.att-status-select');
        if (!sel) return;
        toggleAttendanceModalFields(sel);
        if (!sel.dataset.attBound) {
            sel.dataset.attBound = '1';
            sel.addEventListener('change', function() { toggleAttendanceModalFields(this); });
        }
    }

    document.querySelectorAll('.att-status-select').forEach(function(sel) {
        var modal = sel.closest('.modal');
        if (modal) initAttendanceModal(modal);
        else toggleAttendanceModalFields(sel);
    });

    // Re-apply every time a modal is opened (it may be moved to <body> by the layout).
    document.addEventListener('shown.bs.modal', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('modal')) {
            initAttendanceModal(e.target);
        }
    });
})();
</script>
@endsection

