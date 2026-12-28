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

        /* A5 Portrait (148mm x 210mm) — compact top, big readable items */
        .invoice-half-portrait {
            width: 148mm;
            min-height: 210mm;
            margin: 12px auto 24px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 4mm 5mm 5mm;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
        }

        /* Top Header — compact reference style */
        .bill-top-bar {
            border-bottom: 1.5px solid #000;
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        .bill-brand-row {
            text-align: center;
            margin-bottom: 3px;
        }
        .bill-brand {
            font-size: 20px;
            font-weight: 800;
            color: #dc2626;
            letter-spacing: 0.3px;
            line-height: 1.1;
            margin: 0;
        }
        .bill-type {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 3px;
            color: #15803d;
            text-transform: uppercase;
            margin-top: 1px;
        }
        .bill-meta-grid {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 8px;
            font-size: 9.5px;
            line-height: 1.3;
            color: #000;
        }
        .bill-meta-left {
            flex: 1;
        }
        .bill-meta-left .bill-phones {
            font-size: 10px;
            font-weight: 700;
            color: #000;
        }
        .bill-meta-left .bill-vno {
            font-size: 10.5px;
            font-weight: 700;
            color: #000;
            margin-top: 1px;
        }
        .bill-meta-left .bill-vno span {
            font-size: 12px;
            font-weight: 900;
            letter-spacing: 0.3px;
        }
        .bill-meta-right {
            text-align: right;
            white-space: nowrap;
        }
        .bill-datetime {
            font-size: 9.5px;
            color: #000;
            font-weight: 600;
        }
        .bill-submeta {
            font-size: 9px;
            color: #334155;
            margin-top: 1px;
        }

        /* Customer + Address + Phone on ONE compact line */
        .customer-line {
            font-size: 10px;
            color: #000;
            padding: 2px 0 3px;
            border-bottom: 1px solid #94a3b8;
            margin-bottom: 3px;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
        }
        .customer-line .cust-main {
            flex: 1;
            line-height: 1.2;
        }
        .customer-line .cust-addr {
            font-weight: 400;
            font-size: 9.5px;
            color: #334155;
        }
        .customer-line .cust-ph {
            font-weight: 600;
            font-size: 9.5px;
            color: #000;
            white-space: nowrap;
        }

        /* Bigger, clearer table fonts — tuned so 30+ items fit on 1 A5 Portrait sheet */
        .table-bill {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
        }
        .table-bill th {
            background: #e5e7eb;
            color: #000;
            font-size: 9.5px;
            font-weight: 700;
            padding: 2px 3px;
            border: 1px solid #9ca3af;
            white-space: nowrap;
        }
        .table-bill td {
            padding: 1.5px 3px;
            font-size: 9.5px;
            line-height: 1.15;
            border: 1px solid #d1d5db;
            vertical-align: middle;
            overflow: hidden;
            word-wrap: break-word;
            color: #000;
        }
        .table-bill tbody tr:nth-child(even) {
            background-color: #f3f4f6;
        }
        .table-bill tfoot td {
            background: #e5e7eb;
            font-weight: 700;
            font-size: 10px;
            padding: 2px 3px;
            border: 1px solid #9ca3af;
        }

        /* Extra-compact mode when bill has more than 30 items */
        .invoice-half-portrait.extra-compact .table-bill td {
            padding: 1px 2.5px;
            font-size: 8.5px;
            line-height: 1.08;
        }
        .invoice-half-portrait.extra-compact .bill-top-bar {
            min-height: 40px;
            padding-bottom: 3px;
            margin-bottom: 2px;
        }
        .invoice-half-portrait.extra-compact .sig-footer {
            padding-top: 6px !important;
        }

        .totals-wrap {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-top: 6px;
        }
        .totals-notes {
            flex: 1;
            font-size: 9.5px;
            color: #334155;
            line-height: 1.3;
        }
        .totals-box {
            width: 56mm;
            border-collapse: collapse;
            font-size: 11px;
        }
        .totals-box td {
            padding: 2px 4px;
            line-height: 1.25;
        }
        .totals-box td.lbl {
            text-align: right;
            font-weight: 700;
            color: #1e293b;
            padding-right: 6px;
            white-space: nowrap;
        }
        .totals-box td.val {
            text-align: right;
            border: 1px solid #64748b;
            min-width: 24mm;
            font-weight: 700;
            color: #000;
            background: #fff;
        }
        .totals-box tr.row-highlight td.val {
            background: #f1f5f9;
            font-size: 11.5px;
        }

        /* Signatures matching Full A4 Invoice */
        .sig-footer {
            margin-top: auto;
            padding-top: 18px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 9.5px;
            color: #334155;
        }
        .sig-col {
            flex: 1;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #475569;
            padding-top: 3px;
            font-weight: 700;
            color: #000;
            font-size: 9px;
        }
        .sig-sub {
            font-size: 8.5px;
            color: #475569;
            margin-top: 1px;
        }

        @media print {
            @page {
                size: A5 landscape;
                margin: 0mm;
            }
            html, body {
                background: #fff !important;
                color: #000 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 210mm !important;
                height: 148mm !important;
                overflow: hidden !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-half-portrait {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 148mm !important;
                max-width: 148mm !important;
                height: 210mm !important;
                min-height: 210mm !important;
                margin: 0 !important;
                padding: 3mm 4mm 3mm !important;
                border: none !important;
                box-shadow: none !important;
                display: flex !important;
                flex-direction: column !important;
                transform-origin: top left !important;
                transform: translateY(148mm) rotate(-90deg) !important;
                box-sizing: border-box !important;
                page-break-after: avoid !important;
                break-inside: avoid !important;
            }
            .bill-top-bar {
                margin-top: 0 !important;
                padding-top: 0 !important;
            }
            .sig-footer {
                margin-top: auto !important;
                margin-bottom: 0 !important;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
            }
            .sig-footer {
                margin-top: auto !important;
                padding-top: 4mm !important;
            }
            .table-bill th,
            .table-bill tfoot td,
            .totals-box tr.row-highlight td.val {
                background: #e5e7eb !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .table-bill tbody tr:nth-child(even) {
                background: #f3f4f6 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

@php
    $bookerDisplayName = null;
    if ($sale->booker) {
        $bookerDisplayName = $sale->booker->name;
    } elseif ($sale->notes && str_contains($sale->notes, 'Booked by:')) {
        $bookerDisplayName = trim(rtrim(\Illuminate\Support\Str::after($sale->notes, 'Booked by: '), ')'));
    }

    $distAddressParts = array_filter([$distributor->area ?? null, $distributor->city ?? null]);
    $distAddress = !empty($distAddressParts) ? implode(', ', $distAddressParts) : '';
    $distPhone = $distributor->phone ?: '';
    $distAltPhone = $distributor->secondary_phone ?? ($distributor->alternate_phone ?? '');

    $cust = $sale->customer;
    $custShopName = $cust?->shop_name ?: ($cust?->name ?: 'Walk-in Customer');
    $custOwnerName = $cust?->owner_name ?: ($cust?->contact_person ?: null);
    $custPhone = $cust?->phone ?: ($cust?->mobile ?: '');
    $custAddressParts = array_filter([$cust?->address ?? null, $cust?->area ?? null]);
    $custAddress = !empty($custAddressParts) ? implode(', ', $custAddressParts) : '';

    $created = $sale->created_at ? \Carbon\Carbon::parse($sale->created_at)->timezone(config('app.timezone', 'Asia/Karachi')) : now();
    $invoiceDateTime = $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->setTime($created->hour, $created->minute, $created->second) : $created;

    $computedGross = 0;
    $computedItemDiscount = 0;
    $computedNet = 0;
    $totalQtySum = 0;
    $totalTOSum = 0;

    foreach ($sale->items as $it) {
        $qty = (float)($it->qty ?? 0);
        $to = (float)($it->trade_offer ?? 0);
        $price = (float)($it->unit_price ?? 0);
        $disc = (float)($it->discount ?? 0);
        $totalQtySum += $qty;
        $totalTOSum += $to;
        $lGross = ($qty * $price);
        $computedGross += $lGross;
        $computedItemDiscount += $disc;
        $computedNet += max(0, $lGross - $disc);
    }

    $rawDiscount = (float)($sale->discount ?? 0);
    if ($computedItemDiscount > 0 && abs($rawDiscount - (2 * $computedItemDiscount)) < 0.05) {
        $totalDiscount = $computedItemDiscount;
    } elseif ($rawDiscount > 0) {
        $totalDiscount = $rawDiscount;
    } else {
        $totalDiscount = $computedItemDiscount;
    }

    $grossTotal = $computedGross > 0 ? $computedGross : (float)($sale->subtotal ?? 0);
    $netAmount = $computedNet > 0 ? $computedNet : max(0, $grossTotal - $totalDiscount);
    $paidAmount = (float)($sale->paid_amount ?? 0);
    $actualRemainingDue = max(0, $netAmount - $paidAmount);
    $hasAnyDiscount = $totalDiscount > 0;
    $paymentLabel = ucfirst($sale->payment_type ?: ($paidAmount >= $netAmount ? 'Cash' : ($paidAmount > 0 ? 'Partial' : 'Credit')));
@endphp

<!-- Top Action Bar (Screen Only) -->
<div class="container no-print py-3 text-center">
    <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 me-2 shadow-sm fw-bold">
        <i class="fas fa-print me-1"></i> Print A4 Half (Portrait)
    </button>
    <a href="{{ route('distributor.sales.invoice_a4', $sale->id) }}" class="btn btn-outline-primary rounded-pill px-3 me-2 shadow-sm">
        <i class="fas fa-file-invoice me-1"></i> Full A4
    </a>
    <a href="{{ route('distributor.sales.receipt', $sale->id) }}" class="btn btn-outline-secondary rounded-pill px-3 me-2 shadow-sm">
        <i class="fas fa-receipt me-1"></i> Thermal (80mm)
    </a>
    <a href="{{ route('distributor.sales.create') }}" class="btn btn-success rounded-pill px-3 me-2 shadow-sm">
        <i class="fas fa-plus me-1"></i> New Sale
    </a>
    <a href="{{ route('distributor.sales.index') }}" class="btn btn-outline-dark rounded-pill px-3 shadow-sm">
        <i class="fas fa-list me-1"></i> Sales List
    </a>
    <div class="mt-2 small text-muted">
        <i class="fas fa-info-circle me-1"></i>
        <strong>A4 Half (Epson L3250):</strong> Paper <strong>A5</strong> &bull; Layout <strong>Landscape</strong> &bull; Margins <strong>None</strong> &bull; Scale <strong>100%</strong> (Preview sideways dikhta hai, printer se seedha niklega)
    </div>
</div>

<div class="invoice-half-portrait {{ $sale->items->count() > 30 ? 'extra-compact' : '' }}">
    <!-- Compact Top Header (Reference Style) -->
    <div class="bill-top-bar">
        <div class="bill-brand-row">
            <h1 class="bill-brand">{{ $distributor->name }}</h1>
            <div class="bill-type">
                ESTIMATE / INVOICE @if($distAddress) &bull; {{ $distAddress }} @endif
            </div>
        </div>
        <div class="bill-meta-grid">
            <div class="bill-meta-left">
                <div class="bill-phones">
                    <i class="fas fa-phone-alt me-1" style="font-size: 8.5px;"></i>0313-8729200 / 0300-9866100
                </div>
                <div class="bill-vno">V No: <span>{{ $sale->invoice_no }}</span></div>
            </div>
            <div class="bill-meta-right">
                <div class="bill-datetime"><strong>Date:</strong> {{ $invoiceDateTime->format('d-m-y') }}</div>
                <div class="bill-datetime"><strong>Time:</strong> {{ $invoiceDateTime->format('h:i A') }}</div>
                <div class="bill-submeta">{{ $paymentLabel }} &bull; {{ $bookerDisplayName ?: ($distributor->name ?? 'Admin') }}</div>
            </div>
        </div>
    </div>

    <!-- Customer & Address on ONE line -->
    <div class="customer-line">
        <div class="cust-main">
            <strong>Customer:</strong> {{ $custShopName }}@if($custOwnerName && strtolower($custOwnerName) !== strtolower($custShopName)) ({{ $custOwnerName }})@endif
            @if($custAddress)
                <span class="cust-addr"> &mdash; {{ $custAddress }}</span>
            @endif
        </div>
        @if($custPhone)
            <div class="cust-ph">Ph: {{ $custPhone }}</div>
        @endif
    </div>

    <!-- Bigger, Cleaner Items Table -->
    <table class="table-bill">
        <thead>
            <tr>
                <th style="width: 12%;" class="text-center">Code</th>
                <th style="width: {{ $hasAnyDiscount ? '40%' : '48%' }};">Item</th>
                <th style="width: 9%;" class="text-center">Qty</th>
                <th style="width: 13%;" class="text-end">Rate</th>
                @if($hasAnyDiscount)
                    <th style="width: 10%;" class="text-end">Disc</th>
                @endif
                <th style="width: {{ $hasAnyDiscount ? '16%' : '18%' }};" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
            @php
                $qty = (float)($item->qty ?? 0);
                $to = (float)($item->trade_offer ?? 0);
                $price = (float)($item->unit_price ?? 0);
                $disc = (float)($item->discount ?? 0);
                $lineGross = $qty * $price;
                $lineNet = max(0, ((float)$item->subtotal > 0 ? (float)$item->subtotal : $lineGross) - $disc);
                $prodCode = $item->product->item_code ?? ($item->product->code ?? '-');
                $variantLabel = $item->variant ? ($item->variant->size_label ?: $item->variant->variant_name) : null;
                $qtyDisplay = rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
            @endphp
            <tr>
                <td class="text-center" style="font-size: 9.5px;">{{ $prodCode }}</td>
                <td>
                    {{ $item->product->item_name ?? 'Product' }}@if($variantLabel) <span style="font-size: 9.5px; color: #334155;">({{ $variantLabel }})</span>@endif
                    @if($to > 0)
                        <span style="font-size: 9px; font-weight: 700; color: #0f766e;"> +{{ (float)$to }}F</span>
                    @endif
                </td>
                <td class="text-center fw-bold">{{ $qtyDisplay }}</td>
                <td class="text-end">{{ fmod($price, 1) == 0 ? number_format($price, 0) : number_format($price, 2) }}</td>
                @if($hasAnyDiscount)
                    <td class="text-end">{{ $disc > 0 ? (fmod($disc, 1) == 0 ? number_format($disc, 0) : number_format($disc, 2)) : '-' }}</td>
                @endif
                <td class="text-end fw-semibold">{{ number_format($lineNet, 0) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="text-end">Total:</td>
                <td class="text-center">{{ rtrim(rtrim(number_format($totalQtySum, 2, '.', ''), '0'), '.') }}</td>
                <td class="text-end">@if($totalTOSum > 0)<span style="font-size: 9px;">+{{ (float)$totalTOSum }}F</span>@endif</td>
                @if($hasAnyDiscount)
                    <td class="text-end">{{ fmod($totalDiscount, 1) == 0 ? number_format($totalDiscount, 0) : number_format($totalDiscount, 2) }}</td>
                @endif
                <td class="text-end">{{ number_format($netAmount, 0) }}</td>
            </tr>
        </tfoot>
    </table>

    <!-- Totals Section -->
    <div class="totals-wrap">
        <div class="totals-notes">
            @if(!empty($sale->notes))
                <div><strong>Note:</strong> {{ $sale->notes }}</div>
            @endif
            @if(($cust?->current_balance ?? 0) > 0)
                <div><strong>Ledger Bal:</strong> Rs. {{ number_format($cust->current_balance, 2) }}</div>
            @endif
            <div style="margin-top: 2px;">Please check goods before leaving. Claims within 24 hrs.</div>
        </div>
        <table class="totals-box">
            @if($hasAnyDiscount)
            <tr>
                <td class="lbl">Gross:</td>
                <td class="val">{{ number_format($grossTotal, 2) }}</td>
            </tr>
            <tr>
                <td class="lbl">Disc:</td>
                <td class="val">-{{ number_format($totalDiscount, 2) }}</td>
            </tr>
            @endif
            <tr class="row-highlight">
                <td class="lbl">Net:</td>
                <td class="val">{{ number_format($netAmount, 0) }}</td>
            </tr>
            <tr>
                <td class="lbl">Cash:</td>
                <td class="val">{{ $paidAmount > 0 ? number_format($paidAmount, 0) : '' }}</td>
            </tr>
            <tr class="row-highlight">
                <td class="lbl">Bal:</td>
                <td class="val">{{ number_format($actualRemainingDue, 0) }}</td>
            </tr>
        </table>
    </div>

    <!-- Bottom Footer (Reference Style: User Name / Checked By / Packed By) -->
    <div class="sig-footer">
        <div class="sig-col">
            <div class="sig-sub" style="margin-bottom: 2px; font-weight: 600; color: #000;">{{ $bookerDisplayName ?: ($distributor->name ?? 'Admin') }}</div>
            <div class="sig-line">User Name</div>
        </div>
        <div class="sig-col">
            <div class="sig-sub" style="margin-bottom: 2px;">&nbsp;</div>
            <div class="sig-line">Checked By</div>
        </div>
        <div class="sig-col">
            <div class="sig-sub" style="margin-bottom: 2px;">&nbsp;</div>
            <div class="sig-line">Packed By</div>
        </div>
    </div>
</div>

<script>
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('autoprint') === '1' || urlParams.get('print') === 'true') {
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 350);
        };
    }
</script>
</body>
</html>
