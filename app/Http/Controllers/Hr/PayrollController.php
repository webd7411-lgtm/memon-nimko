<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AdvanceRecovery;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $search = trim((string) $request->input('search', ''));
        $employeeId = $request->input('employee_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $payrollQuery = Payroll::with(['employee.department', 'employee.designation', 'paymentAccount'])
            ->where('payroll_month', $month);

        if ($employeeId) {
            $payrollQuery->where('employee_id', $employeeId);
        }
        if ($search !== '') {
            $payrollQuery->whereHas('employee', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }
        if ($fromDate) {
            $payrollQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $payrollQuery->whereDate('created_at', '<=', $toDate);
        }

        $payrolls = $payrollQuery->latest()->get();

        $advQuery = SalaryAdvance::with(['employee.department']);
        if ($employeeId) {
            $advQuery->where('employee_id', $employeeId);
        }
        if ($search !== '') {
            $advQuery->whereHas('employee', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }
        if ($fromDate) {
            $advQuery->whereDate('advance_date', '>=', $fromDate);
        }
        if ($toDate) {
            $advQuery->whereDate('advance_date', '<=', $toDate);
        }
        $advances = $advQuery->latest()->get();

        $employees = Employee::with(['department', 'activeSalaryStructure', 'salaryAdvances' => fn ($q) => $q->where('status', 'active')])
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();

        $accounts = Account::whereNull('distributor_id')
            ->where('status', 1)
            ->with('head')
            ->orderBy('title')
            ->get();

        return view('hr.payroll.index', compact('payrolls', 'advances', 'employees', 'accounts', 'month', 'search', 'employeeId', 'fromDate', 'toDate'));
    }

    public function preview(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'payroll_month' => 'required|date_format:Y-m',
        ]);

        $employee = Employee::with(['activeSalaryStructure', 'department', 'designation'])->findOrFail($request->employee_id);
        if (!$employee->activeSalaryStructure) {
            return response()->json([
                'success' => false,
                'message' => 'No active Salary Structure set for this employee.',
            ]);
        }

        $calc = $this->calculateEmployeePayroll($employee, $request->payroll_month);
        $existingPayroll = Payroll::where('employee_id', $employee->id)
            ->where('payroll_month', $request->payroll_month)
            ->first();

        $calc['already_generated'] = (bool) $existingPayroll;
        $calc['already_paid'] = $existingPayroll ? (float) $existingPayroll->paid_amount : 0.0;
        $calc['remaining_due'] = $existingPayroll ? (float) $existingPayroll->due_amount : $calc['net_salary'];
        $calc['existing_status'] = $existingPayroll ? $existingPayroll->payment_status : null;

        return response()->json([
            'success' => true,
            'employee_name' => $employee->full_name,
            'department' => $employee->department->name ?? '-',
            'designation' => $employee->designation->name ?? '-',
            'data' => $calc,
        ]);
    }

    public function details(Payroll $payroll)
    {
        $payroll->load(['employee.department', 'employee.designation', 'paymentAccount', 'advanceRecoveries.salaryAdvance', 'loanRepayments.loan']);
        $details = $this->getChuttiDetails($payroll->employee, $payroll->payroll_month, (float) $payroll->gross_salary);

        return response()->json([
            'success' => true,
            'payroll' => [
                'id' => $payroll->id,
                'employee_name' => $payroll->employee->full_name ?? '-',
                'employee_code' => $payroll->employee->employee_code ?? '-',
                'department' => $payroll->employee->department->name ?? '-',
                'designation' => $payroll->employee->designation->name ?? '-',
                'month' => $payroll->payroll_month,
                'basic_salary' => (float) $payroll->basic_salary,
                'total_allowances' => (float) $payroll->total_allowances,
                'gross_salary' => (float) $payroll->gross_salary,
                'present_days' => (float) $payroll->present_days,
                'earned_salary' => (float) $payroll->earned_salary,
                'per_day_salary' => round((float) $payroll->gross_salary / 30, 2),
                'absent_days' => (int) $payroll->absent_days,
                'unpaid_leave_days' => (int) $payroll->unpaid_leave_days,
                'leave_deduction' => (float) $payroll->leave_deduction,
                'advance_deduction' => (float) $payroll->advance_deduction,
                'loan_deduction' => (float) $payroll->loan_deduction,
                'structure_deductions' => (float) $payroll->structure_deductions,
                'total_deductions' => (float) $payroll->total_deductions,
                'net_salary' => (float) $payroll->net_salary,
                'paid_amount' => (float) $payroll->paid_amount,
                'due_amount' => (float) $payroll->due_amount,
                'remaining_advance_balance' => (float) $payroll->remaining_advance_balance,
                'payment_status' => ucfirst($payroll->payment_status),
                'payment_account' => $payroll->paymentAccount->title ?? '-',
                'payment_date' => $payroll->payment_date ? $payroll->payment_date->format('d M Y') : '-',
                'chutti_details' => $details['items'],
                'advance_details' => $payroll->advanceRecoveries->map(fn ($r) => [
                    'advance_date' => $r->salaryAdvance && $r->salaryAdvance->advance_date ? $r->salaryAdvance->advance_date->format('d M Y') : '-',
                    'amount' => (float) $r->amount_recovered,
                    'notes' => $r->salaryAdvance->notes ?? '',
                ])->values(),
            ],
        ]);
    }

    protected function getChuttiDetails(Employee $employee, string $month, float $grossSalary): array
    {
        $perDay = round($grossSalary / 30, 2);
        $items = [];
        $seenDates = [];

        $attendances = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', 'like', $month . '%')
            ->where(function ($q) {
                $q->whereIn('status', ['absent', 'half_day'])
                  ->orWhere('deduction_amount', '>', 0);
            })
            ->orderBy('attendance_date')
            ->get();

        $absentDays = 0;
        $halfDays = 0;
        $leaveDeduction = 0.0;

        foreach ($attendances as $att) {
            $d = $att->attendance_date->format('Y-m-d');
            $seenDates[$d] = true;
            $cut = $att->status === 'half_day' ? 0.5 : 1.0;
            if ($att->status === 'half_day') {
                $halfDays++;
            } else {
                $absentDays++;
            }
            $ded = $att->deduction_amount !== null
                ? round((float) $att->deduction_amount, 2)
                : 0.0;
            $leaveDeduction += $ded;

            $items[] = [
                'date' => $d,
                'date_formatted' => $att->attendance_date->format('d M Y'),
                'type' => ucfirst(str_replace('_', ' ', $att->status)),
                'days' => $cut,
                'deduction' => $ded,
                'remarks' => $att->remarks ?: ($att->deduction_amount === null ? 'Not counted in present days' : '-'),
            ];
        }

        $unpaidLeaves = Leave::where('employee_id', $employee->id)
            ->where('status', '!=', 'rejected')
            ->where(function ($q) {
                $q->where('leave_type', 'unpaid')
                  ->orWhere('deduction_amount', '>', 0);
            })
            ->where(function ($q) use ($month) {
                $q->where('start_date', 'like', $month . '%')
                  ->orWhere('end_date', 'like', $month . '%');
            })
            ->orderBy('start_date')
            ->get();

        $unpaidLeaveDays = 0;
        $monthStart = Carbon::parse($month . '-01')->startOfMonth();
        $monthEnd = Carbon::parse($month . '-01')->endOfMonth();

        foreach ($unpaidLeaves as $lv) {
            $periodStart = $lv->start_date->gt($monthStart) ? $lv->start_date : $monthStart;
            $periodEnd = $lv->end_date->lt($monthEnd) ? $lv->end_date : $monthEnd;
            $datesInPeriod = iterator_to_array(CarbonPeriod::create($periodStart, $periodEnd));
            $perLeaveDayDed = ($lv->deduction_amount !== null && count($datesInPeriod) > 0)
                ? round((float) $lv->deduction_amount / max(1, (int) $lv->total_days), 2)
                : 0.0;

            foreach ($datesInPeriod as $dt) {
                $d = $dt->format('Y-m-d');
                if (isset($seenDates[$d])) {
                    continue;
                }
                $seenDates[$d] = true;
                $unpaidLeaveDays++;
                $leaveDeduction += $perLeaveDayDed;
                $items[] = [
                    'date' => $d,
                    'date_formatted' => $dt->format('d M Y'),
                    'type' => ucfirst($lv->leave_type) . ' Leave',
                    'days' => 1.0,
                    'deduction' => $perLeaveDayDed,
                    'remarks' => $lv->reason ?: '-',
                ];
            }
        }

        usort($items, fn ($a, $b) => strcmp($a['date'], $b['date']));

        $effectiveCutDays = $absentDays + $unpaidLeaveDays + ($halfDays * 0.5);
        $leaveDeduction = round($leaveDeduction, 2);

        return [
            'per_day_salary' => $perDay,
            'absent_days' => $absentDays,
            'half_days' => $halfDays,
            'unpaid_leave_days' => $unpaidLeaveDays,
            'effective_cut_days' => $effectiveCutDays,
            'leave_deduction' => $leaveDeduction,
            'items' => $items,
        ];
    }

    protected function calculateEmployeePayroll(Employee $employee, string $month): array
    {
        $structure = $employee->activeSalaryStructure;
        $basicSalary = (float) $structure->basic_salary;
        $totalAllowances = (float) $structure->total_allowances;
        $grossSalary = (float) $structure->gross_salary;
        $structureDeductions = (float) $structure->total_deductions;

        $perDaySalary = round($grossSalary / 30, 2);

        // Calculate Present / Earned Days & Earned Salary (supports custom Per Day daily_salary)
        $monthAttendances = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', 'like', $month . '%')
            ->get();

        $presentDays = 0.0;
        $earnedSalary = 0.0;

        foreach ($monthAttendances as $att) {
            if ($att->daily_salary !== null) {
                $earnedSalary += (float) $att->daily_salary;
                if ($att->status !== 'absent') {
                    $presentDays += ($att->status === 'half_day' ? 0.5 : 1.0);
                }
            } else {
                if (in_array($att->status, ['present', 'late', 'holiday', 'leave'])) {
                    $earnedSalary += $perDaySalary;
                    $presentDays += 1.0;
                } elseif ($att->status === 'half_day') {
                    $earnedSalary += round($perDaySalary * 0.5, 2);
                    $presentDays += 0.5;
                }
            }
        }

        $presentDays = round($presentDays, 1);
        $earnedSalary = round($earnedSalary, 2);

        $chutti = $this->getChuttiDetails($employee, $month, $grossSalary);

        $activeAdvances = SalaryAdvance::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('remaining_advance_balance', '>', 0)
            ->orderBy('advance_date')
            ->get();

        $totalActiveAdvance = (float) $activeAdvances->sum('remaining_advance_balance');
        $availableAfterChutti = max(0, round($earnedSalary - $structureDeductions - $chutti['leave_deduction'], 2));
        $advanceDeduction = min($totalActiveAdvance, $availableAfterChutti);
        $remainingAdvanceAfter = max(0, round($totalActiveAdvance - $advanceDeduction, 2));

        $loanDue = 0.0;
        $activeLoans = Loan::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('remaining_balance', '>', 0)
            ->get();
        foreach ($activeLoans as $loan) {
            $loanDue += min((float) $loan->installment_amount, (float) $loan->remaining_balance);
        }
        $availableAfterAdvance = max(0, round($availableAfterChutti - $advanceDeduction, 2));
        $loanDeduction = min(round($loanDue, 2), $availableAfterAdvance);

        $totalDeductions = round($structureDeductions + $chutti['leave_deduction'] + $advanceDeduction + $loanDeduction, 2);
        $netSalary = max(0, round($earnedSalary - $totalDeductions, 2));

        return [
            'basic_salary' => $basicSalary,
            'total_allowances' => $totalAllowances,
            'gross_salary' => $grossSalary,
            'present_days' => $presentDays,
            'earned_salary' => $earnedSalary,
            'per_day_salary' => $perDaySalary,
            'structure_deductions' => $structureDeductions,
            'absent_days' => $chutti['absent_days'],
            'half_days' => $chutti['half_days'],
            'unpaid_leave_days' => $chutti['unpaid_leave_days'],
            'effective_cut_days' => $chutti['effective_cut_days'],
            'leave_deduction' => $chutti['leave_deduction'],
            'chutti_details' => $chutti['items'],
            'advance_deduction' => round($advanceDeduction, 2),
            'total_active_advance' => round($totalActiveAdvance, 2),
            'remaining_advance_after' => $remainingAdvanceAfter,
            'advance_details' => $activeAdvances->map(fn ($a) => [
                'advance_date' => $a->advance_date->format('d M Y'),
                'amount' => (float) $a->remaining_advance_balance,
                'notes' => $a->notes ?? '',
            ])->values(),
            'loan_deduction' => round($loanDeduction, 2),
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
        ];
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'payroll_month' => 'required|date_format:Y-m',
            'employee_id' => 'nullable|exists:employees,id',
            'payment_account_id' => 'nullable|exists:accounts,id',
            'pay_amount' => 'nullable|numeric|min:0.01',
        ]);

        $month = $data['payroll_month'];
        $employees = Employee::with('activeSalaryStructure')
            ->where('status', 'active')
            ->when(!empty($data['employee_id']), fn ($q) => $q->where('id', $data['employee_id']))
            ->get();

        if ($employees->isEmpty()) {
            return back()->with('error', 'No active employees found to generate payroll.');
        }

        $generatedCount = 0;
        $skippedNoStructure = 0;
        $skippedExisting = 0;
        $payAccountId = $data['payment_account_id'] ?? null;
        $requestedPayAmount = isset($data['pay_amount']) ? round((float) $data['pay_amount'], 2) : null;

        DB::transaction(function () use ($employees, $month, $payAccountId, $requestedPayAmount, &$generatedCount, &$skippedNoStructure, &$skippedExisting) {
            foreach ($employees as $employee) {
                $exists = Payroll::where('employee_id', $employee->id)
                    ->where('payroll_month', $month)
                    ->exists();

                if ($exists) {
                    $skippedExisting++;
                    continue;
                }

                $structure = $employee->activeSalaryStructure;
                if (!$structure) {
                    $skippedNoStructure++;
                    continue;
                }

                $calc = $this->calculateEmployeePayroll($employee, $month);

                $payroll = Payroll::create([
                    'employee_id' => $employee->id,
                    'salary_structure_id' => $structure->id,
                    'payroll_month' => $month,
                    'basic_salary' => $calc['basic_salary'],
                    'total_allowances' => $calc['total_allowances'],
                    'gross_salary' => $calc['gross_salary'],
                    'present_days' => $calc['present_days'],
                    'earned_salary' => $calc['earned_salary'],
                    'structure_deductions' => $calc['structure_deductions'],
                    'advance_deduction' => 0,
                    'loan_deduction' => 0,
                    'leave_deduction' => $calc['leave_deduction'],
                    'absent_days' => $calc['absent_days'],
                    'unpaid_leave_days' => $calc['unpaid_leave_days'],
                    'total_deductions' => 0,
                    'net_salary' => 0,
                    'remaining_advance_balance' => 0,
                    'payment_status' => 'generated',
                    'generated_by' => Auth::id(),
                ]);

                $advanceDeduction = 0;
                $maxAdvanceAllowed = max(0, round($calc['earned_salary'] - $calc['structure_deductions'] - $calc['leave_deduction'], 2));
                $activeAdvances = SalaryAdvance::where('employee_id', $employee->id)
                    ->where('status', 'active')
                    ->where('remaining_advance_balance', '>', 0)
                    ->orderBy('advance_date')
                    ->get();

                foreach ($activeAdvances as $advance) {
                    if ($maxAdvanceAllowed <= 0) {
                        break;
                    }
                    $balanceBefore = (float) $advance->remaining_advance_balance;
                    $deduct = min($balanceBefore, $maxAdvanceAllowed);
                    if ($deduct <= 0) {
                        continue;
                    }

                    $balanceAfter = round($balanceBefore - $deduct, 2);
                    $advance->total_recovered_amount = round((float) $advance->total_recovered_amount + $deduct, 2);
                    $advance->remaining_advance_balance = $balanceAfter;
                    if ($balanceAfter <= 0) {
                        $advance->status = 'completed';
                    }
                    $advance->save();

                    AdvanceRecovery::create([
                        'salary_advance_id' => $advance->id,
                        'payroll_id' => $payroll->id,
                        'employee_id' => $employee->id,
                        'recovery_date' => now()->toDateString(),
                        'amount_recovered' => $deduct,
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'notes' => 'Deducted in ' . $month . ' payroll',
                    ]);

                    $advanceDeduction += $deduct;
                    $maxAdvanceAllowed = max(0, round($maxAdvanceAllowed - $deduct, 2));
                }

                $loanDeduction = 0;
                $maxLoanAllowed = max(0, round($calc['earned_salary'] - $calc['structure_deductions'] - $calc['leave_deduction'] - $advanceDeduction, 2));
                $activeLoans = Loan::where('employee_id', $employee->id)
                    ->where('status', 'active')
                    ->where('remaining_balance', '>', 0)
                    ->orderBy('issue_date')
                    ->get();

                foreach ($activeLoans as $loan) {
                    if ($maxLoanAllowed <= 0) {
                        break;
                    }
                    $loanBefore = (float) $loan->remaining_balance;
                    $deduct = min((float) $loan->installment_amount, $loanBefore, $maxLoanAllowed);
                    if ($deduct <= 0) {
                        continue;
                    }

                    $loanAfter = round($loanBefore - $deduct, 2);
                    $loan->total_paid = round((float) $loan->total_paid + $deduct, 2);
                    $loan->remaining_balance = $loanAfter;
                    if ($loanAfter <= 0) {
                        $loan->status = 'completed';
                    }
                    $loan->save();

                    LoanRepayment::create([
                        'loan_id' => $loan->id,
                        'payroll_id' => $payroll->id,
                        'employee_id' => $employee->id,
                        'repayment_date' => now()->toDateString(),
                        'amount' => $deduct,
                        'balance_after' => $loanAfter,
                        'notes' => 'Deducted in ' . $month . ' payroll',
                    ]);

                    $loanDeduction += $deduct;
                    $maxLoanAllowed = max(0, round($maxLoanAllowed - $deduct, 2));
                }

                $totalDeductions = round($calc['structure_deductions'] + $advanceDeduction + $loanDeduction + $calc['leave_deduction'], 2);
                $netSalary = max(0, round($calc['earned_salary'] - $totalDeductions, 2));
                $remAdvanceAfter = SalaryAdvance::where('employee_id', $employee->id)
                    ->where('status', 'active')
                    ->sum('remaining_advance_balance');

                $updateData = [
                    'advance_deduction' => $advanceDeduction,
                    'loan_deduction' => $loanDeduction,
                    'total_deductions' => $totalDeductions,
                    'net_salary' => $netSalary,
                    'paid_amount' => $payAccountId ? $netSalary : 0,
                    'due_amount' => $payAccountId ? 0 : $netSalary,
                    'remaining_advance_balance' => $remAdvanceAfter,
                ];

                if ($payAccountId) {
                    $paidNow = ($requestedPayAmount !== null && $employees->count() === 1)
                        ? min($netSalary, $requestedPayAmount)
                        : $netSalary;
                    $dueNow = max(0, round($netSalary - $paidNow, 2));

                    $updateData['paid_amount'] = $paidNow;
                    $updateData['due_amount'] = $dueNow;
                    $updateData['payment_status'] = $dueNow <= 0 ? 'paid' : ($paidNow > 0 ? 'partial' : 'generated');
                    $updateData['payment_account_id'] = $payAccountId;
                    $updateData['payment_date'] = now()->toDateString();

                    if ($paidNow > 0) {
                        $account = Account::find($payAccountId);
                        if ($account) {
                            $account->adjustBalance(-$paidNow, [
                                'branch_id' => function_exists('active_branch_id') ? active_branch_id() : null,
                                'transaction_date' => now(),
                                'reference_type' => 'HR Payroll',
                                'description' => 'Salary paid (Rs. ' . number_format($paidNow, 2) . ') to ' . $employee->full_name . ' (' . $month . ')',
                            ]);
                        }
                    }
                }

                $payroll->update($updateData);
                $generatedCount++;
            }
        });

        $msg = "Generated {$generatedCount} payroll(s) for {$month}.";
        if ($skippedExisting > 0) {
            $msg .= " Skipped {$skippedExisting} already generated.";
        }
        if ($skippedNoStructure > 0) {
            $msg .= " Skipped {$skippedNoStructure} without active Salary Structure.";
        }

        return back()->with($generatedCount > 0 ? 'success' : 'error', $msg);
    }

    public function markPaid(Request $request, Payroll $payroll)
    {
        $remainingDue = max(0, round((float) $payroll->net_salary - (float) $payroll->paid_amount, 2));
        if ($payroll->payment_status === 'paid' || $remainingDue <= 0) {
            return back()->with('error', 'Payroll is already fully paid.');
        }

        $data = $request->validate([
            'pay_amount' => 'required|numeric|min:0.01|max:' . $remainingDue,
            'payment_account_id' => 'required|exists:accounts,id',
            'payment_date' => 'nullable|date',
        ]);

        $payAmount = round((float) $data['pay_amount'], 2);

        DB::transaction(function () use ($payroll, $data, $payAmount) {
            $payDate = $data['payment_date'] ?? now()->toDateString();
            $newPaid = round((float) $payroll->paid_amount + $payAmount, 2);
            $newDue = max(0, round((float) $payroll->net_salary - $newPaid, 2));

            $payroll->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'payment_status' => $newDue <= 0 ? 'paid' : 'partial',
                'payment_account_id' => $data['payment_account_id'],
                'payment_date' => $payDate,
            ]);

            if ($payAmount > 0) {
                $account = Account::find($data['payment_account_id']);
                if ($account) {
                    $account->adjustBalance(-$payAmount, [
                        'branch_id' => function_exists('active_branch_id') ? active_branch_id() : null,
                        'transaction_date' => now(),
                        'reference_type' => 'HR Payroll',
                        'description' => 'Salary paid (Rs. ' . number_format($payAmount, 2) . ') to ' . ($payroll->employee->full_name ?? 'Employee') . ' (' . $payroll->payroll_month . ')',
                    ]);
                }
            }
        });

        return back()->with('success', 'Salary payment of Rs. ' . number_format($payAmount, 2) . ' recorded.');
    }

    public function updatePayment(Request $request, Payroll $payroll)
    {
        $maxNet = (float) $payroll->net_salary;
        $data = $request->validate([
            'paid_amount' => 'required|numeric|min:0|max:' . $maxNet,
            'payment_account_id' => 'nullable|required_if:paid_amount,>0|exists:accounts,id',
            'payment_date' => 'nullable|date',
        ]);

        $newPaid = round((float) $data['paid_amount'], 2);
        if ($newPaid > 0 && empty($data['payment_account_id'])) {
            return back()->with('error', 'Please select a Payment Account.');
        }

        DB::transaction(function () use ($payroll, $data, $newPaid, $maxNet) {
            $oldPaid = (float) $payroll->paid_amount;
            $oldAccId = $payroll->payment_account_id;

            // Reverse old payment from old account
            if ($oldPaid > 0 && $oldAccId) {
                $oldAcc = Account::find($oldAccId);
                if ($oldAcc) {
                    $oldAcc->adjustBalance($oldPaid, [
                        'branch_id' => function_exists('active_branch_id') ? active_branch_id() : null,
                        'transaction_date' => now(),
                        'reference_type' => 'HR Payroll Edit Reversal',
                        'description' => 'Adjusted previous salary payment for ' . ($payroll->employee->full_name ?? 'Employee') . ' (' . $payroll->payroll_month . ')',
                    ]);
                }
            }

            $newDue = max(0, round($maxNet - $newPaid, 2));
            $newStatus = $newDue <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'generated');

            $payroll->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'payment_status' => $newStatus,
                'payment_account_id' => $newPaid > 0 ? $data['payment_account_id'] : null,
                'payment_date' => $newPaid > 0 ? ($data['payment_date'] ?? now()->toDateString()) : null,
            ]);

            // Deduct new payment from selected account
            if ($newPaid > 0 && !empty($data['payment_account_id'])) {
                $newAcc = Account::find($data['payment_account_id']);
                if ($newAcc) {
                    $newAcc->adjustBalance(-$newPaid, [
                        'branch_id' => function_exists('active_branch_id') ? active_branch_id() : null,
                        'transaction_date' => now(),
                        'reference_type' => 'HR Payroll',
                        'description' => 'Updated salary payment (Rs. ' . number_format($newPaid, 2) . ') to ' . ($payroll->employee->full_name ?? 'Employee') . ' (' . $payroll->payroll_month . ')',
                    ]);
                }
            }
        });

        return back()->with('success', 'Salary payment updated and account balance adjusted.');
    }

    public function destroy(Payroll $payroll)
    {
        DB::transaction(function () use ($payroll) {
            $paidAmt = (float) $payroll->paid_amount;
            if ($paidAmt > 0 && $payroll->payment_account_id) {
                $account = Account::find($payroll->payment_account_id);
                if ($account) {
                    $account->adjustBalance($paidAmt, [
                        'branch_id' => function_exists('active_branch_id') ? active_branch_id() : null,
                        'transaction_date' => now(),
                        'reference_type' => 'HR Payroll Reversal',
                        'description' => 'Reversed salary payment for ' . ($payroll->employee->full_name ?? 'Employee') . ' (' . $payroll->payroll_month . ')',
                    ]);
                }
            }

            foreach ($payroll->advanceRecoveries as $recovery) {
                $advance = $recovery->salaryAdvance;
                if ($advance) {
                    $advance->total_recovered_amount = max(0, round((float) $advance->total_recovered_amount - (float) $recovery->amount_recovered, 2));
                    $advance->remaining_advance_balance = round((float) $advance->remaining_advance_balance + (float) $recovery->amount_recovered, 2);
                    $advance->status = $advance->remaining_advance_balance > 0 ? 'active' : 'completed';
                    $advance->save();
                }
                $recovery->delete();
            }

            foreach ($payroll->loanRepayments as $repayment) {
                $loan = $repayment->loan;
                if ($loan) {
                    $loan->total_paid = max(0, round((float) $loan->total_paid - (float) $repayment->amount, 2));
                    $loan->remaining_balance = round((float) $loan->remaining_balance + (float) $repayment->amount, 2);
                    $loan->status = $loan->remaining_balance > 0 ? 'active' : 'completed';
                    $loan->save();
                }
                $repayment->delete();
            }

            $payroll->delete();
        });

        return back()->with('success', 'Payroll deleted and advance/account balances reversed.');
    }

    public function storeAdvance(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'advance_amount' => 'required|numeric|min:1',
            'advance_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $previousBalance = SalaryAdvance::where('employee_id', $data['employee_id'])
            ->where('status', 'active')
            ->sum('remaining_advance_balance');

        SalaryAdvance::create([
            'employee_id' => $data['employee_id'],
            'advance_amount' => $data['advance_amount'],
            'advance_date' => $data['advance_date'],
            'monthly_recovery_amount' => $data['advance_amount'],
            'previous_advance_balance' => $previousBalance,
            'total_recovered_amount' => 0,
            'remaining_advance_balance' => $data['advance_amount'],
            'status' => 'active',
            'notes' => $data['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Salary Advance recorded successfully.');
    }

    public function updateAdvance(Request $request, SalaryAdvance $salaryAdvance)
    {
        $data = $request->validate([
            'advance_amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        if ($salaryAdvance->recoveries()->exists()) {
            $salaryAdvance->update(['notes' => $data['notes'] ?? $salaryAdvance->notes]);
            return back()->with('success', 'Salary Advance notes updated.');
        }

        $salaryAdvance->update([
            'advance_amount' => $data['advance_amount'],
            'monthly_recovery_amount' => $data['advance_amount'],
            'remaining_advance_balance' => $data['advance_amount'],
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Salary Advance updated.');
    }

    public function destroyAdvance(SalaryAdvance $salaryAdvance)
    {
        if ($salaryAdvance->recoveries()->exists()) {
            return back()->with('error', 'Cannot delete advance that was already deducted in payroll.');
        }
        $salaryAdvance->delete();
        return back()->with('success', 'Salary Advance deleted.');
    }

    public function salarySheet(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $search = trim((string) $request->input('search', ''));
        $employeeId = $request->input('employee_id');
        $departmentId = $request->input('department_id');
        $paymentStatus = $request->input('payment_status', '');

        $empQuery = Employee::with([
            'department',
            'designation',
            'activeSalaryStructure',
            'payrolls' => fn ($q) => $q->where('payroll_month', $month)->with(['paymentAccount', 'advanceRecoveries.salaryAdvance']),
        ])->where('status', 'active');

        if ($employeeId) {
            $empQuery->where('id', $employeeId);
        }
        if ($search !== '') {
            $empQuery->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }
        if ($departmentId) {
            $empQuery->where('department_id', $departmentId);
        }

        $allFilteredEmployees = $empQuery->orderBy('first_name')->get();

        $rows = $allFilteredEmployees->map(function ($emp) use ($month) {
            $payroll = $emp->payrolls->first();

            if ($payroll) {
                $advItems = $payroll->advanceRecoveries->map(fn ($r) => [
                    'date' => $r->salaryAdvance && $r->salaryAdvance->advance_date ? $r->salaryAdvance->advance_date->format('d M Y') : '-',
                    'amount' => (float) $r->amount_recovered,
                ])->values()->all();

                return (object) [
                    'employee' => $emp,
                    'payroll_id' => $payroll->id,
                    'basic_salary' => (float) $payroll->basic_salary,
                    'total_allowances' => (float) $payroll->total_allowances,
                    'gross_salary' => (float) $payroll->gross_salary,
                    'present_days' => (float) $payroll->present_days,
                    'earned_salary' => (float) $payroll->earned_salary,
                    'chutti_days' => (int) $payroll->absent_days + (int) $payroll->unpaid_leave_days,
                    'leave_deduction' => (float) $payroll->leave_deduction,
                    'advance_deduction' => (float) $payroll->advance_deduction,
                    'advance_items' => $advItems,
                    'other_deduction' => (float) $payroll->structure_deductions + (float) $payroll->loan_deduction,
                    'net_salary' => (float) $payroll->net_salary,
                    'paid_amount' => (float) $payroll->paid_amount,
                    'due_amount' => (float) $payroll->due_amount,
                    'account_title' => $payroll->paymentAccount->title ?? '-',
                    'status' => $payroll->payment_status,
                ];
            }

            if ($emp->activeSalaryStructure) {
                $calc = $this->calculateEmployeePayroll($emp, $month);
                $advItems = collect($calc['advance_details'])->map(fn ($a) => [
                    'date' => $a['advance_date'],
                    'amount' => (float) $a['amount'],
                ])->values()->all();

                return (object) [
                    'employee' => $emp,
                    'payroll_id' => null,
                    'basic_salary' => $calc['basic_salary'],
                    'total_allowances' => $calc['total_allowances'],
                    'gross_salary' => $calc['gross_salary'],
                    'present_days' => $calc['present_days'],
                    'earned_salary' => $calc['earned_salary'],
                    'chutti_days' => $calc['effective_cut_days'],
                    'leave_deduction' => $calc['leave_deduction'],
                    'advance_deduction' => $calc['advance_deduction'],
                    'advance_items' => $advItems,
                    'other_deduction' => $calc['structure_deductions'] + $calc['loan_deduction'],
                    'net_salary' => $calc['net_salary'],
                    'paid_amount' => 0.0,
                    'due_amount' => $calc['net_salary'],
                    'account_title' => '-',
                    'status' => 'pending',
                ];
            }

            return (object) [
                'employee' => $emp,
                'payroll_id' => null,
                'basic_salary' => 0.0,
                'total_allowances' => 0.0,
                'gross_salary' => 0.0,
                'present_days' => 0.0,
                'earned_salary' => 0.0,
                'chutti_days' => 0,
                'leave_deduction' => 0.0,
                'advance_deduction' => 0.0,
                'advance_items' => [],
                'other_deduction' => 0.0,
                'net_salary' => 0.0,
                'paid_amount' => 0.0,
                'due_amount' => 0.0,
                'account_title' => '-',
                'status' => 'no_structure',
            ];
        });

        if ($paymentStatus === 'due') {
            $rows = $rows->filter(fn ($r) => $r->due_amount > 0 || in_array($r->status, ['pending', 'generated', 'partial']))->values();
        } elseif ($paymentStatus === 'paid') {
            $rows = $rows->filter(fn ($r) => $r->status === 'paid')->values();
        }

        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();

        return view('hr.salary_sheet.index', compact('rows', 'departments', 'employees', 'month', 'search', 'employeeId', 'departmentId', 'paymentStatus'));
    }
}
