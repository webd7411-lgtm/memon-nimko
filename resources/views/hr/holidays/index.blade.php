@extends('admin_panel.layout.app')

@section('title', 'Holidays - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-brightness-high me-2"></i>Holidays</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
            <i class="bi bi-plus-lg me-1"></i> Add Holiday
        </button>
    </div>
</div>

@include('hr._filter_bar', ['searchLabel' => 'Holiday Title', 'fromLabel' => 'Holiday From', 'toLabel' => 'Holiday To', 'resetUrl' => route('holidays.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>#</th>
                <th>Title</th>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($holidays as $h)
                <tr>
                    <td>{{ $h->id }}</td>
                    <td class="fw-semibold">{{ $h->title }}</td>
                    <td>{{ $h->holiday_date->format('d M Y') }}</td>
                    <td><span class="badge bg-info-subtle text-info-emphasis">{{ ucfirst($h->type) }}</span></td>
                    <td class="text-muted small">{{ $h->description ?? '-' }}</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editHolidayModal{{ $h->id }}"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('holidays.destroy', $h) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete holiday?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editHolidayModal{{ $h->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('holidays.update', $h) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Holiday</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-3"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" value="{{ $h->title }}" required></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Date *</label><input type="date" name="holiday_date" class="form-control" value="{{ $h->holiday_date->format('Y-m-d') }}" required></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Type *</label>
                                    <select name="type" class="form-select">
                                        <option value="public" {{ $h->type === 'public' ? 'selected' : '' }}>Public</option>
                                        <option value="company" {{ $h->type === 'company' ? 'selected' : '' }}>Company</option>
                                        <option value="optional" {{ $h->type === 'optional' ? 'selected' : '' }}>Optional</option>
                                    </select>
                                </div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2">{{ $h->description }}</textarea></div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No holidays found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addHolidayModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('holidays.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Holiday</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Date *</label><input type="date" name="holiday_date" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Type *</label>
                    <select name="type" class="form-select"><option value="public">Public</option><option value="company">Company</option><option value="optional">Optional</option></select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
</div>
@endsection

