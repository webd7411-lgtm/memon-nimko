<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\Employee;
use App\Models\Shift;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $search = trim((string) $request->input('search', ''));
        $employeeId = $request->input('employee_id');
        $status = $request->input('status');

        $query = Attendance::with(['employee.department', 'shift', 'biometricDevice']);
        if ($fromDate || $toDate) {
            if ($fromDate) $query->whereDate('attendance_date', '>=', $fromDate);
            if ($toDate) $query->whereDate('attendance_date', '<=', $toDate);
        } elseif (!$employeeId && !$status && $search === '') {
            $query->where('attendance_date', $date);
        } elseif ($request->filled('date')) {
            $query->where('attendance_date', $date);
        }

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        $attendances = $query->orderBy('attendance_date', 'desc')->orderBy('id', 'desc')->get();

        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        $shifts = Shift::where('status', 'active')->get();
        $devices = BiometricDevice::where('status', 'active')->get();

        return view('hr.attendance.index', compact('attendances', 'employees', 'shifts', 'devices', 'date', 'fromDate', 'toDate', 'search', 'employeeId', 'status'));
    }

    public function store(Request $request)
    {
        $request->merge(['status' => strtolower(trim((string) $request->input('status')))]);

        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'shift_id' => 'nullable|exists:shifts,id',
            'biometric_device_id' => 'nullable|exists:biometric_devices,id',
            'attendance_date' => 'required|date',
            'check_in' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'check_out' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'status' => 'required|in:present,absent,late,half_day,leave,holiday',
            'daily_salary' => 'nullable|numeric|min:0',
            'deduction_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        if (in_array($data['status'], ['absent', 'leave', 'holiday'])) {
            $data['check_in'] = null;
            $data['check_out'] = null;
        }
        if ($data['status'] === 'present') {
            $data['deduction_amount'] = null;
        }
        if (in_array($data['status'], ['absent', 'leave'])) {
            $data['daily_salary'] = null;
        }

        Attendance::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'attendance_date' => $data['attendance_date']],
            $data
        );

        return back()->with('success', 'Attendance saved successfully.');
    }

    public function update(Request $request, Attendance $attendance)
    {
        $request->merge(['status' => strtolower(trim((string) $request->input('status')))]);

        $data = $request->validate([
            'shift_id' => 'nullable|exists:shifts,id',
            'check_in' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'check_out' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'status' => 'required|in:present,absent,late,half_day,leave,holiday',
            'daily_salary' => 'nullable|numeric|min:0',
            'deduction_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        if (in_array($data['status'], ['absent', 'leave', 'holiday'])) {
            $data['check_in'] = null;
            $data['check_out'] = null;
        }
        if ($data['status'] === 'present') {
            $data['deduction_amount'] = null;
        }
        if (in_array($data['status'], ['absent', 'leave'])) {
            $data['daily_salary'] = null;
        }

        $attendance->update($data);
        return back()->with('success', 'Attendance updated successfully.');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();
        return back()->with('success', 'Attendance record deleted.');
    }

    public function ledger(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $employeeId = $request->input('employee_id');

        $employees = Employee::with('department')->orderBy('first_name')->get();

        $query = Attendance::with(['employee.department', 'shift'])
            ->where('attendance_date', 'like', $month . '%');

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        $records = $query->orderBy('attendance_date', 'desc')->get();

        $summary = Employee::where('status', 'active')
            ->when($employeeId, fn ($q) => $q->where('id', $employeeId))
            ->with(['department', 'attendances' => fn ($q) => $q->where('attendance_date', 'like', $month . '%')])
            ->get()
            ->map(function ($emp) {
                $att = $emp->attendances;
                return [
                    'employee' => $emp,
                    'present' => $att->where('status', 'present')->count(),
                    'late' => $att->where('status', 'late')->count(),
                    'absent' => $att->where('status', 'absent')->count(),
                    'half_day' => $att->where('status', 'half_day')->count(),
                    'leave' => $att->where('status', 'leave')->count(),
                    'holiday' => $att->where('status', 'holiday')->count(),
                    'total_days' => $att->count(),
                ];
            });

        return view('hr.attendance.ledger', compact('records', 'summary', 'employees', 'month', 'employeeId'));
    }
}

