<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id', 'shift_id', 'biometric_device_id',
        'attendance_date', 'check_in', 'check_out', 'status', 'daily_salary', 'deduction_amount', 'remarks',
    ];

    protected $casts = [
        'attendance_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function biometricDevice()
    {
        return $this->belongsTo(BiometricDevice::class);
    }
}
