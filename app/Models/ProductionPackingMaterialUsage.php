<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionPackingMaterialUsage extends Model
{
    protected $table = 'production_packing_material_usage';

    protected $guarded = [];

    protected $casts = [
        'qty_used'      => 'float',
        'cost_per_unit' => 'float',
        'total_cost'    => 'float',
    ];

    public function packingMaterial()
    {
        return $this->belongsTo(PackingMaterial::class);
    }

    public function batch()
    {
        return $this->belongsTo(ProductionBatch::class, 'batch_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function productionEntry()
    {
        return $this->belongsTo(ProductionEntry::class, 'production_entry_id');
    }
}
