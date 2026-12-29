@extends('distributor_panel.layout.app')

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 mb-4 rounded-4 shadow-sm"
         style="background: linear-gradient(135deg, #090d16 0%, #1e293b 50%, #0f766e 100%); color: #fff;">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('distributor.purchases.index') }}" class="text-white-50 text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Purchases
                </a>
                <span class="text-white-50">•</span>
                <span class="badge rounded-pill px-3 py-1" style="background: rgba(15, 118, 110, 0.4); border: 1px solid rgba(20, 184, 166, 0.4); color: #5eead4;">
                    {{ $nextInvoiceNo }}
                </span>
            </div>
            <h4 class="mb-0 mt-1 fw-bold text-white">New Vendor Purchase</h4>
            <p class="mb-0 text-white-50 small">Purchase stock from a vendor directly into your distributor inventory</p>
        </div>
    </div>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
        <i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger rounded-4 border-0 shadow-sm">
        <ul class="mb-0 small">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('distributor.purchases.store') }}" method="POST" id="purchaseForm">
        @csrf

        <!-- Master Details -->
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-semibold small">Vendor <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <select name="distributor_vendor_id" id="vendorSelect" class="form-select" required>
                            <option value="">-- Select Vendor --</option>
                            @foreach($vendors as $v)
                            <option value="{{ $v->id }}" {{ old('distributor_vendor_id') == $v->id ? 'selected' : '' }}>
                                {{ $v->name }}{{ $v->company_name ? ' (' . $v->company_name . ')' : '' }} — Bal: Rs. {{ number_format($v->current_balance, 2) }}
                            </option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-outline-teal btn-teal" data-bs-toggle="modal" data-bs-target="#quickVendorModal" title="Quick Add Vendor">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Notes / Reference</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Vendor bill # or remarks">
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-boxes-stacked me-2" style="color: #0f766e;"></i> Purchase Items
                </h6>
                <button type="button" class="btn btn-sm btn-teal rounded-pill px-3" onclick="addPurchaseRow()">
                    <i class="fas fa-plus me-1"></i> Add Item
                </button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="purchaseItemsTable">
                    <thead style="background: #f8fafc; font-size: 0.78rem; text-transform: uppercase; color: #475569;">
                        <tr>
                            <th class="ps-3" style="width: 24%;">Product</th>
                            <th style="width: 14%;">Variant</th>
                            <th style="width: 9%;">Qty</th>
                            <th style="width: 9%;">Scheme / T.O.</th>
                            <th style="width: 13%;">Unit Price (Rs.)</th>
                            <th style="width: 9%;">Disc %</th>
                            <th style="width: 9%;">Disc / Unit</th>
                            <th class="text-end" style="width: 9%;">Line Total</th>
                            <th class="text-center pe-3" style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="purchaseItemsBody">
                        <tr class="purchase-row">
                            <td class="ps-3">
                                <select name="product_id[]" class="form-select product-select" onchange="onProductSelect(this)" required>
                                    <option value="">-- Choose Product --</option>
                                    @foreach($products as $prod)
                                    @php
                                        $defaultCost = (float) ($prod->defaultVariant?->cost_price ?? $prod->variants->first()?->cost_price ?? 0);
                                    @endphp
                                    <option value="{{ $prod->id }}"
                                            data-price="{{ $defaultCost }}"
                                            data-variants='@json($prod->variants)'>
                                        {{ $prod->item_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="variant_id[]" class="form-select variant-select" onchange="onVariantSelect(this)">
                                    <option value="">Default</option>
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" name="qty[]" class="form-control qty-input" value="1" onfocus="this.select()" oninput="recalcTotals()" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" name="trade_offer[]" class="form-control trade-offer-input" value="0" onfocus="this.select()" placeholder="Free" title="Free scheme / Trade Offer qty received from vendor">
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" name="unit_price[]" class="form-control price-input" value="0" onfocus="this.select()" oninput="onPriceInput(this)" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" max="100" name="item_discount_pct[]" class="form-control disc-pct-input" value="0" onfocus="this.select()" oninput="onDiscPctInput(this)" placeholder="%">
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" name="item_discount[]" class="form-control disc-input" value="0" onfocus="this.select()" oninput="onDiscRsInput(this)">
                            </td>
                            <td class="text-end fw-bold line-total">0.00</td>
                            <td class="text-center pe-3">
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-circle" onclick="removePurchaseRow(this)" title="Remove">
                                    <i class="fas fa-times"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Totals & Payment -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 h-100">
                    <h6 class="fw-bold mb-3"><i class="fas fa-credit-card me-2 text-teal"></i> Payment Details</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Payment Type</label>
                            <select name="payment_type" id="paymentType" class="form-select" onchange="onPaymentTypeChange()">
                                <option value="credit" {{ old('payment_type') === 'credit' ? 'selected' : '' }}>Credit (Pay Later)</option>
                                <option value="cash" {{ old('payment_type') === 'cash' ? 'selected' : '' }}>Cash (Full Paid)</option>
                                <option value="partial" {{ old('payment_type') === 'partial' ? 'selected' : '' }}>Partial Payment</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="paidAmountGroup" style="display: none;">
                            <label class="form-label fw-semibold small">Paid Amount (Rs.)</label>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="paidAmountInput" class="form-control" value="{{ old('paid_amount', 0) }}" oninput="recalcTotals()">
                        </div>
                        <div class="col-12" id="accountGroup" style="display: none;">
                            <label class="form-label fw-semibold small">Pay From Account <span class="text-danger">*</span></label>
                            <select name="account_id" id="accountSelect" class="form-select">
                                <option value="">-- Select Account --</option>
                                @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->title }} (Bal: Rs. {{ number_format($acc->opening_balance, 2) }})
                                </option>
                                @endforeach
                            </select>
                            @if($accounts->isEmpty())
                            <div class="text-danger small mt-1">No active distributor accounts found. Please add an account in My Accounts (COA) first to pay upfront.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold" id="summarySubtotal">Rs. 0.00</span>
                    </div>
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-6 text-muted">Bill Discount (Rs.)</div>
                        <div class="col-6">
                            <input type="number" step="0.01" min="0" name="discount" id="billDiscount" class="form-control form-control-sm text-end" value="{{ old('discount', 0) }}" oninput="recalcTotals()">
                        </div>
                    </div>
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-6 text-muted">Extra Cost / Freight (Rs.)</div>
                        <div class="col-6">
                            <input type="number" step="0.01" min="0" name="extra_cost" id="extraCost" class="form-control form-control-sm text-end" value="{{ old('extra_cost', 0) }}" oninput="recalcTotals()">
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold fs-5">Grand Total</span>
                        <span class="fw-bold fs-4 text-dark" id="summaryGrandTotal">Rs. 0.00</span>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mb-3">
                        <span>Due Balance to Vendor</span>
                        <span class="fw-bold text-danger" id="summaryDue">Rs. 0.00</span>
                    </div>
                    <button type="submit" class="btn btn-teal w-100 py-2 rounded-pill fw-bold">
                        <i class="fas fa-check-circle me-1"></i> Save Vendor Purchase & Add Stock
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Quick Add Vendor Modal -->
<div class="modal fade" id="quickVendorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2 text-teal"></i> Quick Add Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="qvError" class="alert alert-danger d-none small py-2"></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Vendor Name <span class="text-danger">*</span></label>
                    <input type="text" id="qvName" class="form-control" placeholder="e.g. Bismillah Wholesale">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Company Name</label>
                    <input type="text" id="qvCompany" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Phone</label>
                    <input type="text" id="qvPhone" class="form-control">
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold small">Opening Balance (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="qvOpeningBalance" class="form-control" value="0" onfocus="this.select()">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-teal rounded-pill px-4" onclick="saveQuickVendor()">Save & Select</button>
            </div>
        </div>
    </div>
