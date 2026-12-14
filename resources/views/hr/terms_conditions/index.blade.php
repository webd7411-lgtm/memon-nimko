@extends('admin_panel.layout.app')

@section('title', 'Terms & Conditions - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-file-text me-2"></i>Terms &amp; Conditions</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addTermModal">
            <i class="bi bi-plus-lg me-1"></i> Add Term &amp; Condition
        </button>
    </div>
</div>

@include('hr._filter_bar', ['searchLabel' => 'Title / Category', 'fromLabel' => 'Effective From', 'toLabel' => 'Effective To', 'resetUrl' => route('terms-conditions.index')])

<div class="row g-3">
    @forelse($terms as $term)
        <div class="col-md-6">
            <div class="hr-card p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="fw-bold mb-1">{{ $term->title }}</h6>
                            <span class="badge bg-light text-dark border">{{ $term->category ?? 'General' }}</span>
                            @if($term->effective_date)
                                <span class="text-muted small ms-2">Effective: {{ $term->effective_date->format('d M Y') }}</span>
                            @endif
                        </div>
                        <span class="badge {{ $term->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $term->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <p class="text-secondary small mb-3" style="white-space: pre-line;">{{ $term->content }}</p>
                </div>
                <div class="text-end border-top pt-2">
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editTermModal{{ $term->id }}"><i class="bi bi-pencil me-1"></i>Edit</button>
                    <form action="{{ route('terms-conditions.destroy', $term) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this policy?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="editTermModal{{ $term->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form action="{{ route('terms-conditions.update', $term) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h6 class="modal-title fw-bold">Edit Term &amp; Condition</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-8"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" value="{{ $term->title }}" required></div>
                            <div class="col-md-4"><label class="form-label small fw-semibold">Category</label><input type="text" name="category" class="form-control" value="{{ $term->category }}"></div>
                        </div>
                        <div class="mb-3"><label class="form-label small fw-semibold">Content *</label><textarea name="content" class="form-control" rows="4" required>{{ $term->content }}</textarea></div>
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6"><label class="form-label small fw-semibold">Effective Date</label><input type="date" name="effective_date" class="form-control" value="{{ $term->effective_date?->format('Y-m-d') }}"></div>
                            <div class="col-md-6 pt-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $term->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                </form>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="hr-card p-4 text-center text-muted">No terms &amp; conditions added yet.</div></div>
    @endforelse
</div>

<div class="modal fade" id="addTermModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('terms-conditions.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Term &amp; Condition</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-8"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Category</label><input type="text" name="category" class="form-control" placeholder="e.g. Attendance, Payroll"></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Content *</label><textarea name="content" class="form-control" rows="4" required></textarea></div>
                <div class="row g-2 align-items-center">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Effective Date</label><input type="date" name="effective_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
                    <div class="col-md-6 pt-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <label class="form-check-label small fw-semibold">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
</div>
@endsection

