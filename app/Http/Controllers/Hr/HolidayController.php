<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;

use App\Models\Holiday;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $query = Holiday::query();
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . trim($request->search) . '%');
        }
        if ($request->filled('from_date')) {
            $query->whereDate('holiday_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('holiday_date', '<=', $request->to_date);
        }
        $holidays = $query->orderBy('holiday_date', 'desc')->get();
        return view('hr.holidays.index', compact('holidays'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'holiday_date' => 'required|date',
            'type' => 'required|in:public,company,optional',
            'description' => 'nullable|string',
        ]);

        Holiday::create($data);
        return back()->with('success', 'Holiday created successfully.');
    }

    public function update(Request $request, Holiday $holiday)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'holiday_date' => 'required|date',
            'type' => 'required|in:public,company,optional',
            'description' => 'nullable|string',
        ]);

        $holiday->update($data);
        return back()->with('success', 'Holiday updated successfully.');
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();
        return back()->with('success', 'Holiday deleted successfully.');
    }
}

