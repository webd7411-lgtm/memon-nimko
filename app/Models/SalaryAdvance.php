<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryAdvance extends Model
{
    protected $fillable = [
        'employee_id', 'advance_amount', 'advance_date',
        'monthly_recovery_amount', 'previous_advance_balance',
        'total_recovered_amount', 'remaining_advance_balance',
        'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'advance_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recoveries()
    {
        return $this->hasMany(AdvanceRecovery::class)->latest('recovery_date');
    }
}
