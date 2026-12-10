<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingMaterialPurchase extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date'       => 'date',
        'total_cost' => 'float',
    ];

    public function items()
    {
        return $this->hasMany(PackingMaterialPurchaseItem::class, 'purchase_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }
}
