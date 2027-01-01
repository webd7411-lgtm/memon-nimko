<div class="hr-card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        @if(isset($employees) && count($employees) > 0)
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Employee Name</label>
            <select name="employee_id" class="form-select form-select-sm hr-select2">
                <option value="">All Employees</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                        {{ $emp->employee_code }} - {{ $emp->full_name }}
                    </option>
                @endforeach
            </select>
        </div>
        @else
        <div class="col-md-4">
            <label class="form-label small fw-semibold">{{ $searchLabel ?? 'Search by Name' }}</label>
            <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="{{ $searchPlaceholder ?? 'Type name or code...' }}">
        </div>
        @endif
        <div class="col-md-3">
            <label class="form-label small fw-semibold">{{ $fromLabel ?? 'From Date' }}</label>
            <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">{{ $toLabel ?? 'To Date' }}</label>
            <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ $resetUrl }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>
