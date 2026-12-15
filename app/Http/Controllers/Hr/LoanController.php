<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;

use App\Models\Employee;
use App\Models\Loan;
use App\Models\LoanRepayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    public function index(Request $request)
    {
        $query = Loan::with(['employee.department', 'repayments']);
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->whereHas('employee', fn ($q) => $q->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%")->orWhere('employee_code', 'like', "%{$s}%"));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('issue_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('issue_date', '<=', $request->to_date);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $loans = $query->latest()->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        return view('hr.loans.index', compact('loans', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'loan_amount' => 'required|numeric|min:1',
            'installment_amount' => 'required|numeric|min:1',
            'issue_date' => 'required|date',
            'reason' => 'nullable|string',
        ]);

        $data['total_paid'] = 0;
        $data['remaining_balance'] = $data['loan_amount'];
        $data['status'] = 'active';

        Loan::create($data);
        return back()->with('success', 'Loan issued successfully.');
    }

    public function update(Request $request, Loan $loan)
    {
        $data = $request->validate([
            'installment_amount' => 'required|numeric|min:1',
            'reason' => 'nullable|string',
        ]);

        $loan->update($data);
        return back()->with('success', 'Loan updated.');
    }

    public function repay(Request $request, Loan $loan)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:' . $loan->remaining_balance,
            'repayment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($loan, $data) {
            $newRemaining = max(0, (float) $loan->remaining_balance - (float) $data['amount']);
            $loan->total_paid += (float) $data['amount'];
            $loan->remaining_balance = $newRemaining;
            if ($newRemaining <= 0) {
                $loan->status = 'completed';
            }
            $loan->save();

            LoanRepayment::create([
                'loan_id' => $loan->id,
                'employee_id' => $loan->employee_id,
                'repayment_date' => $data['repayment_date'],
                'amount' => $data['amount'],
                'balance_after' => $newRemaining,
                'notes' => $data['notes'] ?? 'Manual repayment',
            ]);
        });

        return back()->with('success', 'Loan repayment recorded.');
    }

    public function destroy(Loan $loan)
    {
        $loan->delete();
        return back()->with('success', 'Loan deleted.');
    }
}

