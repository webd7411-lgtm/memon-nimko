<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryStructure extends Model
{
    protected $fillable = [
        'employee_id', 'basic_salary', 'house_rent_allowance', 'medical_allowance',
        'transport_allowance', 'other_allowance', 'tax_deduction', 'other_deduction',
        'gross_salary', 'effective_from', 'is_active',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'is_active' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function getTotalAllowancesAttribute(): float
    {
        return (float) $this->house_rent_allowance
            + (float) $this->medical_allowance
            + (float) $this->transport_allowance
            + (float) $this->other_allowance;
    }

    public function getTotalDeductionsAttribute(): float
    {
        return (float) $this->tax_deduction + (float) $this->other_deduction;
    }
}
