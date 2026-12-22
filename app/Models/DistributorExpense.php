<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorExpense extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'expense_date' => 'date',
        'amount'       => 'float',
    ];

    public const DEFAULT_CATEGORIES = [
        'Fuel & Conveyance',
        'Vehicle Maintenance',
        'Rent & Utilities',
        'Food & Entertainment',
        'Loading & Unloading',
        'Office Supplies',
        'Repair & Maintenance',
        'Marketing & Promotion',
        'Miscellaneous',
    ];

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateVoucherNo(): string
    {
        $last = self::latest('id')->first();
        $num = $last ? ($last->id + 1) : 1;
        $candidate = 'DEXP-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        while (self::where('voucher_no', $candidate)->exists()) {
            $num++;
            $candidate = 'DEXP-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }
        return $candidate;
    }
}
