<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorVendorLedger extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'date'    => 'date',
        'debit'   => 'float',
        'credit'  => 'float',
        'balance' => 'float',
    ];

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function vendor()
    {
        return $this->belongsTo(DistributorVendor::class, 'distributor_vendor_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
