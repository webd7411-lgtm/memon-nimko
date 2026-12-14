@extends('admin_panel.layout.app')

@section('title', 'Employees - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-person-badge me-2"></i>Employees</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addEmpModal">
            <i class="bi bi-plus-lg me-1"></i> Add Employee
        </button>
    </div>
</div>

<div class="hr-card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Employee Name</label>
            <select name="employee_id" class="form-select form-select-sm hr-select2">
                <option value="">All Employees</option>
                @foreach($allEmployees as $empOpt)
                    <option value="{{ $empOpt->id }}" {{ request('employee_id') == $empOpt->id ? 'selected' : '' }}>{{ $empOpt->employee_code }} - {{ $empOpt->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Department</label>
            <select name="department_id" class="form-select form-select-sm">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="terminated" {{ request('status') === 'terminated' ? 'selected' : '' }}>Terminated</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Joining Date From</label>
            <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Department</th>
                <th>Designation</th>
                <th>Shift</th>
                <th>Phone</th>
                <th>Gross Salary</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($employees as $emp)
                <tr>
                    <td><span class="badge bg-light text-dark border">{{ $emp->employee_code }}</span></td>
                    <td>
                        <div class="fw-semibold">{{ $emp->full_name }}</div>
                        <div class="text-muted small">{{ $emp->email ?? '' }}</div>
                    </td>
                    <td>{{ $emp->department->name ?? '-' }}</td>
                    <td>{{ $emp->designation->name ?? '-' }}</td>
                    <td>{{ $emp->shift->name ?? '-' }}</td>
                    <td>{{ $emp->phone ?? '-' }}</td>
                    <td class="fw-semibold text-primary">
                        {{ $emp->activeSalaryStructure ? 'Rs. ' . number_format($emp->activeSalaryStructure->gross_salary, 2) : 'Not Set' }}
                    </td>
                    <td><span class="badge {{ $emp->status === 'active' ? 'bg-success' : ($emp->status === 'terminated' ? 'bg-danger' : 'bg-secondary') }}">{{ ucfirst($emp->status) }}</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editEmpModal{{ $emp->id }}"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('employees.destroy', $emp) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete employee?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editEmpModal{{ $emp->id }}" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <form action="{{ route('employees.update', $emp) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Employee</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Employee Code *</label><input type="text" name="employee_code" class="form-control" value="{{ $emp->employee_code }}" required></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">First Name *</label><input type="text" name="first_name" class="form-control" value="{{ $emp->first_name }}" required></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Last Name</label><input type="text" name="last_name" class="form-control" value="{{ $emp->last_name }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Department *</label>
                                        <select name="department_id" class="form-select" required>
                                            @foreach($departments as $d)<option value="{{ $d->id }}" {{ $emp->department_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Designation *</label>
                                        <select name="designation_id" class="form-select" required>
                                            @foreach($designations as $dg)<option value="{{ $dg->id }}" {{ $emp->designation_id == $dg->id ? 'selected' : '' }}>{{ $dg->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Shift</label>
                                        <select name="shift_id" class="form-select">
                                            <option value="">-- Select --</option>
                                            @foreach($shifts as $sh)<option value="{{ $sh->id }}" {{ $emp->shift_id == $sh->id ? 'selected' : '' }}>{{ $sh->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control" value="{{ $emp->email }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control" value="{{ $emp->phone }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">CNIC</label><input type="text" name="cnic" class="form-control" value="{{ $emp->cnic }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Joining Date *</label><input type="date" name="joining_date" class="form-control" value="{{ $emp->joining_date->format('Y-m-d') }}" required></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Gender</label>
                                        <select name="gender" class="form-select">
                                            <option value="">-- Select --</option>
                                            <option value="male" {{ $emp->gender === 'male' ? 'selected' : '' }}>Male</option>
                                            <option value="female" {{ $emp->gender === 'female' ? 'selected' : '' }}>Female</option>
                                            <option value="other" {{ $emp->gender === 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Biometric ID</label><input type="text" name="biometric_id" class="form-control" value="{{ $emp->biometric_id }}"></div>
                                    <div class="col-md-8"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" class="form-control" value="{{ $emp->address }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="active" {{ $emp->status === 'active' ? 'selected' : '' }}>Active</option>
                                            <option value="inactive" {{ $emp->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                            <option value="terminated" {{ $emp->status === 'terminated' ? 'selected' : '' }}>Terminated</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No employees found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addEmpModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('employees.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Employee</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Employee Code *</label><input type="text" name="employee_code" class="form-control" value="EMP-{{ str_pad(($employees->max('id') ?? 0) + 1, 3, '0', STR_PAD_LEFT) }}" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Last Name</label><input type="text" name="last_name" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Department *</label>
                        <select name="department_id" class="form-select" required>
                            @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Designation *</label>
                        <select name="designation_id" class="form-select" required>
                            @foreach($designations as $dg)<option value="{{ $dg->id }}">{{ $dg->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Shift</label>
                        <select name="shift_id" class="form-select">
                            <option value="">-- Select --</option>
                            @foreach($shifts as $sh)<option value="{{ $sh->id }}">{{ $sh->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">CNIC</label><input type="text" name="cnic" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Joining Date *</label><input type="date" name="joining_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Gender</label>
                        <select name="gender" class="form-select"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Biometric ID</label><input type="text" name="biometric_id" class="form-control"></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
</div>
@endsection

