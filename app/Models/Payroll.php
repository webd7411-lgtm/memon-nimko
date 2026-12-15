<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable = [
        'employee_id', 'salary_structure_id', 'payroll_month',
        'basic_salary', 'total_allowances', 'gross_salary', 'present_days', 'earned_salary',
        'structure_deductions', 'advance_deduction', 'loan_deduction',
        'leave_deduction', 'absent_days', 'unpaid_leave_days', 'total_deductions', 'net_salary',
        'paid_amount', 'due_amount', 'remaining_advance_balance', 'payment_status', 'payment_account_id', 'payment_date',
        'notes', 'generated_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function salaryStructure()
    {
        return $this->belongsTo(SalaryStructure::class);
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function advanceRecoveries()
    {
        return $this->hasMany(AdvanceRecovery::class);
    }

    public function loanRepayments()
    {
        return $this->hasMany(LoanRepayment::class);
    }
}
