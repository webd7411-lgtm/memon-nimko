@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <span class="badge rounded-pill px-3 py-1 mb-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                Staff Directory
            </span>
            <h4 class="mb-0 fw-bold text-white">Distributor Employees</h4>
            <p class="mb-0 text-white-50 small">Manage your drivers, salesmen, loaders, and office staff</p>
        </div>
        <div>
            @can('Portal Employees Create')
            <button type="button" class="btn btn-teal btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                <i class="fas fa-user-plus me-1"></i> Add Employee
            </button>
            @endcan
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
    @if($errors->any())
    <div class="alert alert-danger rounded-4 border-0 shadow-sm">
        <ul class="mb-0 small">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small fw-semibold">Total Employees</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $totalEmployees }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small fw-semibold">Active Staff</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $activeEmployees }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small fw-semibold">Active Monthly Payroll</div>
                <div class="fs-4 fw-bold text-primary mt-1">Rs. {{ number_format($totalMonthlySalary, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Search / Filter -->
    <form method="GET" action="{{ route('distributor.employees.index') }}" class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold text-muted">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name, code, phone, designation...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-teal rounded-pill px-3"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="{{ route('distributor.employees.index') }}" class="btn btn-light rounded-pill px-3">Reset</a>
            </div>
        </div>
    </form>

    <!-- Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                    <tr>
                        <th class="ps-3">Code</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Phone</th>
                        <th>CNIC</th>
                        <th>Joining Date</th>
                        <th class="text-end">Salary</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    @forelse($employees as $emp)
                    <tr>
                        <td class="ps-3 font-monospace small fw-bold text-primary">{{ $emp->employee_code }}</td>
                        <td class="fw-semibold text-dark">{{ $emp->name }}</td>
                        <td>{{ $emp->designation ?: '-' }}</td>
                        <td>{{ $emp->phone ?: '-' }}</td>
                        <td class="small text-muted">{{ $emp->cnic ?: '-' }}</td>
                        <td>{{ $emp->joining_date ? $emp->joining_date->format('d M Y') : '-' }}</td>
                        <td class="text-end fw-semibold">Rs. {{ number_format($emp->salary, 2) }}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill {{ $emp->status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ ucfirst($emp->status) }}
                            </span>
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2"
                                    onclick="openPaySalaryModal({{ $emp->id }}, '{{ addslashes($emp->name) }}', {{ $emp->salary }})">
                                <i class="fas fa-money-bill-wave"></i> Pay Salary
                            </button>
                            <a href="{{ route('distributor.employees.salaries', $emp->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Salary History">
                                <i class="fas fa-history"></i>
                            </a>
                            @can('Portal Employees Edit')
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2"
                                    onclick="openEditEmployeeModal({{ json_encode([
                                        'id' => $emp->id,
                                        'name' => $emp->name,
                                        'phone' => $emp->phone,
                                        'cnic' => $emp->cnic,
                                        'designation' => $emp->designation,
                                        'salary' => $emp->salary,
                                        'joining_date' => $emp->joining_date ? $emp->joining_date->format('Y-m-d') : '',
                                        'address' => $emp->address,
                                        'status' => $emp->status,
                                    ]) }})">
                                <i class="fas fa-edit"></i>
                            </button>
                            @endcan
                            @can('Portal Employees Delete')
                            <form action="{{ route('distributor.employees.destroy', $emp->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Remove employee {{ addslashes($emp->name) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="fas fa-users fa-2x mb-2 opacity-50"></i>
                            <div>No employees added yet. Click <strong>Add Employee</strong> to add your staff.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($employees->hasPages())
        <div class="card-footer bg-white py-3">
            {{ $employees->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Add Employee Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('distributor.employees.store') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2 text-teal"></i> Add New Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Muhammad Usman">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Designation</label>
                        <input type="text" name="designation" class="form-control" placeholder="e.g. Driver, Salesman, Loader">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Monthly Salary (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="salary" class="form-control" value="0">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="0300-1234567">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">CNIC</label>
                        <input type="text" name="cnic" class="form-control" placeholder="42101-1234567-1">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Joining Date</label>
                    <input type="date" name="joining_date" class="form-control" value="{{ now()->format('Y-m-d') }}">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Optional"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal rounded-pill px-4">Save Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Employee Modal -->
<div class="modal fade" id="editEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editEmployeeForm" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-teal"></i> Edit Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit_emp_name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Designation</label>
                        <input type="text" name="designation" id="edit_emp_designation" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Monthly Salary (Rs.)</label>
                        <input type="number" step="0.01" min="0" name="salary" id="edit_emp_salary" class="form-control">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Phone</label>
                        <input type="text" name="phone" id="edit_emp_phone" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">CNIC</label>
                        <input type="text" name="cnic" id="edit_emp_cnic" class="form-control">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Joining Date</label>
                        <input type="date" name="joining_date" id="edit_emp_joining_date" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Status</label>
                        <select name="status" id="edit_emp_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Address</label>
                    <textarea name="address" id="edit_emp_address" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal rounded-pill px-4">Update Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- Pay Salary Modal -->
<div class="modal fade" id="paySalaryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="paySalaryForm" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-money-bill-wave me-2 text-success"></i> Pay Employee Salary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border rounded-3 py-2 mb-3">
                    <div class="small text-muted">Employee: <strong id="sal_emp_name" class="text-dark"></strong></div>
                </div>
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
                        <input type="number" step="0.01" min="0.01" name="amount" id="sal_amount" class="form-control" required>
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
                    <textarea name="notes" class="form-control" rows="2" placeholder="Optional remarks (advance, bonus, etc.)"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4">Pay Salary</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPaySalaryModal(id, name, salary) {
    document.getElementById('paySalaryForm').action = "{{ url('distributor-portal/employees') }}/" + id + "/salary";
    document.getElementById('sal_emp_name').textContent = name;
    document.getElementById('sal_amount').value = salary > 0 ? Number(salary).toFixed(2) : '';
    new bootstrap.Modal(document.getElementById('paySalaryModal')).show();
}

function openEditEmployeeModal(emp) {
    document.getElementById('editEmployeeForm').action = "{{ url('distributor-portal/employees') }}/" + emp.id + "/update";
    document.getElementById('edit_emp_name').value = emp.name || '';
    document.getElementById('edit_emp_designation').value = emp.designation || '';
    document.getElementById('edit_emp_salary').value = emp.salary ?? 0;
    document.getElementById('edit_emp_phone').value = emp.phone || '';
    document.getElementById('edit_emp_cnic').value = emp.cnic || '';
    document.getElementById('edit_emp_joining_date').value = emp.joining_date || '';
    document.getElementById('edit_emp_status').value = emp.status || 'active';
    document.getElementById('edit_emp_address').value = emp.address || '';
    new bootstrap.Modal(document.getElementById('editEmployeeModal')).show();
}
</script>
@endsection
