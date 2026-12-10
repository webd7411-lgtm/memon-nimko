<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingMaterialPurchaseItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty'            => 'float',
        'price_per_unit' => 'float',
        'total'          => 'float',
    ];

    public function purchase()
    {
        return $this->belongsTo(PackingMaterialPurchase::class, 'purchase_id');
    }

    public function packingMaterial()
    {
        return $this->belongsTo(PackingMaterial::class);
    }
}
