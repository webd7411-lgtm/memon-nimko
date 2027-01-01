<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionEntryItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty_entered'        => 'float',
        'qty_kg'             => 'float',
        'qty_stock'          => 'float',
        'labour_cost_per_pc' => 'float',
        'total_labour_cost'  => 'float',
        'extra_cost'         => 'float',
        'rm_cost'            => 'float',
        'total_cost'         => 'float',
    ];

    public function productionEntry()
    {
        return $this->belongsTo(ProductionEntry::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
