<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingMaterial extends Model
{
    protected $guarded = [];

    protected $casts = [
        'conversion_factor' => 'float',
        'alert_qty'         => 'float',
        'initial_price'     => 'float',
    ];

    public function stocks()
    {
        return $this->hasMany(PackingMaterialStock::class);
    }

    public function issueItems()
    {
        return $this->hasMany(PackingMaterialIssueItem::class);
    }

    public function departmentStocks()
    {
        return $this->hasMany(DepartmentPackingMaterialStock::class);
    }

    public function currentStock(?int $warehouseId = null, ?int $branchId = null)
    {
        if ($warehouseId) {
            $st = $this->stocks()->where('warehouse_id', $warehouseId)->first();
            return $st ? (float) $st->qty : 0;
        }

        if (!$branchId) {
            $branchId = session('active_branch_id') === 'all' ? null : active_branch_id();
        }

        $query = $this->stocks()->where(function ($q) {
            $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
        });

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return (float) ($query->sum('qty') ?? 0);
    }

    public function warehouseStock(?int $warehouseId = null)
    {
        $query = $this->stocks()->whereNotNull('warehouse_id')->where('warehouse_id', '>', 0);
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }
        return (float) ($query->sum('qty') ?? 0);
    }

    public function totalStock()
    {
        return (float) ($this->stocks()->sum('qty') ?? 0);
    }

    public function lastPurchaseCost()
    {
        $latest = PackingMaterialPurchaseItem::where('packing_material_id', $this->id)
            ->latest('id')
            ->first();

        return $latest ? (float) $latest->price_per_unit : (float) ($this->initial_price ?? 0);
    }
}
