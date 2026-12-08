@extends('admin_panel.layout.app')

@section('content')
@include('admin_panel.material_issues.partials.styles')

<div class="mi-page">
    <div class="container-fluid px-3 px-md-4 py-3">

        <div class="mi-hero">
            <div class="mi-hero-title">
                <div class="mi-hero-icon"><i class="bi bi-box-arrow-right"></i></div>
                <div>
                    <h2>Material Issue</h2>
                    <span class="mi-hero-badge">Warehouse &rarr; Department</span>
                </div>
            </div>
            <div class="mi-hero-actions d-flex gap-2">
                <a href="{{ route('material-issues.create') }}" class="mi-btn mi-btn-primary">
                    <i class="bi bi-plus-lg"></i> New Issue
                </a>
                <a href="{{ route('department-stock.index') }}" class="mi-btn mi-btn-glass">
                    <i class="bi bi-boxes"></i> Department Stock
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

        <div class="mi-kpi-grid">
            <div class="mi-kpi-card">
                <div class="mi-kpi-info">
                    <p>Issues In Period</p>
                    <h3>{{ number_format($stats['count']) }}</h3>
                </div>
                <div class="mi-kpi-icon blue"><i class="bi bi-journal-text"></i></div>
            </div>
            <div class="mi-kpi-card">
                <div class="mi-kpi-info">
                    <p>Total Issued Value</p>
                    <h3>Rs {{ number_format($stats['value'], 2) }}</h3>
                </div>
                <div class="mi-kpi-icon green"><i class="bi bi-cash-stack"></i></div>
            </div>
            <div class="mi-kpi-card">
                <div class="mi-kpi-info">
                    <p>Departments</p>
                    <h3>{{ number_format($stats['departments']) }}</h3>
                </div>
                <div class="mi-kpi-icon amber"><i class="bi bi-diagram-3"></i></div>
            </div>
        </div>

        <div class="mi-card">
            <div class="mi-card-header">
                <h3 class="mi-card-title"><i class="bi bi-list-task text-primary me-1"></i> Issue Register</h3>

                <form method="GET" action="{{ route('material-issues.index') }}" class="mi-filters">
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="mi-input" title="From date">
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="mi-input" title="To date">

                    <select name="department_id" class="mi-select">
                        <option value="">All Departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="raw_material_id" class="mi-select">
                        <option value="">All Materials</option>
                        @foreach ($materials as $material)
                            <option value="{{ $material->id }}" @selected((string) request('raw_material_id') === (string) $material->id)>
                                {{ $material->name }} ({{ $material->unit }})
                            </option>
                        @endforeach
                    </select>

                    <input type="text" name="search" value="{{ request('search') }}" class="mi-input" placeholder="Search issue / material...">
                    <button type="submit" class="mi-btn mi-btn-primary"><i class="bi bi-search"></i></button>
                    @if (request()->hasAny(['search', 'department_id', 'raw_material_id', 'date_from', 'date_to']))
                        <a href="{{ route('material-issues.index') }}" class="mi-btn" style="background:#f1f5f9;color:#475569;">Reset</a>
                    @endif
                </form>
            </div>

            <div class="mi-table-wrapper">
                <table class="table mi-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Issue No</th>
                            <th>Date</th>
                            <th>Department</th>
                            <th>From Store</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Total Value</th>
                            <th>Created By</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($issues as $index => $issue)
                            <tr>
                                <td class="fw-bold" data-label="#">{{ $issues->firstItem() + $index }}</td>
                                <td data-label="Issue No">
                                    <span class="fw-bold text-dark">{{ $issue->issue_no }}</span>
                                    @if ($issue->notes)
                                        <small class="d-block text-muted">{{ \Illuminate\Support\Str::limit($issue->notes, 45) }}</small>
                                    @endif
                                </td>
                                <td data-label="Date">{{ $issue->issue_date ? $issue->issue_date->format('d M Y') : '-' }}</td>
                                <td data-label="Department">
                                    <span class="mi-badge"><i class="bi bi-diagram-3"></i> {{ $issue->department->name ?? 'Deleted' }}</span>
                                </td>
                                <td data-label="From Store">
                                    <span class="mi-badge muted">
                                        <i class="bi bi-warehouse"></i>
                                        {{ $issue->warehouse->warehouse_name ?? 'Main Store' }}
                                    </span>
                                </td>
                                <td class="text-center" data-label="Items">
                                    <span class="badge bg-light text-dark border">{{ $issue->items_count }}</span>
                                </td>
                                <td class="text-end" data-label="Total Value">
                                    <span class="mi-money">Rs {{ number_format($issue->total_value, 2) }}</span>
                                </td>
                                <td data-label="Created By">{{ $issue->creator->name ?? 'System' }}</td>
                                <td class="text-center" data-label="Action">
                                    <span class="mi-row-actions">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-2 view-issue-btn"
                                            data-url="{{ route('material-issues.show', $issue->id) }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <form action="{{ route('material-issues.destroy', $issue->id) }}" method="POST"
                                              onsubmit="return confirm('Delete this issue? Warehouse stock will be restored and department stock will be reduced.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="mi-empty">
                                        <i class="bi bi-inbox"></i>
                                        No material issues found for the selected filters.
                                        <div class="mt-2">
                                            <a href="{{ route('material-issues.create') }}" class="mi-btn mi-btn-primary">
                                                <i class="bi bi-plus-lg"></i> Create First Issue
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($issues->hasPages())
                <div class="mi-pagination">
                    {{ $issues->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<div class="modal fade mi-modal" id="issueViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-receipt me-2"></i> Issue Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="issueSummary"></div>
                <div class="table-responsive mt-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Material</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Rate</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody id="issueItemsBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function miMoney(value) {
        return 'Rs ' + Number(value || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function miQty(value) {
        return Number(value || 0).toLocaleString(undefined, {
            maximumFractionDigits: 4
        });
    }

    function miEscape(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html();
    }

    $(document).on('click', '.view-issue-btn', function () {
        const url = $(this).data('url');

        $('#issueSummary').html('<div class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>');
        $('#issueItemsBody').html('');
        $('#issueViewModal').modal('show');

        $.getJSON(url)
            .done(function (res) {
                if (!res.success) {
                    $('#issueSummary').html('<div class="alert alert-danger mb-0">' + miEscape(res.message || 'Unable to load issue.') + '</div>');
                    return;
                }

                const issue = res.issue;
                $('#issueSummary').html(`
                    <div class="mi-summary-grid">
                        <div class="mi-summary-item">Issue No: <strong>${miEscape(issue.issue_no)}</strong></div>
                        <div class="mi-summary-item">Date: <strong>${miEscape(issue.issue_date)}</strong></div>
                        <div class="mi-summary-item">Department: <strong>${miEscape(issue.department)}</strong></div>
                        <div class="mi-summary-item">From Store: <strong>${miEscape(issue.from_store)}</strong></div>
                        <div class="mi-summary-item">Created By: <strong>${miEscape(issue.created_by)}</strong></div>
                        <div class="mi-summary-item">Created At: <strong>${miEscape(issue.created_at)}</strong></div>
                        <div class="mi-summary-item">Total Value: <strong>${miMoney(issue.total_value)}</strong></div>
                        <div class="mi-summary-item">Notes: <strong>${miEscape(issue.notes || '-')}</strong></div>
                    </div>
                `);

                let rows = '';
                (res.items || []).forEach(function (item) {
                    rows += `
                        <tr>
                            <td>${miEscape(item.raw_material)}</td>
                            <td class="text-end">${miQty(item.qty)} ${miEscape(item.unit)}</td>
                            <td class="text-end">${miMoney(item.rate)}</td>
                            <td class="text-end fw-semibold">${miMoney(item.value)}</td>
                        </tr>
                    `;
                });

                $('#issueItemsBody').html(rows || '<tr><td colspan="4" class="text-center text-muted">No items.</td></tr>');
            })
            .fail(function () {
                $('#issueSummary').html('<div class="alert alert-danger mb-0">Unable to load issue details.</div>');
            });
    });
</script>
@endsection
