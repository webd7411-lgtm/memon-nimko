@extends('admin_panel.layout.app')

@section('content')
<style>
    .dep-page {
        --dep-bg: #f8fafc;
        --dep-border: #e2e8f0;
        --dep-text: #0f172a;
        --dep-muted: #64748b;
        --dep-primary: #2563eb;
        background: var(--dep-bg);
        min-height: 100vh;
        padding-bottom: 3rem;
    }

    .dep-hero {
        position: relative;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #1e3a8a 100%);
        border-radius: 16px;
        padding: 1.5rem 1.75rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 20px 30px -10px rgba(15, 23, 42, .3);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        overflow: hidden;
    }

    .dep-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at 10% 90%, rgba(37, 99, 235, .25) 0%, transparent 60%),
            radial-gradient(circle at 90% 10%, rgba(16, 185, 129, .15) 0%, transparent 50%);
        pointer-events: none;
    }

    .dep-hero > * { position: relative; z-index: 1; }

    .dep-hero-title { display: flex; align-items: center; gap: .85rem; }

    .dep-hero-title h2 {
        font-size: 1.45rem;
        font-weight: 800;
        color: #fff;
        margin: 0;
        letter-spacing: -.02em;
    }

    .dep-hero-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .12);
        border: 1px solid rgba(255, 255, 255, .2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #60a5fa;
        font-size: 1.4rem;
    }

    .dep-hero-badge {
        background: rgba(255, 255, 255, .1);
        border: 1px solid rgba(255, 255, 255, .18);
        border-radius: 30px;
        padding: .3rem .9rem;
        font-size: .75rem;
        font-weight: 600;
        color: #93c5fd;
        text-transform: uppercase;
        letter-spacing: .05em;
    }

    .dep-btn {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .55rem 1.15rem;
        border-radius: 10px;
        font-size: .85rem;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all .2s ease;
        text-decoration: none;
    }

    .dep-btn-primary {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #fff !important;
        box-shadow: 0 4px 14px rgba(37, 99, 235, .35);
    }

    .dep-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(37, 99, 235, .45); }

    .dep-btn-glass {
        background: rgba(255, 255, 255, .12);
        color: #fff !important;
        border: 1px solid rgba(255, 255, 255, .2);
    }

    .dep-btn-glass:hover { background: rgba(255, 255, 255, .22); transform: translateY(-1px); }

    .dep-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    @media (max-width: 768px) {
        .dep-kpi-grid { grid-template-columns: 1fr; }
        .dep-hero { padding: 1rem; }
        .dep-hero-title h2 { font-size: 1.05rem; }
        .dep-hero-actions { width: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: .4rem; }
        .dep-hero-actions .dep-btn { justify-content: center; }
    }

    .dep-kpi-card {
        background: #fff;
        border: 1px solid var(--dep-border);
        border-radius: 16px;
        padding: 1.2rem 1.25rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, .05);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .dep-kpi-info p {
        margin: 0;
        font-size: .78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--dep-muted);
    }

    .dep-kpi-info h3 {
        margin: .25rem 0 0;
        font-size: 1.55rem;
        font-weight: 800;
        color: var(--dep-text);
    }

    .dep-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }

    .dep-kpi-icon.blue { background: #eff6ff; color: #2563eb; }
    .dep-kpi-icon.green { background: #ecfdf5; color: #10b981; }
    .dep-kpi-icon.amber { background: #fffbeb; color: #f59e0b; }

    .dep-card {
        background: #fff;
        border: 1px solid var(--dep-border);
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, .08);
        overflow: hidden;
    }

    .dep-card-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
    }

    .dep-card-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--dep-text);
        margin: 0;
    }

    .dep-filters {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        align-items: center;
    }

    .dep-input, .dep-select {
        border: 1px solid var(--dep-border);
        border-radius: 10px;
        padding: .5rem .75rem;
        font-size: .85rem;
        color: var(--dep-text);
        background: #fff;
    }

    .dep-input:focus, .dep-select:focus {
        border-color: var(--dep-primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
        outline: none;
    }

    .dep-table-wrapper { overflow-x: auto; padding: 0 1rem 1rem; }

    .dep-table { width: 100% !important; margin: 0 !important; border-collapse: separate; border-spacing: 0; }

    .dep-table thead th {
        background: #f8fafc;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--dep-muted);
        padding: .8rem 1rem;
        border-bottom: 1px solid var(--dep-border);
        white-space: nowrap;
    }

    .dep-table tbody td {
        padding: .85rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: .88rem;
        color: #475569;
    }

    .dep-table tbody tr:hover td { background: #f8fafc; }

    .dep-type-badge {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        border-radius: 30px;
        padding: .25rem .7rem;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    .dep-type-production { background: #eff6ff; color: #1d4ed8; }
    .dep-type-packaging { background: #fffbeb; color: #b45309; }
    .dep-type-finishing { background: #ecfdf5; color: #047857; }
    .dep-type-store { background: #f5f3ff; color: #6d28d9; }
    .dep-type-other { background: #f1f5f9; color: #475569; }

    .dep-status {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        font-size: .78rem;
        font-weight: 600;
    }

    .dep-status .dot { width: 8px; height: 8px; border-radius: 50%; }
    .dep-status.active { color: #047857; }
    .dep-status.active .dot { background: #10b981; }
    .dep-status.inactive { color: #b91c1c; }
    .dep-status.inactive .dot { background: #ef4444; }

    .dep-modal .modal-content { border: none; border-radius: 16px; overflow: hidden; }
    .dep-modal .modal-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #fff;
        border-bottom: none;
        padding: 1.1rem 1.4rem;
    }
    .dep-modal .modal-title { font-weight: 800; font-size: 1.05rem; color: #fff; }
    .dep-modal .modal-body { padding: 1.4rem; }
    .dep-modal .modal-footer { background: #f8fafc; border-top: 1px solid #f1f5f9; padding: .9rem 1.4rem; }

    .dep-label {
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #475569;
        margin-bottom: .35rem;
    }

    @media (max-width: 767.98px) {
        .dep-table thead { display: none; }
        .dep-table tbody tr {
            display: block;
            border: 1px solid var(--dep-border);
            border-radius: 12px;
            padding: .6rem .7rem;
            margin-bottom: .6rem;
        }
        .dep-table tbody td {
            display: flex;
            justify-content: space-between;
            gap: .75rem;
            border: none;
            padding: .2rem 0;
            font-size: .8rem;
        }
        .dep-table tbody td::before {
            content: attr(data-label);
            font-weight: 700;
            color: var(--dep-muted);
            font-size: .68rem;
            text-transform: uppercase;
        }
        .dep-table tbody td:first-child { display: none; }
        .dep-filters { width: 100%; }
        .dep-filters .dep-input, .dep-filters .dep-select { flex: 1 1 100%; }
    }
</style>

<div class="dep-page">
    <div class="container-fluid px-3 px-md-4 py-3">

        <div class="dep-hero">
            <div class="dep-hero-title">
                <div class="dep-hero-icon"><i class="bi bi-diagram-3"></i></div>
                <div>
                    <h2>Departments</h2>
                    <span class="dep-hero-badge">Production &middot; Packaging &middot; Finishing</span>
                </div>
            </div>
            <div class="dep-hero-actions d-flex gap-2">
                <button class="dep-btn dep-btn-primary" data-bs-toggle="modal" data-bs-target="#departmentModal" onclick="clearDepartmentForm()">
                    <i class="bi bi-plus-lg"></i> Add Department
                </button>
                <a href="{{ url()->previous() }}" class="dep-btn dep-btn-glass">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                <strong>Please fix the following:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="dep-kpi-grid">
            <div class="dep-kpi-card">
                <div class="dep-kpi-info">
                    <p>Total Departments</p>
                    <h3>{{ number_format($stats['total']) }}</h3>
                </div>
                <div class="dep-kpi-icon blue"><i class="bi bi-diagram-3"></i></div>
            </div>
            <div class="dep-kpi-card">
                <div class="dep-kpi-info">
                    <p>Active Departments</p>
                    <h3>{{ number_format($stats['active']) }}</h3>
                </div>
                <div class="dep-kpi-icon green"><i class="bi bi-toggle-on"></i></div>
            </div>
            <div class="dep-kpi-card">
                <div class="dep-kpi-info">
                    <p>Types In Use</p>
                    <h3>{{ number_format($stats['types']) }}</h3>
                </div>
                <div class="dep-kpi-icon amber"><i class="bi bi-tags"></i></div>
            </div>
        </div>

        <div class="dep-card">
            <div class="dep-card-header">
                <h3 class="dep-card-title"><i class="bi bi-list-task text-primary me-1"></i> Department Directory</h3>

                <form method="GET" action="{{ route('departments.index') }}" class="dep-filters">
                    <input type="text" name="search" value="{{ request('search') }}" class="dep-input" placeholder="Search name / code...">
                    <select name="type" class="dep-select" onchange="this.form.submit()">
                        <option value="all">All Types</option>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="dep-select" onchange="this.form.submit()">
                        <option value="all">All Status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                    @if (is_all_branches())
                        <select name="branch_id" class="dep-select" onchange="this.form.submit()">
                            <option value="all">All Branches</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <button type="submit" class="dep-btn dep-btn-primary"><i class="bi bi-search"></i></button>
                </form>
            </div>

            <div class="dep-table-wrapper">
                <table class="table dep-table datanew">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="28%">Department</th>
                            <th width="14%">Code</th>
                            <th width="14%">Type</th>
                            <th width="14%">Branch</th>
                            <th width="10%">Status</th>
                            <th width="15%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($departments as $index => $department)
                            <tr>
                                <td class="fw-bold" data-label="#">{{ $index + 1 }}</td>
                                <td data-label="Department">
                                    <div class="fw-bold text-dark">{{ $department->name }}</div>
                                    @if ($department->description)
                                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($department->description, 60) }}</small>
                                    @endif
                                </td>
                                <td data-label="Code">
                                    @if ($department->code)
                                        <span class="badge bg-light text-dark border">{{ $department->code }}</span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td data-label="Type">
                                    <span class="dep-type-badge dep-type-{{ $department->type }}">
                                        {{ $department->typeLabel() }}
                                    </span>
                                </td>
                                <td data-label="Branch">{{ $department->branch->name ?? 'Main Branch' }}</td>
                                <td data-label="Status">
                                    <span class="dep-status {{ $department->is_active ? 'active' : 'inactive' }}">
                                        <span class="dot"></span>{{ $department->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-center" data-label="Action">
                                    <button type="button"
                                        class="btn btn-sm btn-primary rounded-2 edit-department-btn"
                                        style="background:#2563eb;border:none;color:#fff;font-weight:600;"
                                        data-id="{{ $department->id }}"
                                        data-name="{{ $department->name }}"
                                        data-code="{{ $department->code }}"
                                        data-type="{{ $department->type }}"
                                        data-description="{{ $department->description }}"
                                        data-sort-order="{{ $department->sort_order }}"
                                        data-branch-id="{{ $department->branch_id }}"
                                        data-active="{{ $department->is_active ? 1 : 0 }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#departmentModal">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <form action="{{ route('departments.destroy', $department) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this department?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger rounded-2 ms-1">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-diagram-3 fs-1 d-block mb-2"></i>
                                        No departments found. Click <strong>Add Department</strong> to create your first one.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade dep-modal" id="departmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="departmentForm" action="{{ route('departments.store') }}" method="POST" class="w-100">
            @csrf
            <input type="hidden" name="id" id="department_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="departmentModalTitle">
                        <i class="bi bi-diagram-3 me-2"></i> Add Department
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="dep-label">Department Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="department_name" class="form-control dep-input" placeholder="e.g. Production" required>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="dep-label">Code</label>
                            <input type="text" name="code" id="department_code" class="form-control dep-input" placeholder="e.g. PROD">
                        </div>
                        <div class="col-md-6">
                            <label class="dep-label">Type <span class="text-danger">*</span></label>
                            <select name="type" id="department_type" class="form-select dep-select" required>
                                @foreach ($types as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if (is_all_branches())
                        <div class="mt-3">
                            <label class="dep-label">Branch</label>
                            <select name="branch_id" id="department_branch" class="form-select dep-select">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="row g-3 mt-0">
                        <div class="col-md-6">
                            <label class="dep-label">Sort Order</label>
                            <input type="number" name="sort_order" id="department_sort_order" class="form-control dep-input" min="0" value="0">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" id="department_is_active" value="1" checked>
                                <label class="form-check-label fw-semibold" for="department_is_active">Active</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="dep-label">Description / Notes</label>
                        <textarea name="description" id="department_description" class="form-control dep-input" rows="3" placeholder="Optional notes about this department..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="dep-btn dep-btn-primary">
                        <i class="bi bi-check-lg"></i> <span id="departmentSubmitText">Save Department</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const departmentUpdateBase = "{{ url('departments') }}";

    function clearDepartmentForm() {
        const form = document.getElementById('departmentForm');
        form.action = "{{ route('departments.store') }}";
        document.getElementById('department_id').value = '';
        document.getElementById('department_name').value = '';
        document.getElementById('department_code').value = '';
        document.getElementById('department_type').value = 'production';
        document.getElementById('department_description').value = '';
        document.getElementById('department_sort_order').value = '0';
        document.getElementById('department_is_active').checked = true;
        document.getElementById('departmentModalTitle').innerHTML = '<i class="bi bi-diagram-3 me-2"></i> Add Department';
        document.getElementById('departmentSubmitText').textContent = 'Save Department';

        const branch = document.getElementById('department_branch');
        if (branch) {
            branch.value = branch.options[0]?.value || '';
        }
    }

    $(document).on('click', '.edit-department-btn', function () {
        const btn = $(this);

        document.getElementById('departmentForm').action = departmentUpdateBase + '/' + btn.data('id');
        document.getElementById('department_id').value = btn.data('id');
        document.getElementById('department_name').value = btn.data('name') || '';
        document.getElementById('department_code').value = btn.data('code') || '';
        document.getElementById('department_type').value = btn.data('type') || 'other';
        document.getElementById('department_description').value = btn.data('description') || '';
        document.getElementById('department_sort_order').value = btn.data('sort-order') || 0;
        document.getElementById('department_is_active').checked = String(btn.data('active')) === '1';
        document.getElementById('departmentModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i> Edit Department';
        document.getElementById('departmentSubmitText').textContent = 'Update Department';

        const branch = document.getElementById('department_branch');
        if (branch && btn.data('branch-id')) {
            branch.value = btn.data('branch-id');
        }
    });

    $(document).ready(function () {
        if ($.fn.DataTable) {
            if ($.fn.DataTable.isDataTable('.datanew')) {
                $('.datanew').DataTable().destroy();
            }
            $('.datanew').DataTable({
                pageLength: 25,
                language: {
                    search: '_INPUT_',
                    searchPlaceholder: 'Search departments...'
                }
            });
        }
    });
</script>
@endsection