</div>

<script>
const rowTemplate = document.querySelector('.purchase-row').outerHTML;

function addPurchaseRow(focusNew = false) {
    const tbody = document.getElementById('purchaseItemsBody');
    tbody.insertAdjacentHTML('beforeend', rowTemplate);
    if (focusNew) {
        const rows = tbody.querySelectorAll('.purchase-row');
        const lastRow = rows[rows.length - 1];
        const prodSelect = lastRow ? lastRow.querySelector('.product-select') : null;
        if (prodSelect) {
            prodSelect.focus();
        }
    }
}

function removePurchaseRow(btn) {
    const rows = document.querySelectorAll('.purchase-row');
    if (rows.length <= 1) return;
    btn.closest('tr').remove();
    recalcTotals();
}

function onProductSelect(select) {
    const row = select.closest('tr');
    const opt = select.options[select.selectedIndex];
    const variantsRaw = opt.getAttribute('data-variants');
    const variantSelect = row.querySelector('.variant-select');

    variantSelect.innerHTML = '<option value="">Default</option>';

    if (variantsRaw) {
        try {
            const variants = JSON.parse(variantsRaw);
            variants.forEach(v => {
                const o = document.createElement('option');
                o.value = v.id;
                o.textContent = v.variant_name || v.name || ('Variant #' + v.id);
                variantSelect.appendChild(o);
            });

            // Auto-select if product has only 1 variant
            if (variants.length === 1) {
                variantSelect.value = String(variants[0].id);
            }
        } catch (e) {}
    }
    recalcTotals();
}

function onVariantSelect(select) {
    recalcTotals();
}

function onPriceInput(input) {
    const row = input.closest('tr');
    const price = parseFloat(input.value || 0);
    const pct = parseFloat(row.querySelector('.disc-pct-input').value || 0);
    if (pct > 0) {
        row.querySelector('.disc-input').value = ((price * pct) / 100).toFixed(2);
    }
    recalcTotals();
}

