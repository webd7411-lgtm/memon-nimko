@extends('admin_panel.layout.app')

@section('title', 'Salary Structure - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-sliders me-2"></i>Salary Structure</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addStructModal">
            <i class="bi bi-plus-lg me-1"></i> Add Salary Structure
        </button>
    </div>
</div>

@include('hr._filter_bar', ['employees' => $employees, 'searchLabel' => 'Search Name / Code', 'fromLabel' => 'Effective From', 'toLabel' => 'Effective To', 'resetUrl' => route('salary-structures.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Employee</th>
                <th>Basic</th>
                <th>Allowances</th>
                <th>Gross Salary</th>
                <th>Deductions</th>
                <th>Effective From</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($structures as $st)
                <tr>
                    <td class="fw-semibold">{{ $st->employee->full_name ?? '-' }}</td>
                    <td>Rs. {{ number_format($st->basic_salary, 2) }}</td>
                    <td>Rs. {{ number_format($st->total_allowances, 2) }}</td>
                    <td class="fw-bold text-primary">Rs. {{ number_format($st->gross_salary, 2) }}</td>
                    <td class="text-danger">Rs. {{ number_format($st->total_deductions, 2) }}</td>
                    <td>{{ $st->effective_from->format('d M Y') }}</td>
                    <td><span class="badge {{ $st->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $st->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editStructModal{{ $st->id }}"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('salary-structures.destroy', $st) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete salary structure?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editStructModal{{ $st->id }}" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <form action="{{ route('salary-structures.update', $st) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Salary Structure</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6"><label class="form-label small fw-semibold">Employee *</label>
                                        <select name="employee_id" class="form-select" required>
                                            @foreach($employees as $emp)<option value="{{ $emp->id }}" {{ $st->employee_id == $emp->id ? 'selected' : '' }}>{{ $emp->full_name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6"><label class="form-label small fw-semibold">Effective From *</label><input type="date" name="effective_from" class="form-control" value="{{ $st->effective_from->format('Y-m-d') }}" required></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Basic Salary *</label><input type="number" step="0.01" name="basic_salary" class="form-control" value="{{ $st->basic_salary }}" required></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">House Rent Allowance</label><input type="number" step="0.01" name="house_rent_allowance" class="form-control" value="{{ $st->house_rent_allowance }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Medical Allowance</label><input type="number" step="0.01" name="medical_allowance" class="form-control" value="{{ $st->medical_allowance }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Transport Allowance</label><input type="number" step="0.01" name="transport_allowance" class="form-control" value="{{ $st->transport_allowance }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Other Allowance</label><input type="number" step="0.01" name="other_allowance" class="form-control" value="{{ $st->other_allowance }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Tax Deduction</label><input type="number" step="0.01" name="tax_deduction" class="form-control" value="{{ $st->tax_deduction }}"></div>
                                    <div class="col-md-4"><label class="form-label small fw-semibold">Other Deduction</label><input type="number" step="0.01" name="other_deduction" class="form-control" value="{{ $st->other_deduction }}"></div>
                                    <div class="col-md-4 pt-4">
                                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $st->is_active ? 'checked' : '' }}><label class="form-check-label small fw-semibold">Active Structure</label></div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No salary structures found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addStructModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('salary-structures.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Salary Structure</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Employee *</label>
                        <select name="employee_id" class="form-select" required>
                            @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Effective From *</label><input type="date" name="effective_from" class="form-control" value="{{ date('Y-m-01') }}" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Basic Salary *</label><input type="number" step="0.01" name="basic_salary" class="form-control" value="0" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">House Rent Allowance</label><input type="number" step="0.01" name="house_rent_allowance" class="form-control" value="0"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Medical Allowance</label><input type="number" step="0.01" name="medical_allowance" class="form-control" value="0"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Transport Allowance</label><input type="number" step="0.01" name="transport_allowance" class="form-control" value="0"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Other Allowance</label><input type="number" step="0.01" name="other_allowance" class="form-control" value="0"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Tax Deduction</label><input type="number" step="0.01" name="tax_deduction" class="form-control" value="0"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Other Deduction</label><input type="number" step="0.01" name="other_deduction" class="form-control" value="0"></div>
                    <div class="col-md-4 pt-4">
                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="form-check-label small fw-semibold">Active Structure</label></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
</div>
@endsection

