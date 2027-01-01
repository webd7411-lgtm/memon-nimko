<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;

use App\Models\TermsCondition;
use Illuminate\Http\Request;

class TermsConditionController extends Controller
{
    public function index(Request $request)
    {
        $query = TermsCondition::query();
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")->orWhere('category', 'like', "%{$s}%"));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('effective_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('effective_date', '<=', $request->to_date);
        }
        $terms = $query->latest()->get();
        return view('hr.terms_conditions.index', compact('terms'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'content' => 'required|string',
            'effective_date' => 'nullable|date',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        TermsCondition::create($data);
        return back()->with('success', 'Term & Condition created.');
    }

    public function update(Request $request, TermsCondition $termsCondition)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'content' => 'required|string',
            'effective_date' => 'nullable|date',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $termsCondition->update($data);
        return back()->with('success', 'Term & Condition updated.');
    }

    public function destroy(TermsCondition $termsCondition)
    {
        $termsCondition->delete();
        return back()->with('success', 'Term & Condition deleted.');
    }
}