function onDiscPctInput(input) {
    const row = input.closest('tr');
    const price = parseFloat(row.querySelector('.price-input').value || 0);
    const pct = Math.min(100, Math.max(0, parseFloat(input.value || 0)));
    row.querySelector('.disc-input').value = ((price * pct) / 100).toFixed(2);
    recalcTotals();
}

function onDiscRsInput(input) {
    const row = input.closest('tr');
    const price = parseFloat(row.querySelector('.price-input').value || 0);
    const disc = Math.max(0, parseFloat(input.value || 0));
    row.querySelector('.disc-pct-input').value = price > 0 ? ((disc / price) * 100).toFixed(2) : '0';
    recalcTotals();
}

function onPaymentTypeChange() {
    const type = document.getElementById('paymentType').value;
    const paidGroup = document.getElementById('paidAmountGroup');
    const accGroup = document.getElementById('accountGroup');
    const accSelect = document.getElementById('accountSelect');

    if (type === 'cash') {
        paidGroup.style.display = 'none';
        accGroup.style.display = 'block';
        accSelect.required = true;
    } else if (type === 'partial') {
        paidGroup.style.display = 'block';
        accGroup.style.display = 'block';
        accSelect.required = true;
    } else {
        paidGroup.style.display = 'none';
        accGroup.style.display = 'none';
        accSelect.required = false;
    }
    recalcTotals();
}

function recalcTotals() {
    let subtotal = 0;
    document.querySelectorAll('.purchase-row').forEach(row => {
        const qty = parseFloat(row.querySelector('.qty-input').value || 0);
        const price = parseFloat(row.querySelector('.price-input').value || 0);
        const disc = parseFloat(row.querySelector('.disc-input').value || 0);
        const eff = Math.max(0, price - disc);
        const line = Math.max(0, eff * qty);
        row.querySelector('.line-total').textContent = line.toFixed(2);
        subtotal += line;
    });

    const billDisc = parseFloat(document.getElementById('billDiscount').value || 0);
    const extra = parseFloat(document.getElementById('extraCost').value || 0);
    const grand = Math.max(0, subtotal - billDisc + extra);

    const pType = document.getElementById('paymentType').value;
    let paid = 0;
    if (pType === 'cash') {
        paid = grand;
    } else if (pType === 'partial') {
        paid = Math.min(grand, Math.max(0, parseFloat(document.getElementById('paidAmountInput').value || 0)));
    }
    const due = Math.max(0, grand - paid);

    document.getElementById('summarySubtotal').textContent = 'Rs. ' + subtotal.toFixed(2);
    document.getElementById('summaryGrandTotal').textContent = 'Rs. ' + grand.toFixed(2);
    document.getElementById('summaryDue').textContent = 'Rs. ' + due.toFixed(2);
}

function saveQuickVendor() {
    const name = document.getElementById('qvName').value.trim();
    const errBox = document.getElementById('qvError');
    errBox.classList.add('d-none');

    if (!name) {
        errBox.textContent = 'Vendor name is required.';
        errBox.classList.remove('d-none');
        return;
    }

    fetch("{{ route('distributor.vendors.store') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            name: name,
            company_name: document.getElementById('qvCompany').value.trim(),
            phone: document.getElementById('qvPhone').value.trim(),
            opening_balance: parseFloat(document.getElementById('qvOpeningBalance').value || 0)
        })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            errBox.textContent = data.message || 'Failed to add vendor.';
            errBox.classList.remove('d-none');
            return;
        }
        const sel = document.getElementById('vendorSelect');
        const opt = document.createElement('option');
        const bal = parseFloat(data.vendor.current_balance || 0).toFixed(2);
        opt.value = data.vendor.id;
        opt.textContent = data.vendor.name + (data.vendor.company_name ? ' (' + data.vendor.company_name + ')' : '') + ' — Bal: Rs. ' + bal;
        opt.selected = true;
        sel.appendChild(opt);

        document.getElementById('qvName').value = '';
        document.getElementById('qvCompany').value = '';
        document.getElementById('qvPhone').value = '';
        document.getElementById('qvOpeningBalance').value = '0';
        bootstrap.Modal.getInstance(document.getElementById('quickVendorModal')).hide();
    })
    .catch(() => {
        errBox.textContent = 'Network error while saving vendor.';
        errBox.classList.remove('d-none');
    });
}

document.addEventListener('DOMContentLoaded', function () {
    onPaymentTypeChange();

    const tbody = document.getElementById('purchaseItemsBody');
    if (tbody) {
        tbody.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.closest('.purchase-row')) {
                e.preventDefault();
                addPurchaseRow(true);
            }
        });
    }
});
</script>
@endsection
