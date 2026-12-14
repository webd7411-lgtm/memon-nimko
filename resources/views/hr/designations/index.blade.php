@extends('admin_panel.layout.app')

@section('title', 'Designations - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-award me-2"></i>Designations</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addDesigModal">
            <i class="bi bi-plus-lg me-1"></i> Add Designation
        </button>
    </div>
</div>

@include('hr._filter_bar', ['searchLabel' => 'Designation Name', 'resetUrl' => route('designations.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>#</th>
                <th>Designation</th>
                <th>Department</th>
                <th>Description</th>
                <th>Employees</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($designations as $desig)
                <tr>
                    <td>{{ $desig->id }}</td>
                    <td class="fw-semibold">{{ $desig->name }}</td>
                    <td>{{ $desig->department->name ?? '-' }}</td>
                    <td class="text-muted small">{{ $desig->description ?? '-' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $desig->employees_count }}</span></td>
                    <td><span class="badge {{ $desig->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($desig->status) }}</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDesigModal{{ $desig->id }}"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('designations.destroy', $desig) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this designation?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editDesigModal{{ $desig->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('designations.update', $desig) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Designation</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-3"><label class="form-label small fw-semibold">Department</label>
                                    <select name="department_id" class="form-select">
                                        <option value="">-- Optional --</option>
                                        @foreach($departments as $d)
                                            <option value="{{ $d->id }}" {{ $desig->department_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Designation Name *</label><input type="text" name="name" class="form-control" value="{{ $desig->name }}" required></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2">{{ $desig->description }}</textarea></div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" {{ $desig->status === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $desig->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No designations found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addDesigModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('designations.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Designation</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">-- Optional --</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Designation Name *</label><input type="text" name="name" class="form-control" required></div>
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

