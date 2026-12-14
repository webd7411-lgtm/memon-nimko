@extends('admin_panel.layout.app')

@section('title', 'Shifts - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-clock me-2"></i>Shifts</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addShiftModal">
            <i class="bi bi-plus-lg me-1"></i> Add Shift
        </button>
    </div>
</div>

@include('hr._filter_bar', ['searchLabel' => 'Shift Name', 'resetUrl' => route('shifts.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>#</th>
                <th>Shift Name</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Grace (Mins)</th>
                <th>Employees</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($shifts as $shift)
                <tr>
                    <td>{{ $shift->id }}</td>
                    <td class="fw-semibold">{{ $shift->name }}</td>
                    <td>{{ \Carbon\Carbon::parse($shift->start_time)->format('h:i A') }}</td>
                    <td>{{ \Carbon\Carbon::parse($shift->end_time)->format('h:i A') }}</td>
                    <td>{{ $shift->grace_minutes }} min</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $shift->employees_count }}</span></td>
                    <td><span class="badge {{ $shift->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($shift->status) }}</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editShiftModal{{ $shift->id }}"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('shifts.destroy', $shift) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete shift?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editShiftModal{{ $shift->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('shifts.update', $shift) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Shift</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-3"><label class="form-label small fw-semibold">Shift Name *</label><input type="text" name="name" class="form-control" value="{{ $shift->name }}" required></div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6"><label class="form-label small fw-semibold">Start Time *</label><input type="time" name="start_time" class="form-control" value="{{ $shift->start_time }}" required></div>
                                    <div class="col-6"><label class="form-label small fw-semibold">End Time *</label><input type="time" name="end_time" class="form-control" value="{{ $shift->end_time }}" required></div>
                                </div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Grace Minutes *</label><input type="number" name="grace_minutes" class="form-control" value="{{ $shift->grace_minutes }}" required></div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" {{ $shift->status === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $shift->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No shifts found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addShiftModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('shifts.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Shift</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Shift Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Start Time *</label><input type="time" name="start_time" class="form-control" value="09:00" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">End Time *</label><input type="time" name="end_time" class="form-control" value="18:00" required></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Grace Minutes *</label><input type="number" name="grace_minutes" class="form-control" value="15" required></div>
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

