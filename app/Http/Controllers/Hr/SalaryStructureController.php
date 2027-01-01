<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;

use App\Models\Employee;
use App\Models\SalaryStructure;
use Illuminate\Http\Request;

class SalaryStructureController extends Controller
{
    public function index(Request $request)
    {
        $query = SalaryStructure::with('employee.department');
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->whereHas('employee', fn ($q) => $q->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%")->orWhere('employee_code', 'like', "%{$s}%"));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('effective_from', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('effective_from', '<=', $request->to_date);
        }
        $structures = $query->latest()->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        return view('hr.salary_structures.index', compact('structures', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'basic_salary' => 'required|numeric|min:0',
            'house_rent_allowance' => 'nullable|numeric|min:0',
            'medical_allowance' => 'nullable|numeric|min:0',
            'transport_allowance' => 'nullable|numeric|min:0',
            'other_allowance' => 'nullable|numeric|min:0',
            'tax_deduction' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'effective_from' => 'required|date',
            'is_active' => 'nullable|boolean',
        ]);

        $data['house_rent_allowance'] = $data['house_rent_allowance'] ?? 0;
        $data['medical_allowance'] = $data['medical_allowance'] ?? 0;
        $data['transport_allowance'] = $data['transport_allowance'] ?? 0;
        $data['other_allowance'] = $data['other_allowance'] ?? 0;
        $data['tax_deduction'] = $data['tax_deduction'] ?? 0;
        $data['other_deduction'] = $data['other_deduction'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        $data['gross_salary'] = $data['basic_salary']
            + $data['house_rent_allowance']
            + $data['medical_allowance']
            + $data['transport_allowance']
            + $data['other_allowance'];

        if ($data['is_active']) {
            SalaryStructure::where('employee_id', $data['employee_id'])->update(['is_active' => false]);
        }

        SalaryStructure::create($data);
        return back()->with('success', 'Salary structure saved successfully.');
    }

    public function update(Request $request, SalaryStructure $salaryStructure)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'basic_salary' => 'required|numeric|min:0',
            'house_rent_allowance' => 'nullable|numeric|min:0',
            'medical_allowance' => 'nullable|numeric|min:0',
            'transport_allowance' => 'nullable|numeric|min:0',
            'other_allowance' => 'nullable|numeric|min:0',
            'tax_deduction' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'effective_from' => 'required|date',
            'is_active' => 'nullable|boolean',
        ]);

        $data['house_rent_allowance'] = $data['house_rent_allowance'] ?? 0;
        $data['medical_allowance'] = $data['medical_allowance'] ?? 0;
        $data['transport_allowance'] = $data['transport_allowance'] ?? 0;
        $data['other_allowance'] = $data['other_allowance'] ?? 0;
        $data['tax_deduction'] = $data['tax_deduction'] ?? 0;
        $data['other_deduction'] = $data['other_deduction'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        $data['gross_salary'] = $data['basic_salary']
            + $data['house_rent_allowance']
            + $data['medical_allowance']
            + $data['transport_allowance']
            + $data['other_allowance'];

        if ($data['is_active']) {
            SalaryStructure::where('employee_id', $data['employee_id'])
                ->where('id', '!=', $salaryStructure->id)
                ->update(['is_active' => false]);
        }

        $salaryStructure->update($data);
        return back()->with('success', 'Salary structure updated successfully.');
    }

    public function destroy(SalaryStructure $salaryStructure)
    {
        $salaryStructure->delete();
        return back()->with('success', 'Salary structure deleted.');
    }
}

