<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>&nbsp;</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            background-color: #f1f5f9;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }

        .invoice-half-portrait {
            width: 148mm;
            min-height: 210mm;
            margin: 12px auto 24px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 5mm 6mm 5mm;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
        }

        /* Top Header: Brand + Phones CENTERED, Date/Time/Invoice # big on top-right */
        .bill-top-bar {
            position: relative;
            border-bottom: 1.5px solid #0f766e;
            padding-bottom: 5px;
            margin-bottom: 4px;
            min-height: 54px;
        }
        .bill-brand-col {
            text-align: center;
            padding: 0 36mm 0 22mm;
        }
        .bill-logo-left {
            position: absolute;
            top: 0;
            left: 0;
            max-width: 20mm;
            max-height: 16mm;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }
        .bill-logo-left img {
            max-width: 20mm;
            max-height: 16mm;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .bill-brand {
            font-size: 24px;
            font-weight: 900;
            color: #000;
            letter-spacing: 0.2px;
            line-height: 1.1;
            margin: 0;
        }
        .bill-type {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.6px;
            color: #000;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .bill-phones {
            font-size: 12px;
            font-weight: 800;
            color: #000;
            margin-top: 2px;
            line-height: 1.25;
        }
        .bill-meta-right {
            position: absolute;
            top: 0;
            right: 0;
            text-align: right;
            line-height: 1.25;
            white-space: nowrap;
        }
        .bill-inv-no {
            font-size: 19px;
            font-weight: 900;
            color: #000;
            letter-spacing: 0.3px;
            line-height: 1.15;
            margin-top: 2px;
        }
        .bill-datetime {
            font-size: 12px;
            color: #000;
            font-weight: 900;
        }
        .bill-submeta {
            font-size: 11px;
            color: #000;
            font-weight: 900;
            margin-top: 1px;
        }

        /* Customer + Address + Phone on ONE compact line */
        .customer-line {
            font-size: 12.5px;
            font-weight: 700;
            color: #000;
            padding: 3px 0 4px;
            border-bottom: 1.5px solid #000;
            margin-bottom: 4px;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
        }
        .customer-line .cust-main {
            flex: 1;
            line-height: 1.25;
            font-size: 18px;
            font-weight: 900;
            color: #000;
        }
        .customer-line .cust-name {
            font-size: 18px;
            font-weight: 900;
            color: #000;
        }
        .customer-line .cust-addr {
            font-weight: 700;
            font-size: 11px;
            color: #000;
        }
        .customer-line .cust-ph {
            font-weight: 800;
            font-size: 11.5px;
            color: #000;
            white-space: nowrap;
        }

        /* Clean, bold, bigger bordered table — no overlapping headers */
        .table-bill {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
        }
        .table-bill th {
            background: #e2e8f0;
            color: #000 !important;
            font-size: 13px;
            font-weight: 900 !important;
            -webkit-text-stroke: 0.45px #000;
            padding: 3.5px 4px;
            border: 1.5px solid #000;
            white-space: nowrap;
        }
        .table-bill td {
            padding: 3px 4px;
            font-size: 14px;
            font-weight: 900 !important;
            -webkit-text-stroke: 0.4px #000;
            line-height: 1.2;
            border: 1.5px solid #000;
            vertical-align: middle;
            overflow: hidden;
            word-wrap: break-word;
            color: #000 !important;
        }
        .table-bill tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .table-bill tfoot td {
            background: #e2e8f0;
            color: #000 !important;
            font-weight: 900 !important;
            -webkit-text-stroke: 0.45px #000;
            font-size: 14px;
            padding: 4px 5px;
            border: 1.5px solid #000;
        }
        .table-bill td.col-code {
            white-space: nowrap;
            font-size: 12px;
            font-weight: 900;
        }
        .invoice-half-portrait.is-continued-page .table-bill {
            flex: 1 1 auto !important;
        }
        .invoice-half-portrait.is-continued-page .table-bill th {
            font-size: 14px;
            padding: 5px 5px;
        }
        .invoice-half-portrait.is-continued-page .table-bill td {
            font-size: 15.5px;
            padding: 5px 5px;
            line-height: 1.25;
        }
        .invoice-half-portrait.is-continued-page .table-bill td.col-code {
            font-size: 13.5px;
        }
        .continued-footer {
            margin-top: 4px;
            padding-top: 2px;
            border-top: 1px solid #94a3b8;
            text-align: right;
            font-size: 10px;
            font-weight: 800;
            color: #000;
            line-height: 1.1;
        }

        .totals-wrap {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-top: 8px;
        }
        .totals-notes {
            flex: 1;
            font-size: 11.5px;
            font-weight: 700;
            color: #000;
            line-height: 1.35;
        }
        .totals-box {
            width: auto;
            min-width: 62mm;
            flex-shrink: 0;
            border-collapse: collapse;
            font-size: 13px;
        }
        .totals-box td {
            padding: 2px 5px;
            line-height: 1.2;
        }
        .totals-box td.lbl {
            text-align: right;
            font-weight: 900 !important;
            -webkit-text-stroke: 0.3px #000;
            color: #000;
            padding-right: 6px;
            white-space: nowrap;
        }
        .totals-box td.val {
            text-align: right;
            border: 1.5px solid #000;
            min-width: 26mm;
            white-space: nowrap;
            font-weight: 900 !important;
            -webkit-text-stroke: 0.3px #000;
            color: #000;
            background: #fff;
        }
        .totals-box tr.row-highlight td.val {
            background: #f1f5f9;
            font-size: 14px;
            font-weight: 900 !important;
            -webkit-text-stroke: 0.35px #000;
        }

        /* Signatures pinned to bottom */
        .sig-footer {
            margin-top: auto;
            padding-top: 32px;
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 11px;
            color: #000;
        }
        .sig-col {
            flex: 1;
            text-align: center;
        }
        .sig-line {
            border-top: 1.5px solid #000;
            padding-top: 4px;
            font-weight: 800;
            color: #000;
            font-size: 11px;
        }
        .sig-sub {
            font-size: 10.5px;
            font-weight: 700;
            color: #000;
            margin-top: 2px;
        }

        @media print {
            html, body {
                background: #fff !important;
                color: #000 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-half-portrait {
                width: 100% !important;
                max-width: 100% !important;
                min-height: 283mm !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                display: flex !important;
                flex-direction: column !important;
            }
            .sig-footer {
                margin-top: auto !important;
                padding-top: 16mm !important;
                padding-bottom: 4mm !important;
            }
            .table-bill th,
            .table-bill tfoot td,
            .totals-box tr.row-highlight td.val {
                background: #e2e8f0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .table-bill tbody tr:nth-child(even) {
                background: #f8fafc !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .a4-page-wrapper.page-break {
                page-break-after: always !important;
                break-after: page !important;
            }
            /* A4 Half (Prints in top 210x148mm of A4 Portrait so Epson L3250 on A4 prints without scaling/auto-rotating) */
            body.print-a4-half {
                width: 210mm !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }
            body.print-a4-half .a4-page-wrapper {
                position: relative !important;
                width: 210mm !important;
                height: 296mm !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: hidden !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            body.print-a4-half .a4-page-wrapper.page-break {
                page-break-after: always !important;
                break-after: page !important;
            }
            body.print-a4-half .a4-page-wrapper:last-of-type {
                page-break-after: avoid !important;
                break-after: avoid !important;
            }
            body.print-a4-half .invoice-half-portrait {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 148mm !important;
                max-width: 148mm !important;
                height: 210mm !important;
                min-height: 210mm !important;
                margin: 0 !important;
                padding: 3mm 4mm 3mm !important;
                border: none !important;
                transform-origin: top left !important;
                transform: translateY(148mm) rotate(-90deg) !important;
                box-sizing: border-box !important;
            }
            body.print-a4-half .bill-top-bar {
                margin-top: 0 !important;
                padding-top: 0 !important;
            }
            body.print-a4-half .sig-footer {
                margin-top: auto !important;
                margin-bottom: 0 !important;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
            }
            body.print-a4-half .table-bill th {
                font-size: 11px !important;
                font-weight: 900 !important;
                -webkit-text-stroke: 0.45px #000 !important;
                color: #000 !important;
                padding: 2.5px 3px !important;
            }
            body.print-a4-half .table-bill td {
                font-size: 11.5px !important;
                font-weight: 900 !important;
                -webkit-text-stroke: 0.4px #000 !important;
                color: #000 !important;
                padding: 2px 3px !important;
                line-height: 1.15 !important;
            }
            body.print-a4-half .table-bill tfoot td {
                font-size: 11.5px !important;
                font-weight: 900 !important;
                -webkit-text-stroke: 0.45px #000 !important;
                color: #000 !important;
                padding: 2.5px 3px !important;
            }
            body.print-a4-half .invoice-half-portrait.is-continued-page .table-bill th {
                font-size: 11.5px !important;
                padding: 3px 3px !important;
            }
            body.print-a4-half .invoice-half-portrait.is-continued-page .table-bill td {
                font-size: 12.5px !important;
                padding: 3px 3px !important;
                line-height: 1.2 !important;
            }
            body.print-a4-half .invoice-half-portrait.is-continued-page .table-bill td.col-code {
                font-size: 11px !important;
            }
        }
    </style>
    <style id="dynamicPageRule">
        @page { size: A4 portrait; margin: 5mm 8mm; }
    </style>
</head>
<body>

@php
    $receiptBranch = $receiptBranch
        ?? $sale->branch
        ?? ($sale->branch_id ? \App\Models\Branch::find($sale->branch_id) : null)
        ?? \App\Models\Branch::find(active_branch_id())
        ?? \App\Models\Branch::first();

    $shopTitle = shop_name() ?: sys_setting('software_name', 'ProWave Technologies');
    $logoUrl = (function_exists('receipt_logo_url') && receipt_logo_url()) ? receipt_logo_url() : null;
    $branchAddress = !empty($receiptBranch?->address) ? $receiptBranch->address : '';
    $rawPhone = !empty($receiptBranch?->number) ? $receiptBranch->number : (!empty($receiptBranch?->phone) ? $receiptBranch->phone : '');
    $branchPhone = preg_replace('/^Phone:\s*/i', '', $rawPhone);
    $returnTo = request('return_to', route('sale.screen'));

    $invoiceDateTime = \Carbon\Carbon::parse($sale->created_at)->timezone(config('app.timezone', 'Asia/Karachi'));
    $partyName = $distributor ? $distributor->name : $sale->customer_display_name;
    $partyPhone = $distributor ? ($distributor->phone ?: '') : ($sale->customer_relation->phone ?? ($sale->customer_relation->mobile ?? ''));
    $partyAddress = $distributor
        ? ($distributor->address ?: ($distributor->area ?: ''))
        : ($sale->customer_relation->address ?? '');

    $totalQtySum = 0;
    $totalTOSum = 0;
    $totalItemDiscSum = 0;
    $invReturnCost = 0;
    $invNewCost = 0;
    foreach ($saleItems as $it) {
        $qVal = (float)($it['qty'] ?? 0);
        $tVal = (float)($it['total'] ?? 0);
        $totalQtySum += $qVal;
        $totalTOSum += (float)($it['trade_offer'] ?? 0);
        $totalItemDiscSum += (float)($it['discount'] ?? 0);
        if ($qVal < 0) {
            $invReturnCost += abs($tVal);
        } else {
            $invNewCost += $tVal;
        }
    }
    if ($invReturnCost == 0 && isset($saleReturn) && $saleReturn) {
        $invReturnCost = (float)($saleReturn->total_net ?? 0);
    }

    $extraDisc = (float)($sale->total_extradiscount ?? 0);
    $grossTotal = (float)($sale->total_bill_amount ?? 0);
    $netAmount = (float)($sale->total_net ?? max(0, $grossTotal - $extraDisc));
    $cashPaid = (float)($sale->cash ?? 0);
    $cardPaid = (float)($sale->card ?? 0);
    $totalPaid = $cashPaid + $cardPaid;
    $remainingBal = max(0, $netAmount - $totalPaid);
    $hasCustomerAccount = ($distributor !== null) || ($sale->customer_relation !== null);
    $totalCustBal = (float)($customerLedgerBalance ?? 0);
    $billNewBal = $netAmount - $totalPaid;
    $prevCustBal = $totalCustBal - $billNewBal;
    $hasAnyDiscount = ($totalItemDiscSum > 0) || ($extraDisc > 0);
    $paymentLabel = $cashPaid > 0 ? 'Cash' : ($cardPaid > 0 ? 'Bank' : 'Credit');
@endphp

<!-- Top Action Bar (Screen Only) -->
<div class="container no-print py-3 text-center">
    <button type="button" onclick="printA4Full()" class="btn btn-dark rounded-pill px-4 me-2 shadow-sm fw-bold">
        <i class="fas fa-print me-1"></i> Print Invoice (A4)
    </button>
    <button type="button" onclick="printA4Half()" class="btn btn-success rounded-pill px-4 me-2 shadow-sm fw-bold">
        <i class="fas fa-file-alt me-1"></i> Print A4 Half (A5)
    </button>
    <a href="{{ $returnTo }}" class="btn btn-outline-primary rounded-pill px-4 me-2 shadow-sm">
        <i class="fas fa-arrow-left me-1"></i> Back to Sale Screen
    </a>
    <button onclick="window.close()" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
        Close
    </button>
    <div class="mt-2 small text-muted">
        <i class="fas fa-info-circle me-1"></i>
        <strong>A4 Half (Epson L3250):</strong> Paper <strong>A4</strong> &bull; Layout <strong>Portrait</strong> &bull; Margins <strong>None</strong> &bull; Scale <strong>100%</strong> (Top 210&times;148mm half-sheet par seedha print hoga)
    </div>
</div>

@php
    $itemChunks = count($saleItems ?? []) > 0 ? array_chunk($saleItems, 25, true) : [[]];
    $totalPages = count($itemChunks);
@endphp

@foreach($itemChunks as $pageIdx => $pageItems)
@php
    $isLastPage = ($pageIdx === $totalPages - 1);
@endphp
<div class="a4-page-wrapper {{ !$isLastPage ? 'page-break' : '' }}">
<div class="invoice-half-portrait {{ !$isLastPage ? 'is-continued-page' : '' }}">
    <!-- Top Header: Logo Left, Brand + Address + Phone Centered, Date/Time/Big Invoice # Right -->
    <div class="bill-top-bar">
        @if($logoUrl)
        <div class="bill-logo-left">
            <img src="{{ $logoUrl }}" alt="{{ $shopTitle }}">
        </div>
        @endif
        <div class="bill-brand-col">
            <h1 class="bill-brand">{{ $shopTitle }}</h1>
            <div class="bill-type">
                ESTIMATE @if($branchAddress) &bull; {{ $branchAddress }} @endif
            </div>
            @if($branchPhone)
            <div class="bill-phones">
                <i class="fas fa-phone-alt me-1" style="font-size: 9px;"></i>{{ $branchPhone }}
            </div>
            @endif
        </div>
        <div class="bill-meta-right">
            <div class="bill-datetime">Date: {{ $invoiceDateTime->format('d-m-y') }}</div>
            <div class="bill-datetime">Time: {{ $invoiceDateTime->format('h:i A') }}</div>
            <div class="bill-inv-no">{{ $sale->invoice_no }}</div>
            <div class="bill-submeta">{{ $paymentLabel }} &bull; {{ $sale->user->name ?? 'Admin' }}</div>
        </div>
    </div>

    <!-- Customer / Distributor & Address on ONE line -->
    <div class="customer-line">
        <div class="cust-main">
            <strong>{{ $distributor ? 'Distributor:' : 'Customer:' }}</strong> <span class="cust-name">{{ $partyName }}</span>
            @if($distributor && !empty($distributor->code))
                <span class="cust-addr">({{ $distributor->code }})</span>
            @endif
            @if($partyAddress)
                <span class="cust-addr"> &mdash; {{ $partyAddress }}</span>
            @endif
        </div>
        @if($partyPhone)
            <div class="cust-ph">Ph: {{ $partyPhone }}</div>
        @endif
    </div>

    <!-- Clean Bordered Items Table -->
    <table class="table-bill">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">Sr</th>
                <th style="width: 14%;" class="text-center">Code</th>
                <th style="width: {{ $hasAnyDiscount ? '35%' : '46%' }};">Item</th>
                <th style="width: 8%;" class="text-center">Qty</th>
                <th style="width: 11%;" class="text-end">Rate</th>
                @if($hasAnyDiscount)
                    <th style="width: 11%;" class="text-end">Disc</th>
                @endif
                <th style="width: 15%;" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pageItems as $idx => $item)
            @php
                $qty = (float)($item['qty'] ?? 0);
                $price = (float)($item['price'] ?? 0);
                $itemDiscount = (float)($item['discount'] ?? 0);
                $to = (float)($item['trade_offer'] ?? 0);
                $lineTotal = (float)($item['total'] ?? 0);
                $qtyDisplay = rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
            @endphp
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td class="text-center col-code">{{ $item['item_code'] ?: '-' }}</td>
                <td>
                    {{ $item['item_name'] }}
                    @if($qty < 0)
                        <span style="font-size: 9px; font-weight: 800; color: #b91c1c;">[RETURN]</span>
                    @endif
                    @if($to > 0)
                        <span style="font-size: 9px; font-weight: 700; color: #0f766e;"> +{{ (float)$to }}F</span>
                    @endif
                </td>
                <td class="text-center">{{ $qtyDisplay }}</td>
                <td class="text-end">{{ fmod($price, 1) == 0 ? number_format($price, 0) : number_format($price, 2) }}</td>
                @if($hasAnyDiscount)
                    <td class="text-end">{{ $itemDiscount > 0 ? (fmod($itemDiscount, 1) == 0 ? number_format($itemDiscount, 0) : number_format($itemDiscount, 2)) : '-' }}</td>
                @endif
                <td class="text-end">{{ number_format($lineTotal, 0) }}</td>
            </tr>
            @endforeach
        </tbody>
        @if($isLastPage)
        <tfoot>
            <tr>
                <td colspan="3" class="text-end">Total:</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($totalQtySum, 2, '.', ''), '0'), '.') }}</td>
                <td class="text-end">@if($totalTOSum > 0)<span style="font-size: 9px;">+{{ (float)$totalTOSum }}F</span>@endif</td>
                @if($hasAnyDiscount)
                    <td class="text-end">{{ $totalItemDiscSum > 0 ? (fmod($totalItemDiscSum, 1) == 0 ? number_format($totalItemDiscSum, 0) : number_format($totalItemDiscSum, 2)) : '-' }}</td>
                @endif
                <td class="text-end">{{ number_format($grossTotal, 0) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>

    @if($isLastPage)
    <!-- Totals Section -->
    <div class="totals-wrap">
        <div class="totals-notes">
            @if(!empty($sale->reference))
                <div><strong>Ref / M.Bill:</strong> {{ $sale->reference }}</div>
            @endif
            @if($distributor && isset($distributor->current_balance))
                <div><strong>Ledger Bal:</strong> Rs. {{ number_format($distributor->current_balance, 2) }}</div>
            @endif
            <div style="margin-top: 2px;">Please check goods before leaving. Claims within 24 hrs.</div>
        </div>
        <table class="totals-box">
            @php
                $displayPrevBal = $hasCustomerAccount ? $prevCustBal : 0;
                $displayTotBal  = $hasCustomerAccount ? $totalCustBal : $remainingBal;
            @endphp
            @if($extraDisc > 0)
            <tr>
                <td class="lbl">Gross:</td>
                <td class="val">{{ number_format($grossTotal, 0) }}</td>
            </tr>
            <tr>
                <td class="lbl">Discount:</td>
                <td class="val">-{{ number_format($extraDisc, 0) }}</td>
            </tr>
            @endif
            <tr>
                <td class="lbl" style="color: #b91c1c;">Return:</td>
                <td class="val" style="color: #b91c1c;">{{ $invReturnCost > 0 ? '-' . number_format($invReturnCost, 0) : '0' }}</td>
            </tr>
            <tr class="row-highlight">
                <td class="lbl">Net Amount:</td>
                <td class="val">{{ number_format($netAmount, 0) }}</td>
            </tr>
            <tr>
                <td class="lbl">Previous Balance:</td>
                <td class="val">{{ number_format($displayPrevBal, 0) }}</td>
            </tr>
            <tr>
                <td class="lbl">Received Amount:</td>
                <td class="val">{{ number_format($totalPaid, 0) }}</td>
            </tr>
            @if($cardPaid > 0 && $cashPaid > 0)
            <tr>
                <td class="lbl" style="font-size: 11px;">(Cash / Bank):</td>
                <td class="val" style="font-size: 11px;">{{ number_format($cashPaid, 0) }} / {{ number_format($cardPaid, 0) }}</td>
            </tr>
            @endif
            <tr class="row-highlight">
                <td class="lbl">Balance:</td>
                <td class="val">{{ number_format($displayTotBal, 0) }}</td>
            </tr>
        </table>
    </div>

    <!-- Bottom Signatures (Pinned to bottom of A4 page) -->
    <div class="sig-footer">
        <div class="sig-col">
            <div class="sig-line">Prepared By (Cashier)</div>
            <div class="sig-sub">{{ $sale->user->name ?? 'Admin' }}</div>
        </div>
        <div class="sig-col">
            <div class="sig-line">Checked &amp; Dispatched By</div>
            <div class="sig-sub">Store / Warehouse Incharge</div>
        </div>
        <div class="sig-col">
            <div class="sig-line">{{ $distributor ? 'Distributor' : 'Customer' }} Signature &amp; Stamp</div>
            <div class="sig-sub">{{ $partyName }}</div>
        </div>
    </div>
    @else
    <div class="continued-footer">
        Page {{ $pageIdx + 1 }} of {{ $totalPages }} &mdash; Continued on next page...
    </div>
    @endif
</div>
</div>
@endforeach

<script>
    const INVOICE_TOTAL_PAGES = {{ $totalPages }};
    function setPrintPageRule(css) {
        const el = document.getElementById('dynamicPageRule');
        if (el) el.textContent = css;
    }

    function printA4Full() {
        document.body.classList.remove('print-a4-half', 'multi-page');
        setPrintPageRule('@page { size: A4 portrait; margin: 5mm 8mm; }');
        setTimeout(() => window.print(), 60);
    }

    function printA4Half() {
        document.body.classList.add('print-a4-half');
        document.body.classList.toggle('multi-page', INVOICE_TOTAL_PAGES > 1);
        setPrintPageRule('@page { size: A4 portrait; margin: 0mm; }');
        setTimeout(() => window.print(), 60);
    }

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('autoprint') === '1') {
        window.onload = function() {
            setTimeout(function() {
                if (urlParams.get('format') === 'half') {
                    printA4Half();
                } else {
                    printA4Full();
                }
            }, 350);
        };
    }
</script>
</body>
</html>
