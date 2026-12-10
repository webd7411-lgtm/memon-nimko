@extends('admin_panel.layout.app')

@section('content')
@include('admin_panel.material_issues.partials.styles')

<style>
    .mi-items-table th, .mi-items-table td { vertical-align: middle; }
    .mi-items-table .mi-input { min-width: 110px; }
    .mi-items-table .mi-rm-select { min-width: 240px; }
    .mi-total-box {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 1.25rem;
        padding: .9rem 1.25rem;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
    }
    .mi-total-box .label { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; }
    .mi-total-box .value { font-size: 1.2rem; font-weight: 800; color: #0f172a; }
    @media (max-width: 767.98px) {
        .mi-items-table thead { display: none; }
        .mi-items-table tbody tr {
            display: block;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: .65rem .75rem;
            margin-bottom: .7rem;
        }
        .mi-items-table tbody td {
            display: block;
            border: none;
            padding: .3rem 0;
        }
        .mi-items-table tbody td::before {
            content: attr(data-label);
            display: block;
            font-size: .66rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 2px;
        }
        .mi-items-table .mi-rm-select { min-width: 100%; }
        .mi-items-table .mi-input { width: 100%; }
        .mi-remove-cell { text-align: right; }
    }
</style>

<div class="mi-page">
    <div class="container-fluid px-3 px-md-4 py-3">

        <div class="mi-hero">
            <div class="mi-hero-title">
                <div class="mi-hero-icon"><i class="bi bi-box-arrow-right"></i></div>
                <div>
                    <h2>New Material Issue</h2>
                    <span class="mi-hero-badge">Send raw or packing material to a department</span>
                </div>
            </div>
            <div class="mi-hero-actions d-flex gap-2">
                <a href="{{ route('material-issues.index') }}" class="mi-btn mi-btn-glass">
                    <i class="bi bi-arrow-left"></i> Back To Register
                </a>
                <a href="{{ route('department-stock.index') }}" class="mi-btn mi-btn-glass">
                    <i class="bi bi-boxes"></i> Department Stock
                </a>
            </div>
        </div>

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

        @if ($departments->isEmpty())
            <div class="alert alert-warning rounded-3 border-0 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                No active department found. Pehle
                <a href="{{ route('departments.index') }}" class="fw-bold">Departments</a>
                create karein, phir material issue karein.
            </div>
        @endif

        @if ($materials->isEmpty() && $packingMaterials->isEmpty())
            <div class="alert alert-warning rounded-3 border-0 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                No raw material found. Pehle
                <a href="{{ route('raw-materials.index') }}" class="fw-bold">Raw Materials</a>
                add karein.
            </div>
        @endif

        <form action="{{ route('material-issues.store') }}" method="POST" id="materialIssueForm">
            @csrf

            <div class="mi-card">
                <div class="mi-card-header">
                    <h3 class="mi-card-title"><i class="bi bi-info-circle text-primary me-1"></i> Issue Details</h3>
                </div>
                <div class="mi-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="mi-label">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" name="issue_date" class="form-control mi-input"
                                   value="{{ old('issue_date', now()->toDateString()) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="mi-label">From Store <span class="text-danger">*</span></label>
                            <select name="from_warehouse" id="from_warehouse" class="form-select mi-select" required>
                                <option value="main" @selected(old('from_warehouse', 'main') === 'main')>Main Branch Store (No Warehouse)</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected((string) old('from_warehouse') === (string) $warehouse->id)>
                                        {{ $warehouse->warehouse_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="mi-label">To Department <span class="text-danger">*</span></label>
                            <select name="department_id" id="department_id" class="form-select mi-select" required>
                                <option value="">Select department...</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                                        {{ $department->name }} ({{ $department->typeLabel() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="mi-label">Notes</label>
                        <textarea name="notes" class="form-control mi-input" rows="2"
                                  placeholder="Optional remarks e.g. issued for cake production...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="mi-card mt-3">
                <div class="mi-card-header">
                    <h3 class="mi-card-title"><i class="bi bi-list-check text-primary me-1"></i> Materials To Issue</h3>
                    <button type="button" class="mi-btn mi-btn-primary" id="addIssueRow">
                        <i class="bi bi-plus-lg"></i> Add Material
                    </button>
                </div>

                <div class="mi-table-wrapper">
                    <table class="table mi-table mi-items-table">
                        <thead>
                            <tr>
                                <th style="width:34%">Material</th>
                                <th style="width:14%">Available</th>
                                <th style="width:14%">Qty <span class="text-danger">*</span></th>
                                <th style="width:8%">Unit</th>
                                <th style="width:14%">Rate <span class="text-danger">*</span></th>
                                <th style="width:12%" class="text-end">Value</th>
                                <th style="width:4%"></th>
                            </tr>
                        </thead>
                        <tbody id="issueItemsBody"></tbody>
                    </table>
                </div>

                <div class="mi-total-box">
                    <div><span class="label">Total Value</span></div>
                    <div class="value" id="issueTotalValue">Rs 0.00</div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('material-issues.index') }}" class="mi-btn" style="background:#fff;border:1px solid #e2e8f0;color:#475569;">
                    Cancel
                </a>
                <button type="submit" class="mi-btn mi-btn-primary" id="saveIssueBtn" @disabled($departments->isEmpty() || ($materials->isEmpty() && $packingMaterials->isEmpty()))>
                    <i class="bi bi-check-lg"></i> Save Material Issue
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const miMaterials = @json($materialOptions);
    const miAvailableUrl = "{{ route('material-issues.available-stock') }}";
    const miOldItems = @json(old('items', []));
    const miMaterialMap = {};

    miMaterials.forEach(function (material) {
        miMaterialMap[String(material.id)] = material;
    });

    let miRowCounter = 0;
    function miNormalizeSelection(value) {
        const selected = String(value || '');
        if (miMaterialMap[selected]) {
            return selected;
        }
        if (/^\d+$/.test(selected)) {
            const rawId = 'raw:' + selected;
            const packingId = 'packing:' + selected;
            return miMaterialMap[rawId] ? rawId : (miMaterialMap[packingId] ? packingId : '');
        }
        return '';
    }

    function miEsc(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html();
    }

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

    function miMaterialOptionsHtml(selectedId) {
        let html = '<option value="">Select material...</option>';
        miMaterials.forEach(function (material) {
            const selected = miNormalizeSelection(selectedId) === String(material.id) ? 'selected' : '';
            const typeLabel = material.type === 'packing' ? '[Packing] ' : '[Raw] ';
            html += `<option value="${miEsc(material.id)}" ${selected}>${typeLabel}${miEsc(material.name)} (${miEsc(material.unit)})</option>`;
        });
        return html;
    }

    function miRowHtml(index) {
        return `
            <tr class="mi-issue-row">
                <td data-label="Raw Material">
                    <select name="items[${index}][raw_material_id]" class="form-select mi-input mi-rm-select" required></select>
                    <small class="mi-hint"></small>
                </td>
                <td data-label="Available">
                    <span class="mi-available text-muted">-</span>
                </td>
                <td data-label="Qty">
                    <input type="number" step="0.0001" min="0.0001" name="items[${index}][qty]"
                           class="form-control mi-input mi-qty-input" placeholder="0" required>
                </td>
                <td data-label="Unit"><span class="mi-unit">-</span></td>
                <td data-label="Rate">
                    <input type="number" step="0.0001" min="0" name="items[${index}][rate]"
                           class="form-control mi-input mi-rate-input" placeholder="0.00" required>
                </td>
                <td data-label="Value" class="text-end">
                    <span class="mi-line-value fw-semibold text-dark">Rs 0.00</span>
                </td>
                <td class="text-center mi-remove-cell">
                    <button type="button" class="btn btn-sm btn-outline-danger mi-remove-row" title="Remove">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </td>
            </tr>
        `;
    }

    function miRecalcRow($row) {
        const qty = parseFloat($row.find('.mi-qty-input').val()) || 0;
        const rate = parseFloat($row.find('.mi-rate-input').val()) || 0;
        $row.find('.mi-line-value').text(miMoney(qty * rate));
        miRecalculateTotals();
    }

    function miRecalculateTotals() {
        let total = 0;
        $('.mi-issue-row').each(function () {
            const qty = parseFloat($(this).find('.mi-qty-input').val()) || 0;
            const rate = parseFloat($(this).find('.mi-rate-input').val()) || 0;
            total += qty * rate;
        });
        $('#issueTotalValue').text(miMoney(total));
    }

    function miValidateQty($row) {
        const available = parseFloat($row.data('available'));
        const qty = parseFloat($row.find('.mi-qty-input').val()) || 0;
        const $hint = $row.find('.mi-hint');

        $hint.removeClass('danger ok');

        if (isNaN(available)) {
            $hint.text('');
            return true;
        }

        if (available <= 0) {
            $hint.addClass('danger').text('No stock available in the selected store.');
            return false;
        }

        if (qty > available + 0.0001) {
            $hint.addClass('danger').text('Only ' + miQty(available) + ' available.');
            return false;
        }

        if (qty > 0) {
            $hint.addClass('ok').text('Stock available: ' + miQty(available));
        } else {
            $hint.text('');
        }

        return true;
    }

    function miFetchAvailability($row, preserveRate) {
        const materialId = $row.find('.mi-rm-select').val();
        if (!materialId) {
            $row.data('available', NaN);
            $row.find('.mi-available').text('-').removeClass('text-danger text-success').addClass('text-muted');
            $row.find('.mi-hint').text('').removeClass('danger ok');
            return;
        }

        const material = miMaterialMap[String(materialId)];
        if (material) {
            $row.find('.mi-unit').text(material.unit);
            if (!preserveRate || !$row.find('.mi-rate-input').val()) {
                $row.find('.mi-rate-input').val(material.rate || 0);
            }
        }

        miRecalcRow($row);

        $.getJSON(miAvailableUrl, {
            raw_material_id: materialId,
            warehouse: $('#from_warehouse').val() || 'main',
            department_id: $('#department_id').val() || ''
        }).done(function (res) {
            if (!res.success) {
                return;
            }

            $row.data('available', res.available_qty);
            $row.find('.mi-unit').text(res.unit);

            const $available = $row.find('.mi-available');
            $available.text(miQty(res.available_qty) + ' ' + res.unit);
            $available.removeClass('text-muted text-danger text-success');
            $available.addClass(res.available_qty > 0 ? 'text-success' : 'text-danger');

            if (!preserveRate) {
                $row.find('.mi-rate-input').val(res.rate || 0);
            }

            miRecalcRow($row);
            miValidateQty($row);
        });
    }

    function miInitSelect2($select) {
        if ($.fn.select2) {
            $select.select2({
                width: '100%',
                placeholder: 'Select material...',
                allowClear: true
            });
        }
    }

    function miAddRow(data) {
        miRowCounter++;
        const $row = $(miRowHtml(miRowCounter));

        $row.find('.mi-rm-select').html(miMaterialOptionsHtml(data ? data.raw_material_id : ''));
        $('#issueItemsBody').append($row);

        miInitSelect2($row.find('.mi-rm-select'));

        if (data) {
            if (data.qty !== undefined && data.qty !== null && data.qty !== '') {
                $row.find('.mi-qty-input').val(data.qty);
            }
            if (data.rate !== undefined && data.rate !== null && data.rate !== '') {
                $row.find('.mi-rate-input').val(data.rate);
            }
        }

        if ($row.find('.mi-rm-select').val()) {
            miFetchAvailability($row, true);
        } else {
            miRecalcRow($row);
        }

        return $row;
    }

    function miRefreshAllAvailability() {
        $('.mi-issue-row').each(function () {
            const $row = $(this);
            if ($row.find('.mi-rm-select').val()) {
                miFetchAvailability($row, true);
            }
        });
    }

    $(document).on('change', '.mi-rm-select', function () {
        miFetchAvailability($(this).closest('tr'), false);
    });

    $(document).on('input change', '.mi-qty-input, .mi-rate-input', function () {
        const $row = $(this).closest('tr');
        miRecalcRow($row);
        if ($(this).hasClass('mi-qty-input')) {
            miValidateQty($row);
        }
    });

    $(document).on('click', '.mi-remove-row', function () {
        const $rows = $('.mi-issue-row');
        if ($rows.length <= 1) {
            return;
        }

        const $row = $(this).closest('tr');
        if ($row.find('.mi-rm-select').val() && $.fn.select2) {
            $row.find('.mi-rm-select').select2('destroy');
        }
        $row.remove();
        miRecalculateTotals();
    });

    $('#addIssueRow').on('click', function () {
        miAddRow(null);
    });

    $('#from_warehouse, #department_id').on('change', function () {
        miRefreshAllAvailability();
    });

    $('#materialIssueForm').on('submit', function (e) {
        let hasItem = false;
        let hasError = false;
        let firstErrorRow = null;

        $('.mi-issue-row').each(function () {
            const $row = $(this);
            const materialId = $row.find('.mi-rm-select').val();
            const qty = parseFloat($row.find('.mi-qty-input').val()) || 0;
            const rate = parseFloat($row.find('.mi-rate-input').val());

            if (!materialId || qty <= 0 || isNaN(rate) || rate < 0) {
                hasError = true;
                firstErrorRow = firstErrorRow || $row;
                return;
            }

            hasItem = true;

            if (!miValidateQty($row)) {
                hasError = true;
                firstErrorRow = firstErrorRow || $row;
            }
        });

        if (!hasItem || hasError) {
            e.preventDefault();
            alert('Please select material and enter a valid quantity/rate for every row. Qty cannot exceed available stock.');
            if (firstErrorRow) {
                firstErrorRow.find('.mi-rm-select').trigger('focus');
            }
            return;
        }

        $('#saveIssueBtn').prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Saving...');
    });

    $(document).ready(function () {
        if (Array.isArray(miOldItems) && miOldItems.length > 0) {
            miOldItems.forEach(function (item) {
                miAddRow(item);
            });
        } else {
            miAddRow(null);
        }
    });
</script>
@endsection
