<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributorEmployee extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'salary'       => 'float',
        'joining_date' => 'date',
    ];

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function salaries()
    {
        return $this->hasMany(DistributorEmployeeSalary::class);
    }

    public static function generateCode(): string
    {
        $last = self::latest('id')->first();
        $num = $last ? ($last->id + 1) : 1;
        $candidate = 'DEMP-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        while (self::where('employee_code', $candidate)->exists()) {
            $num++;
            $candidate = 'DEMP-' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }
        return $candidate;
    }
}
