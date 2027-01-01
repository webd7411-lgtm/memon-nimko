<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorEmployeeSalary extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'payment_date' => 'date',
        'amount'       => 'float',
    ];

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function employee()
    {
        return $this->belongsTo(DistributorEmployee::class, 'distributor_employee_id');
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
        $candidate = 'ESAL-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        while (self::where('voucher_no', $candidate)->exists()) {
            $num++;
            $candidate = 'ESAL-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }
        return $candidate;
    }
}
