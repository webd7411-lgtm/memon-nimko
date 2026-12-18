<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchRoutingLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'moved_at'         => 'datetime',
        'qty_moved'        => 'float',
        'stock_qty_moved'  => 'float',
        'stage_cost'       => 'float',
        'packet_breakdown' => 'array',
    ];

    public function expandedPackets(): array
    {
        $rows = $this->packet_breakdown;
        if (!is_array($rows) || empty($rows)) {
            return [];
        }

        $flat = [];
        foreach ($rows as $row) {
            $bags = (int) ($row['bags'] ?? 0);
            $qty  = (float) ($row['qty'] ?? 0);
            if ($bags <= 0 || $qty <= 0) {
                continue;
            }
            for ($b = 0; $b < $bags; $b++) {
                $flat[] = $qty;
                if (count($flat) >= 200) {
                    break 2;
                }
            }
        }

        $total = count($flat);
        if ($total === 0) {
            return [];
        }

        $result = [];
        foreach ($flat as $idx => $qty) {
            $result[] = [
                'index' => $idx + 1,
                'total' => $total,
                'qty'   => $qty,
            ];
        }

        return $result;
    }

    public function packetBreakdownSummary(string $unit = ''): ?string
    {
        $rows = $this->packet_breakdown;
        if (!is_array($rows) || empty($rows)) {
            return null;
        }

        $parts = [];
        $totalBags = 0;
        $totalQty = 0.0;
        foreach ($rows as $row) {
            $bags = (int) ($row['bags'] ?? 0);
            $qty  = (float) ($row['qty'] ?? 0);
            if ($bags <= 0 || $qty <= 0) {
                continue;
            }
            $totalBags += $bags;
            $totalQty  += $bags * $qty;
            $qtyStr = rtrim(rtrim(number_format($qty, 3, '.', ','), '0'), '.');
            $parts[] = "{$bags} × {$qtyStr}";
        }

        if (empty($parts)) {
            return null;
        }

        $totalStr = rtrim(rtrim(number_format($totalQty, 3, '.', ','), '0'), '.');
        $unitSuffix = $unit !== '' ? ' ' . $unit : '';

        return implode(' + ', $parts) . " = {$totalStr}{$unitSuffix} ({$totalBags} " . ($totalBags === 1 ? 'bag' : 'bags') . ')';
    }

    public function batch()
    {
        return $this->belongsTo(ProductionBatch::class, 'batch_id');
    }

    public function container()
    {
        return $this->belongsTo(BatchContainer::class, 'container_id');
    }

    public function machine()
    {
        return $this->belongsTo(ProductionMachine::class, 'machine_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function mover()
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
