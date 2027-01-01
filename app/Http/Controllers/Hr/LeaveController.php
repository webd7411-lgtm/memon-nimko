<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;

use App\Models\Employee;
use App\Models\Leave;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $query = Leave::with(['employee.department', 'approver']);
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->whereHas('employee', fn ($q) => $q->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%")->orWhere('employee_code', 'like', "%{$s}%"));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('start_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('end_date', '<=', $request->to_date);
        }
        $leaves = $query->latest()->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        return view('hr.leaves.index', compact('leaves', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type' => 'required|in:annual,sick,casual,unpaid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'deduction_amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string',
        ]);

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $data['total_days'] = $start->diffInDays($end) + 1;
        $data['status'] = 'pending';

        Leave::create($data);
        return back()->with('success', 'Leave request submitted.');
    }

    public function update(Request $request, Leave $leave)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type' => 'required|in:annual,sick,casual,unpaid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'deduction_amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $data['total_days'] = $start->diffInDays($end) + 1;
        if ($data['status'] !== 'pending') {
            $data['approved_by'] = Auth::id();
        }

        $leave->update($data);
        return back()->with('success', 'Leave updated successfully.');
    }

    public function approve(Leave $leave)
    {
        $leave->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
        ]);
        return back()->with('success', 'Leave approved.');
    }

    public function reject(Leave $leave)
    {
        $leave->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
        ]);
        return back()->with('success', 'Leave rejected.');
    }

    public function destroy(Leave $leave)
    {
        $leave->delete();
        return back()->with('success', 'Leave deleted.');
    }
}

