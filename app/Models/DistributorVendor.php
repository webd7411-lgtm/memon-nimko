<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorVendor extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'opening_balance' => 'float',
        'current_balance' => 'float',
    ];

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function purchases()
    {
        return $this->hasMany(DistributorPurchase::class);
    }

    public function ledgers()
    {
        return $this->hasMany(DistributorVendorLedger::class);
    }
}
