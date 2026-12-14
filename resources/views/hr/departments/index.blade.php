@extends('admin_panel.layout.app')

@section('title', 'Departments - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h5 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2"></i>Departments</h5>
    </div>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addDeptModal">
            <i class="bi bi-plus-lg me-1"></i> Add Department
        </button>
    </div>
</div>

@include('hr._filter_bar', ['searchLabel' => 'Department Name / Code', 'resetUrl' => route('departments.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>#</th>
                <th>Code</th>
                <th>Name</th>
                <th>Description</th>
                <th>Employees</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($departments as $dept)
                <tr>
                    <td>{{ $dept->id }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $dept->code ?? '-' }}</span></td>
                    <td class="fw-semibold">{{ $dept->name }}</td>
                    <td class="text-muted small">{{ $dept->description ?? '-' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $dept->employees_count }}</span></td>
                    <td><span class="badge {{ $dept->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($dept->status) }}</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDeptModal{{ $dept->id }}"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('departments.destroy', $dept) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this department?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editDeptModal{{ $dept->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('departments.update', $dept) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Department</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-3"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control" value="{{ $dept->name }}" required></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" class="form-control" value="{{ $dept->code }}"></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2">{{ $dept->description }}</textarea></div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" {{ $dept->status === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $dept->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No departments found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addDeptModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('departments.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Department</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" class="form-control" placeholder="e.g. IT"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
</div>
@endsection

