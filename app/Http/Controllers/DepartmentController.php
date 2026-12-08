<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Department::with(['creator', 'branch']);

        if (!is_all_branches()) {
            $query->where('branch_id', active_branch_id());
        } elseif ($request->filled('branch_id') && $request->branch_id !== 'all') {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%");
            });
        }

        $departments = $query->orderBy('sort_order')->orderBy('name')->get();
        $branches = Branch::orderBy('name')->get();
        $types = Department::TYPES;

        $stats = [
            'total'  => $departments->count(),
            'active' => $departments->where('is_active', true)->count(),
            'types'  => $departments->pluck('type')->filter()->unique()->count(),
        ];

        return view('admin_panel.departments.index', compact(
            'departments',
            'branches',
            'types',
            'stats'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateDepartment($request);
        $branchId = $this->resolveBranchId($request);

        $exists = Department::where('branch_id', $branchId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($validated['name'])])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'This department already exists in the selected branch.');
        }

        Department::create([
            'branch_id'   => $branchId,
            'name'        => $validated['name'],
            'code'        => $validated['code'] ?? null,
            'type'        => $validated['type'],
            'description' => $validated['description'] ?? null,
            'sort_order'  => $validated['sort_order'] ?? 0,
            'is_active'   => $request->boolean('is_active'),
            'created_by'  => Auth::id(),
        ]);

        return back()->with('success', 'Department saved successfully.');
    }

    public function update(Request $request, Department $department)
    {
        $validated = $this->validateDepartment($request);
        $branchId = $this->resolveBranchId($request, (int) $department->branch_id);

        $exists = Department::where('branch_id', $branchId)
            ->where('id', '!=', $department->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($validated['name'])])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Another department with this name already exists in the selected branch.');
        }

        $department->update([
            'branch_id'   => $branchId,
            'name'        => $validated['name'],
            'code'        => $validated['code'] ?? null,
            'type'        => $validated['type'],
            'description' => $validated['description'] ?? null,
            'sort_order'  => $validated['sort_order'] ?? 0,
            'is_active'   => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        $department->delete();

        return back()->with('success', 'Department deleted successfully.');
    }

    private function validateDepartment(Request $request): array
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'code'        => 'nullable|string|max:30',
            'type'        => ['required', Rule::in(array_keys(Department::TYPES))],
            'description' => 'nullable|string|max:1000',
            'sort_order'  => 'nullable|integer|min:0',
            'branch_id'   => 'nullable|exists:branches,id',
        ]);

        $validated['name'] = trim($validated['name']);
        $validated['code'] = !empty($validated['code']) ? strtoupper(trim($validated['code'])) : null;
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        return $validated;
    }

    private function resolveBranchId(Request $request, ?int $currentBranchId = null): int
    {
        if ($request->filled('branch_id') && is_all_branches()) {
            return (int) $request->branch_id;
        }

        return $currentBranchId ?: active_branch_id();
    }
}
