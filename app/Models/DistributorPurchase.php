<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorPurchase extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'purchase_date' => 'date',
        'subtotal'      => 'float',
        'discount'      => 'float',
        'extra_cost'    => 'float',
        'grand_total'   => 'float',
        'paid_amount'   => 'float',
        'due_amount'    => 'float',
    ];

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function vendor()
    {
        return $this->belongsTo(DistributorVendor::class, 'distributor_vendor_id');
    }

    public function items()
    {
        return $this->hasMany(DistributorPurchaseItem::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateInvoiceNo(): string
    {
        $last = self::latest('id')->first();
        $num = $last ? ($last->id + 1) : 1;
        $candidate = 'DPUR-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        while (self::where('invoice_no', $candidate)->exists()) {
            $num++;
            $candidate = 'DPUR-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }
        return $candidate;
    }
}
