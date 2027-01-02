<?php

namespace App\Http\Controllers;

use App\Models\BatchRoutingLog;
use App\Models\Department;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionLeftover;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeftoverController extends Controller
{
    public function index(Request $request)
    {
        $query = ProductionLeftover::with(['product', 'variant', 'department', 'batch', 'creator']);

        if (!is_all_branches()) {
            $query->where('branch_id', active_branch_id());
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('date_from')) {
            $query->whereRaw('DATE(COALESCE(leftover_date, created_at)) >= ?', [$request->date_from]);
        }

        if ($request->filled('date_to')) {
            $query->whereRaw('DATE(COALESCE(leftover_date, created_at)) <= ?', [$request->date_to]);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('leftover_no', 'like', "%{$s}%")
                    ->orWhere('batch_no', 'like', "%{$s}%")
                    ->orWhere('notes', 'like', "%{$s}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('item_name', 'like', "%{$s}%"));
            });
        }

        $leftovers = $query->orderByDesc('id')->get();

        $summaryBase = ProductionLeftover::query();
        if (!is_all_branches()) {
            $summaryBase->where('branch_id', active_branch_id());
        }

        $summary = [
            'available_entries' => (clone $summaryBase)->where('status', ProductionLeftover::STATUS_AVAILABLE)->count(),
            'available_qty'     => (float) (clone $summaryBase)
                ->where('status', ProductionLeftover::STATUS_AVAILABLE)
                ->selectRaw('COALESCE(SUM(GREATEST(qty - COALESCE(used_qty, 0), 0)), 0) as rem')
                ->value('rem'),
            'reused_entries'    => (clone $summaryBase)->where('status', ProductionLeftover::STATUS_REUSED)->count(),
            'disposed_entries'  => (clone $summaryBase)->where('status', ProductionLeftover::STATUS_DISPOSED)->count(),
        ];

        $departments = Department::active()
            ->when(!is_all_branches(), fn ($q) => $q->where(function ($qq) {
                $qq->where('branch_id', active_branch_id())->orWhereNull('branch_id');
            }))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $products = Product::with(['unit', 'variants'])->orderBy('item_name')->get();

        return view('admin_panel.leftovers.index', compact(
            'leftovers',
            'summary',
            'departments',
            'products'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date'          => 'required|date',
            'product_id'    => 'required|exists:products,id',
            'variant_id'    => 'nullable|exists:product_variants,id',
            'department_id' => 'nullable|exists:departments,id',
            'batch_id'      => 'nullable|exists:production_batches,id',
            'qty'           => 'required|numeric|min:0.001',
            'reason'        => 'required|string|max:50',
            'status'        => 'nullable|in:available,reused,disposed',
            'notes'         => 'nullable|string|max:2000',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $variantId = $validated['variant_id'] ?? null;
        $qty = (float) $validated['qty'];
        $qtyStock = ($product->unit_type === 'kg' && !$variantId) ? $qty * 1000 : $qty;

        $batch = !empty($validated['batch_id']) ? ProductionBatch::find($validated['batch_id']) : null;
        $unit = $batch?->unit ?: ($product->unit->name ?? ($product->unit_type ? strtoupper($product->unit_type) : 'Pc'));

        ProductionLeftover::create([
            'leftover_no'         => ProductionLeftover::generateLeftoverNo(),
            'leftover_date'       => $validated['date'],
            'branch_id'           => active_branch_id(),
            'department_id'       => $validated['department_id'] ?? $batch?->current_department_id,
            'batch_id'            => $batch?->id,
            'production_entry_id' => $batch?->production_entry_id,
            'product_id'          => $product->id,
            'variant_id'          => $variantId,
            'batch_no'            => $batch?->batch_no,
            'source_stage'        => $batch?->current_stage,
            'qty'                 => $qty,
            'qty_stock'           => $qtyStock,
            'unit'                => $unit,
            'reason'              => $validated['reason'],
            'status'              => $validated['status'] ?? ProductionLeftover::STATUS_AVAILABLE,
            'notes'               => $validated['notes'] ?? null,
            'created_by'          => Auth::id(),
        ]);

        return redirect()->route('leftovers.index')->with('success', 'Leftover entry saved to ledger.');
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:available,reused,disposed',
            'notes'  => 'nullable|string|max:2000',
        ]);

        $leftover = ProductionLeftover::findOrFail($id);

        if (!is_all_branches() && $leftover->branch_id && (int) $leftover->branch_id !== active_branch_id()) {
            abort(403, 'Unauthorized access.');
        }

        $leftover->status = $validated['status'];
        if ($validated['status'] === ProductionLeftover::STATUS_REUSED) {
            $leftover->used_qty = (float) $leftover->qty;
        } elseif ($validated['status'] === ProductionLeftover::STATUS_AVAILABLE && (float) ($leftover->used_qty ?? 0) >= (float) $leftover->qty) {
            $leftover->used_qty = 0;
        }
        if (!empty($validated['notes'])) {
            $leftover->notes = trim(($leftover->notes ? $leftover->notes . "\n" : '') . $validated['notes']);
        }
        $leftover->save();

        return back()->with('success', 'Leftover ' . $leftover->leftover_no . ' marked as ' . $leftover->statusLabel() . '.');
    }

    public function moveFromBatch(Request $request, $id)
    {
        $validated = $request->validate([
            'qty'           => 'required|numeric|min:0.001',
            'department_id' => 'nullable|exists:departments,id',
            'reason'        => 'nullable|string|max:50',
            'notes'         => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $batch = ProductionBatch::lockForUpdate()->findOrFail($id);

            if ($batch->status === 'completed' || (float) $batch->qty_wip <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'This batch has no remaining WIP to move to leftover.',
                ], 422);
            }

            $qty = min((float) $validated['qty'], (float) $batch->qty_wip);
            if ($qty <= 0) {
                return response()->json(['success' => false, 'message' => 'Quantity is not valid.'], 422);
            }

            $isFullMove = $qty >= (float) $batch->qty_wip - 0.0001;
            $ratio = (float) $batch->qty_total > 0 ? ($qty / (float) $batch->qty_total) : 0;
            $qtyStock = round($ratio * (float) $batch->qty_stock_total, 3);
            $departmentId = $validated['department_id'] ?? $batch->current_department_id;

            $leftover = ProductionLeftover::create([
                'leftover_no'         => ProductionLeftover::generateLeftoverNo(),
                'leftover_date'       => now()->toDateString(),
                'branch_id'           => $batch->branch_id,
                'department_id'       => $departmentId,
                'batch_id'            => $batch->id,
                'production_entry_id' => $batch->production_entry_id,
                'product_id'          => $batch->product_id,
                'variant_id'          => $batch->variant_id,
                'batch_no'            => $batch->batch_no,
                'source_stage'        => $batch->current_stage,
                'qty'                 => $qty,
                'qty_stock'           => $qtyStock,
                'unit'                => $batch->unit,
                'reason'              => $validated['reason'] ?? 'packing_remaining',
                'status'              => ProductionLeftover::STATUS_AVAILABLE,
                'notes'               => $validated['notes'] ?? null,
                'created_by'          => Auth::id(),
            ]);

            $batch->qty_wip = $isFullMove ? 0 : round((float) $batch->qty_wip - $qty, 3);
            if ($isFullMove) {
                $batch->status = 'completed';
            }
            $batch->save();

            BatchRoutingLog::create([
                'batch_id'           => $batch->id,
                'from_stage'         => $batch->current_stage,
                'to_stage'           => 'leftover',
                'from_department_id' => $departmentId,
                'to_department_id'   => $departmentId,
                'department_id'      => $departmentId,
                'qty_moved'          => $qty,
                'stock_qty_moved'    => 0,
                'remarks'            => 'Moved to Leftover Ledger (' . $leftover->leftover_no . ')'
                    . (!empty($validated['notes']) ? ' — ' . $validated['notes'] : ''),
                'moved_by'           => Auth::id(),
                'moved_at'           => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $qty . ' ' . $batch->unit . ' moved to Leftover Ledger (' . $leftover->leftover_no . ').',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Leftover move failed: ' . $e->getMessage()], 500);
        }
    }
}
