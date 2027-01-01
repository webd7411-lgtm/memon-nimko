<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionBatch extends Model
{
    protected $guarded = [];

    protected $casts = [
        'produced_date'       => 'date',
        'qty_total'           => 'float',
        'qty_stock_total'     => 'float',
        'qty_wip'             => 'float',
        'qty_warehouse'       => 'float',
        'qty_stock_warehouse' => 'float',
        'finishing_cost'      => 'float',
        'packing_cost'        => 'float',
        'other_routing_cost'  => 'float',
        'total_routing_cost'  => 'float',
    ];

    public const STAGE_FLOOR_HOLD = 'floor_hold';
    public const STAGE_FINISHING  = 'finishing';
    public const STAGE_PACKING    = 'packing';
    public const STAGE_WAREHOUSE  = 'warehouse';

    public const STAGES = [
        self::STAGE_FLOOR_HOLD => 'Floor Hold / Bulk',
        self::STAGE_FINISHING  => 'Finishing',
        self::STAGE_PACKING    => 'Packing',
        self::STAGE_WAREHOUSE  => 'Warehouse (Finished)',
    ];

    public static function generateBatchNo(): string
    {
        $prefix = 'BATCH-' . date('Y') . '-';
        $last = self::where('batch_no', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        $nextNum = 1;
        if ($last && preg_match('/(\d+)$/', $last->batch_no, $m)) {
            $nextNum = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function stageLabel(?string $stage = null): string
    {
        return ProductionStage::nameOf($stage ?? $this->current_stage);
    }

    public function stageColour(?string $stage = null): string
    {
        return ProductionStage::colourOf($stage ?? $this->current_stage);
    }

    public function nextStage(): ?string
    {
        return ProductionStage::nextCodeOf($this->current_stage);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function container()
    {
        return $this->belongsTo(BatchContainer::class, 'container_id');
    }

    public function machine()
    {
        return $this->belongsTo(ProductionMachine::class, 'machine_id');
    }

    public function productionEntry()
    {
        return $this->belongsTo(ProductionEntry::class, 'production_entry_id');
    }

    public function logs()
    {
        return $this->hasMany(BatchRoutingLog::class, 'batch_id')->orderBy('moved_at', 'desc')->orderBy('id', 'desc');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function parentBatch()
    {
        return $this->belongsTo(self::class, 'parent_batch_id');
    }

    public function childBatches()
    {
        return $this->hasMany(self::class, 'parent_batch_id');
    }
}
