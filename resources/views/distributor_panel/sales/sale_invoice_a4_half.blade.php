<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>A4 Half Invoice #{{ $sale->invoice_no }} — {{ $distributor->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            background-color: #f8fafc;
            color: #0f172a;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }

        .invoice-half-sheet {
            width: 210mm;
            min-height: 138mm;
            margin: 14px auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6mm 8mm;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
        }

        .cut-line-guide {
            width: 210mm;
            margin: 0 auto 20px;
            border-top: 1px dashed #94a3b8;
            text-align: center;
            position: relative;
        }
        .cut-line-guide span {
            background: #f8fafc;
            padding: 0 10px;
            color: #64748b;
            font-size: 10px;
            position: relative;
            top: -8px;
        }

        .invoice-header {
            border-bottom: 2px solid #0f766e;
            padding-bottom: 6px;
            margin-bottom: 7px;
        }

        .meta-strip {
            display: flex;
            gap: 8px;
            margin-bottom: 7px;
        }

        .info-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 8px;
            font-size: 10.5px;
            line-height: 1.32;
        }

        .table-invoice {
            width: 100% !important;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 6px !important;
        }

        .table-invoice th {
            background: #f1f5f9;
            text-transform: uppercase;
            font-size: 9px;
            font-weight: 700;
            color: #1e293b;
            padding: 4px 4px;
            border: 1px solid #cbd5e1;
            white-space: nowrap;
        }

        .table-invoice td {
            padding: 3.5px 4px;
            font-size: 10px;
            vertical-align: middle;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            word-wrap: break-word;
            line-height: 1.25;
        }

        .table-invoice tbody tr:nth-child(even) {
            background-color: #fbfcfe;
        }

        .table-invoice tfoot td {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-weight: 700;
            font-size: 10px;
            padding: 4px 4px;
        }

        .summary-row {
            display: flex;
            gap: 8px;
            margin-bottom: 8px;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 2px 4px;
            font-size: 10.5px;
        }

        .sig-row {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            margin-top: 14px;
            text-align: center;
            font-size: 9.5px;
            color: #475569;
        }

        .sig-box {
            flex: 1;
            border-top: 1px solid #94a3b8;
            padding-top: 3px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm 8mm 5mm 8mm;
            }
            html, body {
                background: #fff !important;
                color: #000 !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 9.5pt;
            }
            .no-print {
                display: none !important;
            }
            .invoice-half-sheet {
                width: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
            .table-invoice th {
                background: #f1f5f9 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .info-box {
                background: #f8fafc !important;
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
    $distAddress = !empty($distAddressParts) ? implode(', ', $distAddressParts) : 'Territory / Area';
    $distPhone = $distributor->phone ?: '-';

    $cust = $sale->customer;
    $custShopName = $cust?->shop_name ?: ($cust?->name ?: 'Walk-in Customer');
    $custOwnerName = $cust?->owner_name ?: ($cust?->contact_person ?: null);
    $custPhone = $cust?->phone ?: ($cust?->mobile ?: '-');
    $custAddressParts = array_filter([$cust?->address ?? null, $cust?->area ?? null, $cust?->city ?? null]);
    $custAddress = !empty($custAddressParts) ? implode(', ', $custAddressParts) : '-';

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

    $amountWords = '';
    try {
        if (class_exists('\NumberFormatter')) {
            $f = new \NumberFormatter("en", \NumberFormatter::SPELLOUT);
            $rupees = floor($netAmount);
            $paisa = round(($netAmount - $rupees) * 100);
            $words = ucwords($f->format($rupees)) . ' Rupees';
            if ($paisa > 0) {
                $words .= ' and ' . ucwords($f->format($paisa)) . ' Paisa';
            }
            $amountWords = $words . ' Only';
        }
    } catch (\Throwable $e) {}

    $actualRemainingDue = max(0, $netAmount - (float)$sale->paid_amount);
@endphp

<!-- Top Action Bar (Screen Only) -->
<div class="container no-print py-3 text-center">
    <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 me-2 shadow-sm fw-bold">
        <i class="fas fa-print me-1"></i> Print A4 Half Page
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
</div>

<div class="invoice-half-sheet">
    <!-- Header -->
    <div class="invoice-header d-flex justify-content-between align-items-start">
        <div>
            <h5 class="fw-bold mb-0 text-dark" style="font-size: 16px; letter-spacing: -0.3px;">{{ $distributor->name }}</h5>
            <div class="text-muted" style="font-size: 10px;">
                Authorized Distributor &bull; {{ $distAddress }} &bull; <strong>Ph:</strong> {{ $distPhone }}
            </div>
        </div>
        <div class="text-end">
            <span class="badge text-white px-2 py-1 rounded-pill" style="background: #0f766e; font-size: 8.5px; letter-spacing: 0.4px;">
                SALES INVOICE (A4 HALF)
            </span>
            <div class="fw-bold font-monospace text-dark" style="font-size: 14px; line-height: 1.2;">{{ $sale->invoice_no }}</div>
            <div class="text-muted" style="font-size: 9.5px;">
                <strong>Date:</strong> {{ $invoiceDateTime->format('d-m-Y h:i A') }}
            </div>
        </div>
    </div>

    <!-- Customer / Meta Strip -->
    <div class="meta-strip">
        <div class="info-box" style="flex: 1.35;">
            <div>
                <span class="text-uppercase fw-bold" style="font-size: 8.5px; color: #0f766e;">Billed To:</span>
                <strong class="text-dark ms-1" style="font-size: 11px;">{{ $custShopName }}</strong>
                @if($custOwnerName)
                    <span class="text-muted">({{ $custOwnerName }})</span>
                @endif
            </div>
            <div class="text-muted">
                <strong>Ph:</strong> {{ $custPhone }} &nbsp;|&nbsp; <strong>Addr:</strong> {{ $custAddress }}
            </div>
        </div>
        <div class="info-box" style="flex: 1;">
            <div class="d-flex justify-content-between">
                <span><strong>Payment:</strong> {{ ucfirst($sale->payment_type ?: ($sale->paid_amount >= $netAmount ? 'Cash Paid' : ($sale->paid_amount > 0 ? 'Partial' : 'Credit'))) }}</span>
                @if($bookerDisplayName)
                <span><strong>Booker:</strong> <span style="color: #0f766e; font-weight: 700;">{{ $bookerDisplayName }}</span></span>
                @endif
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-muted"><strong>Billed By:</strong> {{ $bookerDisplayName ?: ($distributor->name ?? 'Distributor') }}</span>
                <span><strong>Ledger Bal:</strong> <strong class="text-danger">Rs. {{ number_format($cust?->current_balance ?? 0, 2) }}</strong></span>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <table class="table-invoice">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">#</th>
                <th style="width: 38%;">Item Description / Variant</th>
                <th style="width: 8%;" class="text-center">Unit</th>
                <th style="width: 8%;" class="text-center">Qty</th>
                <th style="width: 8%;" class="text-center">T.O</th>
                <th style="width: 11%;" class="text-end">Rate</th>
                <th style="width: 10%;" class="text-end">Disc</th>
                <th style="width: 13%;" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $index => $item)
            @php
                $qty = (float)($item->qty ?? 0);
                $to = (float)($item->trade_offer ?? 0);
                $price = (float)($item->unit_price ?? 0);
                $disc = (float)($item->discount ?? 0);
                $lineGross = $qty * $price;
                $lineNet = max(0, ((float)$item->subtotal > 0 ? (float)$item->subtotal : $lineGross) - $disc);
                $unitName = $item->product->unit->name ?? ($item->product->unit ?? 'PC');
                $discPct = ($lineGross > 0 && $disc > 0) ? (($disc / $lineGross) * 100) : 0;
            @endphp
            <tr>
                <td class="text-center text-muted">{{ $index + 1 }}</td>
                <td>
                    <span class="fw-bold text-dark">{{ $item->product->item_name ?? 'Product' }}</span>
                    @if($item->variant)
                        <span class="text-muted" style="font-size: 9px;"> — {{ $item->variant->size_label ?: $item->variant->variant_name }}</span>
                    @endif
                </td>
                <td class="text-center text-muted">{{ strtoupper($unitName) }}</td>
                <td class="text-center fw-bold text-dark">{{ (float)$qty }}</td>
                <td class="text-center">
                    @if($to > 0)
                        <span class="text-success fw-bold">+{{ (float)$to }}</span>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
                <td class="text-end">{{ number_format($price, 2) }}</td>
                <td class="text-end text-danger">
                    @if($disc > 0)
                        -{{ number_format($disc, 2) }}
                        @if($discPct > 0 && $discPct < 100)
                            <div style="font-size: 8px;">({{ round($discPct, 1) }}%)</div>
                        @endif
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
                <td class="text-end fw-bold text-dark">{{ number_format($lineNet, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-end text-uppercase">Totals:</td>
                <td class="text-center">{{ (float)$totalQtySum }}</td>
                <td class="text-center text-success">{{ $totalTOSum > 0 ? ('+' . (float)$totalTOSum) : '-' }}</td>
                <td class="text-end text-muted">-</td>
                <td class="text-end text-danger">{{ $totalDiscount > 0 ? ('-' . number_format($totalDiscount, 2)) : '-' }}</td>
                <td class="text-end">Rs. {{ number_format($netAmount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <!-- Summary Row -->
    <div class="summary-row">
        <div class="info-box" style="flex: 1.35;">
            <div>
                <span class="text-muted text-uppercase fw-bold" style="font-size: 8.5px;">Amount in Words:</span>
                <strong class="text-dark" style="font-size: 10px;">{{ $amountWords ?: 'Rupees ' . number_format($netAmount, 2) . ' Only' }}</strong>
            </div>
            @if(!empty($sale->notes))
            <div class="text-muted mt-1" style="font-size: 9px;">
                <strong>Remarks:</strong> {{ $sale->notes }}
            </div>
            @endif
            <div class="text-muted mt-1 pt-1 border-top" style="font-size: 8.5px; line-height: 1.25;">
                1. Please check goods before leaving. Claims/shortages within 24 hours only.
            </div>
        </div>

        <div class="info-box" style="flex: 1;">
            <table class="totals-table">
                <tr>
                    <td class="text-muted">Gross Total:</td>
                    <td class="text-end fw-semibold">Rs. {{ number_format($grossTotal, 2) }}</td>
                </tr>
                @if($totalDiscount > 0)
                <tr>
                    <td class="text-danger">Total Discount:</td>
                    <td class="text-end fw-semibold text-danger">- Rs. {{ number_format($totalDiscount, 2) }}</td>
                </tr>
                @endif
                <tr class="border-top border-bottom">
                    <td class="fw-bold py-1" style="color: #0f766e; font-size: 11.5px;">Net Amount:</td>
                    <td class="text-end fw-bold py-1" style="color: #0f766e; font-size: 11.5px;">Rs. {{ number_format($netAmount, 2) }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Cash Received:</td>
                    <td class="text-end fw-semibold text-success">Rs. {{ number_format($sale->paid_amount, 2) }}</td>
                </tr>
                @if($actualRemainingDue > 0)
                <tr>
                    <td class="text-danger fw-semibold">Remaining Due:</td>
                    <td class="text-end fw-bold text-danger">Rs. {{ number_format($actualRemainingDue, 2) }}</td>
                </tr>
                @endif
            </table>
        </div>
    </div>

    <!-- Signatures -->
    <div class="sig-row">
        <div class="sig-box">
            <strong>Prepared By</strong> ({{ $bookerDisplayName ?: ($distributor->name ?? 'Admin') }})
        </div>
        <div class="sig-box">
            <strong>Checked &amp; Dispatched By</strong>
        </div>
        <div class="sig-box">
            <strong>Receiver Signature</strong> ({{ $custShopName }})
        </div>
    </div>
</div>

<div class="cut-line-guide no-print">
    <span><i class="fas fa-cut me-1"></i> A4 Half Page Limit (Top Half of A4 Portrait)</span>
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
