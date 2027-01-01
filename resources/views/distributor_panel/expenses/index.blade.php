@extends('distributor_panel.layout.app', ['title' => 'Expenses'])

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="fas fa-receipt text-danger"></i>
                Distributor Expenses
            </h4>
            <p class="text-muted small mb-0">
                Manage fuel, vehicle maintenance, rent, utilities, loading &amp; daily operating expenses for <strong>{{ $distributor->name }}</strong>.
            </p>
        </div>
        @can('Portal Expenses Create')
        <button type="button" class="btn btn-teal px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
            <i class="fas fa-plus-circle me-1"></i> Add Expense
        </button>
        @endcan
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">Today's Expenses</div>
                    <div class="fs-5 fw-bold text-danger mt-1">Rs {{ number_format($todayTotal, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">This Month</div>
                    <div class="fs-5 fw-bold text-dark mt-1">Rs {{ number_format($monthTotal, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">Filtered Total</div>
                    <div class="fs-5 fw-bold text-primary mt-1">Rs {{ number_format($filteredTotal, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="small text-muted fw-semibold">Total Entries</div>
                    <div class="fs-5 fw-bold text-success mt-1">{{ $allTimeCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body py-2.5 px-3">
            <form method="GET" action="{{ route('distributor.expenses.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Account</label>
                    <select name="account_id" class="form-select form-select-sm">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>{{ $acc->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Title, voucher...">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('distributor.expenses.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Expenses Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase">
                            <th class="ps-3">Voucher</th>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Title / Notes</th>
                            <th>Paid From</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $exp)
                            <tr>
                                <td class="ps-3">
                                    <span class="badge bg-light text-dark border font-monospace">{{ $exp->voucher_no }}</span>
                                    @if($exp->reference_no)
                                        <div class="small text-muted">Ref: {{ $exp->reference_no }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap small fw-semibold">{{ optional($exp->expense_date)->format('d M Y') }}</td>
                                <td>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $exp->category }}</span>
                                </td>
                                <td style="max-width: 280px;">
                                    <div class="fw-semibold text-dark">{{ $exp->title }}</div>
                                    @if($exp->notes)
                                        <div class="small text-muted text-truncate">{{ $exp->notes }}</div>
                                    @endif
                                    <div class="text-muted" style="font-size: 0.7rem;">By {{ $exp->creator->name ?? 'System' }}</div>
                                </td>
                                <td class="small">
                                    @if($exp->account)
                                        <div class="fw-semibold text-dark">{{ $exp->account->title }}</div>
                                    @else
                                        <span class="text-muted">No Account</span>
                                    @endif
                                    <div class="text-muted text-uppercase" style="font-size: 0.7rem;">{{ $exp->payment_method }}</div>
                                </td>
                                <td class="text-end fw-bold text-danger text-nowrap">
                                    Rs {{ number_format($exp->amount, 2) }}
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    @can('Portal Expenses Edit')
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-2 me-1 btn-edit-expense"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editExpenseModal"
                                            data-url="{{ route('distributor.expenses.update', $exp->id) }}"
                                            data-category="{{ $exp->category }}"
                                            data-title="{{ $exp->title }}"
                                            data-date="{{ optional($exp->expense_date)->format('Y-m-d') }}"
                                            data-amount="{{ $exp->amount }}"
                                            data-account="{{ $exp->account_id }}"
                                            data-method="{{ $exp->payment_method }}"
                                            data-ref="{{ $exp->reference_no }}"
                                            data-notes="{{ $exp->notes }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    @endcan
                                    @can('Portal Expenses Delete')
                                    <form method="POST" action="{{ route('distributor.expenses.destroy', $exp->id) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete expense {{ $exp->voucher_no }}? Amount will be refunded to account if linked.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="fas fa-receipt fa-2x mb-2 d-block opacity-25"></i>
                                    No expenses recorded yet. Click <strong>Add Expense</strong> to get started.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($expenses->hasPages())
            <div class="card-footer bg-white border-0 py-2">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('distributor.expenses.store') }}" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="fas fa-plus-circle text-danger me-1"></i> Record New Expense</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 68vh; overflow-y: auto;">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                        <input type="text" name="category" list="expenseCategoriesList" class="form-control" required placeholder="Select or type category">
                        <datalist id="expenseCategoriesList">
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Expense Date <span class="text-danger">*</span></label>
                        <input type="date" name="expense_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Title / Description <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. Delivery Van Fuel">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Amount (Rs) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="0.00">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Paid From Account</label>
                        <select name="account_id" class="form-select">
                            <option value="">-- Optional (No Account Deduction) --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->title }} (Bal: Rs {{ number_format($acc->opening_balance ?? 0, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                            <option value="online">Online / Wallet</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reference / Bill #</label>
                        <input type="text" name="reference_no" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Any extra details..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal px-4"><i class="fas fa-save me-1"></i> Save Expense</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Expense Modal -->
<div class="modal fade" id="editExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="editExpenseForm" action="" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="fas fa-edit text-primary me-1"></i> Edit Expense</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 68vh; overflow-y: auto;">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                        <input type="text" name="category" id="editExpCategory" list="expenseCategoriesList" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Expense Date <span class="text-danger">*</span></label>
                        <input type="date" name="expense_date" id="editExpDate" class="form-control" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Title / Description <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="editExpTitle" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Amount (Rs) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="editExpAmount" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Paid From Account</label>
                        <select name="account_id" id="editExpAccount" class="form-select">
                            <option value="">-- Optional (No Account Deduction) --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->title }} (Bal: Rs {{ number_format($acc->opening_balance ?? 0, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select name="payment_method" id="editExpMethod" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                            <option value="online">Online / Wallet</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reference / Bill #</label>
                        <input type="text" name="reference_no" id="editExpRef" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" id="editExpNotes" rows="2" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-1"></i> Update Expense</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.btn-edit-expense').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('editExpenseForm').action = this.dataset.url;
                document.getElementById('editExpCategory').value = this.dataset.category || '';
                document.getElementById('editExpTitle').value = this.dataset.title || '';
                document.getElementById('editExpDate').value = this.dataset.date || '';
                document.getElementById('editExpAmount').value = this.dataset.amount || '';
                document.getElementById('editExpAccount').value = this.dataset.account || '';
                document.getElementById('editExpMethod').value = this.dataset.method || 'cash';
                document.getElementById('editExpRef').value = this.dataset.ref || '';
                document.getElementById('editExpNotes').value = this.dataset.notes || '';
            });
        });
    });
</script>
@endsection
