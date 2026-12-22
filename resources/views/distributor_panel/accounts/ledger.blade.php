@extends('distributor_panel.layout.app', ['title' => 'Account Ledger — ' . $account->title])

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <div class="small text-muted mb-1">
                <a href="{{ route('distributor.accounts.index') }}" class="text-decoration-none text-teal">
                    <i class="fas fa-arrow-left me-1"></i> Back to My Accounts
                </a>
                <span class="mx-1">/</span>
                <span class="font-monospace">{{ $account->account_code }}</span>
            </div>
            <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="fas fa-book text-primary"></i>
                {{ $account->title }} — Account Ledger
            </h4>
            <p class="text-muted small mb-0">
                {{ $account->head->name ?? 'Account' }}
                @if($account->account_number) &bull; {{ $account->account_number }} @endif
                @if($account->branch_name) &bull; {{ $account->branch_name }} @endif
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($allAccounts->count() > 1)
            <select class="form-select form-select-sm" style="width: auto; min-width: 190px;"
                    onchange="window.location.href='{{ url('distributor-portal/accounts') }}/' + this.value + '/ledger'">
                @foreach($allAccounts as $a)
                    <option value="{{ $a->id }}" {{ $a->id == $account->id ? 'selected' : '' }}>
                        {{ $a->title }} (Rs {{ number_format($a->opening_balance ?? 0, 2) }})
                    </option>
                @endforeach
            </select>
            @endif
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid #0f766e !important;">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">Current Live Balance</div>
                    <div class="fs-5 fw-bold {{ ($account->opening_balance ?? 0) >= 0 ? 'text-success' : 'text-danger' }} mt-1">
                        Rs {{ number_format($account->opening_balance ?? 0, 2) }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid #16a34a !important;">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">Total Inflow (Credit)</div>
                    <div class="fs-5 fw-bold text-success mt-1">Rs {{ number_format($totalCredit, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid #dc2626 !important;">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">Total Outflow (Debit)</div>
                    <div class="fs-5 fw-bold text-danger mt-1">Rs {{ number_format($totalDebit, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid #2563eb !important;">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">Total Transactions</div>
                    <div class="fs-5 fw-bold text-primary mt-1">{{ $totalCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body py-2.5 px-3">
            <form method="GET" action="{{ route('distributor.accounts.ledger', $account->id) }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Transaction Type</label>
                    <select name="reference_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach($referenceTypes as $rt)
                            <option value="{{ $rt }}" {{ request('reference_type') === $rt ? 'selected' : '' }}>{{ $rt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('distributor.accounts.ledger', $account->id) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase">
                            <th class="ps-3">Date &amp; Time</th>
                            <th>Type</th>
                            <th>Ref #</th>
                            <th>Description</th>
                            <th class="text-end">Prev. Bal</th>
                            <th class="text-end text-success">Inflow (Cr)</th>
                            <th class="text-end text-danger">Outflow (Dr)</th>
                            <th class="text-end pe-3">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ledgers as $row)
                            <tr>
                                <td class="ps-3 text-nowrap small">
                                    <div class="fw-semibold text-dark">{{ optional($row->transaction_date)->format('d M Y') }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ optional($row->transaction_date)->format('h:i A') }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border small">{{ $row->reference_type ?? 'Entry' }}</span>
                                </td>
                                <td class="font-monospace small text-muted">{{ $row->reference_no ?? '—' }}</td>
                                <td style="max-width: 300px;">
                                    <div class="small text-dark">{{ $row->description ?? '—' }}</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">By {{ $row->user->name ?? 'System' }}</div>
                                </td>
                                <td class="text-end small text-muted text-nowrap">Rs {{ number_format($row->previous_balance ?? 0, 2) }}</td>
                                <td class="text-end small fw-bold text-success text-nowrap">
                                    {{ ($row->credit ?? 0) > 0 ? '+ Rs ' . number_format($row->credit, 2) : '—' }}
                                </td>
                                <td class="text-end small fw-bold text-danger text-nowrap">
                                    {{ ($row->debit ?? 0) > 0 ? '- Rs ' . number_format($row->debit, 2) : '—' }}
                                </td>
                                <td class="text-end pe-3 fw-bold text-dark text-nowrap">
                                    Rs {{ number_format($row->balance ?? 0, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="fas fa-book-open fa-2x mb-2 d-block opacity-25"></i>
                                    No ledger transactions found for this account yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($ledgers->hasPages())
            <div class="card-footer bg-white border-0 py-2">
                {{ $ledgers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
