<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $tokenNo }} - {{ $batch->batch_no }} | Packet Sticker</title>
<style>
    *, *::before, *::after {
        box-sizing: border-box;
    }

    body {
        font-family: 'Arial', 'Helvetica', sans-serif;
        color: #000;
        background: #f1f5f9;
        margin: 0;
        padding: 0;
    }

    /* Sticky Top Control Bar */
    .control-bar {
        position: sticky;
        top: 0;
        z-index: 100;
        background: #0f172a;
        color: #fff;
        padding: 8px 12px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
        margin-bottom: 12px;
    }

    .ctrl-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
    }

    .ctrl-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 10px;
        border-radius: 5px;
        border: 1px solid #475569;
        background: #1e293b;
        color: #e2e8f0;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .ctrl-btn:hover {
        background: #334155;
        color: #fff;
    }

    .ctrl-btn.active {
        background: #0f766e;
        border-color: #14b8a6;
        color: #fff;
    }

    .ctrl-btn-print {
        background: #16a34a;
        border-color: #22c55e;
        color: #fff;
    }

    .ctrl-btn-print:hover {
        background: #15803d;
    }

    .ctrl-btn-close {
        background: #475569;
        border-color: #64748b;
        color: #fff;
    }

    .copies-form {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #1e293b;
        padding: 2px 6px;
        border-radius: 5px;
        border: 1px solid #475569;
    }

    .copies-form label {
        font-size: 11px;
        font-weight: 700;
        color: #cbd5e1;
    }

    .copies-form input[type="number"] {
        width: 50px;
        padding: 3px 4px;
        border: 1px solid #64748b;
        border-radius: 4px;
        background: #0f172a;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
    }

    /* Stickers Grid / Wrapper */
    .stickers-wrapper {
        padding: 6px 10px 24px;
    }

    .stickers-grid.layout-sticker,
    .stickers-grid.layout-mini {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .stickers-grid.layout-a4 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 4mm;
        max-width: 198mm;
        margin: 0 auto;
    }

    /* Compact Sticker Card */
    .sticker-card {
        background: #fff;
        color: #000;
        border: 1.5px solid #000;
        border-radius: 2px;
        padding: 2mm 2.5mm;
        width: 72mm;
        display: flex;
        flex-direction: column;
        gap: 1.2mm;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
    }

    .layout-a4 .sticker-card {
        width: 100%;
        border: 1px dashed #000;
        padding: 2mm;
        box-shadow: none;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    /* 1. Single-line Inverted Header Bar */
    .st-head {
        background: #000;
        color: #fff;
        padding: 1mm 1.5mm;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .st-head-left {
        display: flex;
        align-items: center;
        gap: 4px;
        min-width: 0;
        font-size: 8.5px;
        font-weight: 900;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
    }

    .st-shop {
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 34mm;
    }

    .st-token {
        opacity: 0.9;
        font-family: 'Courier New', Courier, monospace;
        font-size: 8px;
    }

    .st-badge {
        background: #fff;
        color: #000;
        padding: 0.4mm 1.4mm;
        border-radius: 2px;
        font-size: 9px;
        font-weight: 900;
        white-space: nowrap;
        line-height: 1.1;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* 2. Product Name Line */
    .st-product {
        font-size: 11px;
        font-weight: 900;
        line-height: 1.15;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }

    /* 3. Single-line Stage Flow Bar */
    .st-stage-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        border-top: 1px solid #000;
        border-bottom: 1px solid #000;
        padding: 0.8mm 0;
        font-size: 8.5px;
        font-weight: 800;
    }

    .st-from {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 42%;
    }

    .st-arrow {
        font-weight: 900;
        font-size: 9.5px;
        flex-shrink: 0;
    }

    .st-to {
        background: #000;
        color: #fff;
        padding: 0.5mm 1.5mm;
        border-radius: 2px;
        font-size: 9px;
        font-weight: 900;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 50%;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* 4. 2-Column Core Info Grid */
    .st-grid {
        display: flex;
        align-items: stretch;
        justify-content: space-between;
        gap: 2mm;
    }

    .st-col-left {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 0.5mm;
        font-size: 8px;
        font-weight: 700;
        line-height: 1.2;
    }

    .st-batch {
        font-family: 'Courier New', Courier, monospace;
        font-size: 10px;
        font-weight: 900;
        letter-spacing: 0.2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .st-ctn,
    .st-wh {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .st-col-right {
        border: 1.5px solid #000;
        background: #f8fafc;
        padding: 1mm 1.8mm;
        min-width: 21mm;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        flex-shrink: 0;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .st-qty {
        font-size: 12.5px;
        font-weight: 900;
        line-height: 1.05;
        white-space: nowrap;
    }

    .st-per-ctn {
        font-size: 7.5px;
        font-weight: 800;
        margin-top: 0.4mm;
        white-space: nowrap;
    }

    /* 5. Compact Footer (Barcode + Optional 1-line Note) */
    .st-foot {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5mm;
        padding-top: 0.5mm;
    }

    .st-barcode {
        display: block;
        height: 18px;
        max-width: 100%;
    }

    .st-note {
        width: 100%;
        font-size: 7.5px;
        font-weight: 700;
        text-align: left;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        border-top: 1px dotted #64748b;
        padding-top: 0.4mm;
    }

    /* Mini Label (50x30mm) Overrides */
    .layout-mini .sticker-card {
        width: 48mm;
        max-height: 28mm;
        overflow: hidden;
        padding: 1.2mm 1.5mm;
        border: 1px solid #000;
        gap: 0.7mm;
    }

    .layout-mini .st-head {
        padding: 0.6mm 1mm;
    }

    .layout-mini .st-head-left {
        font-size: 6.5px;
    }

    .layout-mini .st-shop {
        max-width: 22mm;
    }

    .layout-mini .st-token {
        font-size: 6.5px;
    }

    .layout-mini .st-badge {
        font-size: 7px;
        padding: 0.2mm 1mm;
    }

    .layout-mini .st-product {
        font-size: 8.5px;
        line-height: 1.1;
        -webkit-line-clamp: 1;
    }

    .layout-mini .st-stage-bar {
        font-size: 6.8px;
        padding: 0.4mm 0;
    }

    .layout-mini .st-arrow {
        font-size: 7.5px;
    }

    .layout-mini .st-to {
        font-size: 7px;
        padding: 0.3mm 1mm;
    }

    .layout-mini .st-grid {
        gap: 1.2mm;
    }

    .layout-mini .st-col-left {
        font-size: 6.5px;
        line-height: 1.15;
    }

    .layout-mini .st-batch {
        font-size: 7.5px;
    }

    .layout-mini .st-col-right {
        min-width: 14mm;
        padding: 0.6mm 1mm;
        border-width: 1px;
    }

    .layout-mini .st-qty {
        font-size: 8.5px;
    }

    .layout-mini .st-per-ctn {
        font-size: 6px;
    }

    .layout-mini .st-barcode {
        height: 12px;
    }

    .layout-mini .st-note {
        display: none;
    }

    /* A4 Slight Compactness for 3 Columns */
    .layout-a4 .st-shop {
        max-width: 28mm;
    }

    @media print {
        body {
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .no-print {
            display: none !important;
        }
        .stickers-wrapper {
            padding: 0;
        }

        @if($layout === 'a4')
            @page {
                size: A4 portrait;
                margin: 6mm;
            }
            .stickers-grid.layout-a4 {
                max-width: 100%;
                gap: 4mm;
            }
        @elseif($layout === 'mini')
            @page {
                size: 50mm 30mm;
                margin: 1mm;
            }
            .stickers-grid.layout-mini {
                display: block;
                gap: 0;
            }
            .layout-mini .sticker-card {
                margin: 0 auto;
                box-shadow: none;
            }
            .sticker-break {
                page-break-after: always;
                break-after: page;
            }
        @else
            @page {
                size: 75mm 48mm;
                margin: 1mm;
            }
            .stickers-grid.layout-sticker {
                display: block;
                gap: 0;
            }
            .layout-sticker .sticker-card {
                margin: 0 auto;
                box-shadow: none;
            }
            .sticker-break {
                page-break-after: always;
                break-after: page;
            }
        @endif
    }
</style>
</head>
<body>

@php
    $productTitle = ($batch->product->item_name ?? 'Unknown Product')
        . ($batch->variant ? ' (' . ($batch->variant->size_label ?: $batch->variant->variant_name) . ')' : '');
    $containerName = $log->container ? $log->container->name : null;
    $containerCode = $log->container && $log->container->code ? $log->container->code : null;
    $containerShort = $containerName
        ? strtoupper($containerName) . ($containerCode ? ' [' . strtoupper($containerCode) . ']' : '')
        : null;
    $warehouseName = $log->warehouse ? $log->warehouse->warehouse_name : null;
    $stickerCount = count($stickers);
@endphp

<div class="control-bar no-print">
    <div class="ctrl-group">
        <button type="button" class="ctrl-btn ctrl-btn-print" onclick="window.print()">
            🖨️ Print Sticker
        </button>

        <a href="{{ $slipUrlBase }}?mode=per_container&layout={{ $layout }}"
           class="ctrl-btn {{ $mode === 'per_container' ? 'active' : '' }}">
            @if($hasPacketBreakdown)
                Packet Stickers ({{ $packetTotalBags }})
            @else
                Per Container ({{ max(1, $containerQty) }})
            @endif
        </a>
        <a href="{{ $slipUrlBase }}?mode=single&layout={{ $layout }}"
           class="ctrl-btn {{ $mode === 'single' ? 'active' : '' }}">
            Single (1)
        </a>

        <a href="{{ $slipUrlBase }}?mode={{ $mode }}&copies={{ $copies }}&layout=sticker"
           class="ctrl-btn {{ $layout === 'sticker' ? 'active' : '' }}">
            Sticker (75×45mm)
        </a>
        <a href="{{ $slipUrlBase }}?mode={{ $mode }}&copies={{ $copies }}&layout=mini"
           class="ctrl-btn {{ $layout === 'mini' ? 'active' : '' }}">
            Mini Label (50×30mm)
        </a>
        <a href="{{ $slipUrlBase }}?mode={{ $mode }}&copies={{ $copies }}&layout=a4"
           class="ctrl-btn {{ $layout === 'a4' ? 'active' : '' }}">
            A4 Sheet (3-Col)
        </a>
    </div>

    <div class="ctrl-group">
        <form method="GET" action="{{ $slipUrlBase }}" class="copies-form" id="copiesForm">
            <input type="hidden" name="layout" value="{{ $layout }}">
            <input type="hidden" name="mode" id="copiesModeInput" value="{{ $copies > 1 ? 'per_container' : 'single' }}">
            <label for="copiesInput">Copies:</label>
            <input type="number" id="copiesInput" name="copies" min="1" max="200" value="{{ $copies }}">
            <button type="submit" class="ctrl-btn" style="padding:3px 8px;">Apply</button>
        </form>

        <button type="button" class="ctrl-btn ctrl-btn-close" onclick="window.close()">
            ✕ Close
        </button>
    </div>
</div>

<div class="stickers-wrapper">
    <div class="stickers-grid layout-{{ $layout }}">
        @foreach($stickers as $idx => $sticker)
            <div class="sticker-card {{ ($layout !== 'a4' && ($idx + 1) < $stickerCount) ? 'sticker-break' : '' }}">
                {{-- 1. Single-line Inverted Header Bar --}}
                <div class="st-head">
                    <div class="st-head-left">
                        <span class="st-shop">{{ shop_name() }}</span>
                        <span class="st-token">{{ $tokenNo }}</span>
                    </div>
                    @if($sticker['total'] > 1)
                        <span class="st-badge">{{ $sticker['index'] }}/{{ $sticker['total'] }}</span>
                    @elseif($containerQty > 0)
                        <span class="st-badge">×{{ $containerQty }}</span>
                    @endif
                </div>

                {{-- 2. Product Name Line --}}
                <div class="st-product" title="{{ $productTitle }}">{{ $productTitle }}</div>

                {{-- 3. Single-line Stage Flow Bar --}}
                <div class="st-stage-bar">
                    <span class="st-from">{{ strtoupper($fromStageName) }}</span>
                    <span class="st-arrow">&#10140;</span>
                    <span class="st-to">{{ strtoupper($toStageName) }}</span>
                </div>

                {{-- 4. 2-Column Core Info Grid (NO Date/Time) --}}
                <div class="st-grid">
                    <div class="st-col-left">
                        <div class="st-batch">BADGE: {{ $batch->batch_no }}</div>
                        @if($containerShort)
                            <div class="st-ctn">{{ $containerShort }}</div>
                        @elseif($sticker['is_exact_bag'])
                            <div class="st-ctn">Packet {{ $sticker['index'] }} of {{ $sticker['total'] }}</div>
                        @endif
                        @if($warehouseName)
                            <div class="st-wh">WH: {{ $warehouseName }}</div>
                        @endif
                    </div>
                    <div class="st-col-right">
                        <div class="st-qty">{{ $sticker['qty_display'] }}</div>
                        @if($sticker['is_exact_bag'])
                            <div class="st-per-ctn">BAG {{ $sticker['index'] }}/{{ $sticker['total'] }}</div>
                        @elseif($sticker['per_ctn_display'])
                            <div class="st-per-ctn">{{ $sticker['per_ctn_display'] }}/ctn</div>
                        @endif
                    </div>
                </div>

                {{-- 5. Compact Footer (Barcode + Optional 1-line Note) --}}
                @if(!empty($barcodePng) || !empty($log->remarks))
                    <div class="st-foot">
                        @if(!empty($barcodePng))
                            <img src="{{ $barcodePng }}" alt="{{ $batch->batch_no }}" class="st-barcode">
                        @endif
                        @if(!empty($log->remarks))
                            <div class="st-note">Note: {{ $log->remarks }}</div>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

<script>
    (function() {
        var copiesForm = document.getElementById('copiesForm');
        var copiesInput = document.getElementById('copiesInput');
        var copiesModeInput = document.getElementById('copiesModeInput');
        if (copiesForm && copiesInput && copiesModeInput) {
            copiesForm.addEventListener('submit', function() {
                var val = parseInt(copiesInput.value, 10) || 1;
                copiesModeInput.value = val > 1 ? 'per_container' : 'single';
            });
        }

        @if($autoprint)
        window.onload = function() {
            setTimeout(function() {
                if (!window.matchMedia('print').matches) {
                    window.print();
                }
            }, 250);
        };
        @endif
    })();
</script>
</body>
</html>
