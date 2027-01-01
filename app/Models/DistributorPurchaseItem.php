<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorPurchaseItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'qty'              => 'float',
        'trade_offer'      => 'float',
        'unit_price'       => 'float',
        'discount_percent' => 'float',
        'discount'         => 'float',
        'subtotal'         => 'float',
    ];

    public function purchase()
    {
        return $this->belongsTo(DistributorPurchase::class, 'distributor_purchase_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
