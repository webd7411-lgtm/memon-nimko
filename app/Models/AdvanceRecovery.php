<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvanceRecovery extends Model
{
    protected $fillable = [
        'salary_advance_id', 'payroll_id', 'employee_id',
        'recovery_date', 'amount_recovered', 'balance_before',
        'balance_after', 'notes',
    ];

    protected $casts = [
        'recovery_date' => 'date',
    ];

    public function salaryAdvance()
    {
        return $this->belongsTo(SalaryAdvance::class);
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
