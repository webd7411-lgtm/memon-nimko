<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    protected $fillable = [
        'employee_id', 'loan_amount', 'installment_amount',
        'total_paid', 'remaining_balance', 'issue_date', 'status', 'reason',
    ];

    protected $casts = [
        'issue_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class)->latest('repayment_date');
    }
}
