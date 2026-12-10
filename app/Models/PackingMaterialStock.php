<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingMaterialStock extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty'      => 'float',
        'avg_rate' => 'float',
    ];

    public function packingMaterial()
    {
        return $this->belongsTo(PackingMaterial::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
}
