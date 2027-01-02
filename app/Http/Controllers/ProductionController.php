<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Stock;
use App\Models\RawMaterial;
use App\Models\RawMaterialStock;
use App\Models\ProductRawMaterialBom;
use App\Models\ProductVariant;
use App\Models\BatchContainer;
use App\Models\BatchCostEntry;
use App\Models\ProductionBatch;
use App\Models\BatchRoutingLog;
use App\Models\Department;
use App\Models\DepartmentRawMaterialStock;
use App\Services\ProductCostService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ProductionController extends Controller
{
    public function index()
    {
        $query = DB::table('production_entries as pe')
            ->leftJoin('users as u', 'u.id', '=', 'pe.created_by');

        if (!is_all_branches()) {
            $query->where('pe.branch_id', active_branch_id());
        }

        $entries = $query->select('pe.*', 'u.name as user_name')
            ->orderBy('pe.created_at', 'desc')
            ->get();

        if ($entries->isNotEmpty()) {
            $entryIds = $entries->pluck('id');
            $items = DB::table('production_entry_items as pei')
                ->leftJoin('products as p', 'p.id', '=', 'pei.product_id')
                ->leftJoin('product_variants as pv', 'pv.id', '=', 'pei.variant_id')
                ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
                ->whereIn('pei.production_entry_id', $entryIds)
                ->select('pei.*', 'p.item_name', 'p.unit_type', 'u.name as unit_name', 'pv.size_label', 'pv.variant_name', 'pv.size_value')
                ->get()
                ->groupBy('production_entry_id');

            foreach ($entries as $entry) {
                $entryItems = $items->get($entry->id, collect());
                $entry->items_count = $entryItems->count();

                $details = [];
                foreach ($entryItems as $item) {
                    $pName = $item->item_name ?? 'Unknown';
                    $vName = $item->size_label ?: $item->variant_name;
                    $unitName = $item->unit ?? $item->unit_name ?? 'Pc';

                    $isKg = ($item->unit_type === 'kg') || str_contains(strtolower($unitName), 'kg');

                    if ($isKg) {
                        $totalKg = floatval($item->qty_stock) / 1000;
                        $formattedQty = ($totalKg == (int)$totalKg) ? number_format($totalKg, 0) : rtrim(rtrim(number_format($totalKg, 3), '0'), '.');
                        $displayUnit = 'KG';
                    } else {
                        $qty = floatval($item->qty_stock);
                        $formattedQty = ($qty == (int)$qty) ? number_format($qty, 0) : rtrim(rtrim(number_format($qty, 3), '0'), '.');
                        $displayUnit = $unitName;
                    }

                    $str = $pName;
                    if (!empty($vName)) {
                        $str .= ' ' . $vName;
                    }
                    $str .= ' (' . $formattedQty . ' ' . $displayUnit . ')';
                    $details[] = $str;
                }

                $entry->product_details = implode(', ', $details);
            }
        }

        return view('admin_panel.production.index', compact('entries'));
    }

    public function create()
    {
        $products = Product::with(['unit', 'variants'])->orderBy('item_name')->get();
        $this->attachResolvedLabourCosts($products);
        $rawMaterials = RawMaterial::with('stock')->orderBy('name')->get();
        $containers = BatchContainer::active()->orderBy('name')->get();
        $departments = Department::active()
            ->where('branch_id', active_branch_id())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $recipes = \App\Models\Recipe::with('items.rawMaterial')->orderBy('name')->get();
        $brands = \App\Models\Brand::orderBy('name')->get();

        $availableLeftoverKg = 0;
        $availableLeftovers = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('production_leftovers')) {
            $hasUsedQty = \Illuminate\Support\Facades\Schema::hasColumn('production_leftovers', 'used_qty');
            $loQuery = \App\Models\ProductionLeftover::with(['batch', 'product', 'variant', 'department'])
                ->where('status', \App\Models\ProductionLeftover::STATUS_AVAILABLE)
                ->when($hasUsedQty, fn ($q) => $q->whereRaw('qty > COALESCE(used_qty, 0)'), fn ($q) => $q->where('qty', '>', 0))
                ->orderByDesc('leftover_date')
                ->orderByDesc('id');
            if (!is_all_branches()) {
                $loQuery->where(function ($qq) {
                    $qq->where('branch_id', active_branch_id())->orWhereNull('branch_id');
                });
            }
            $availableLeftovers = $loQuery->get();
            $availableLeftoverKg = round((float) $availableLeftovers->sum(fn ($lo) => $lo->remainingQty()), 3);
        }

        return view('admin_panel.production.create', compact('products', 'rawMaterials', 'containers', 'departments', 'recipes', 'brands', 'availableLeftoverKg', 'availableLeftovers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'production_date' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'initial_department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|array',
            'qty' => 'nullable|array',
            'recipe_id' => 'nullable|array',
            'batch_count' => 'nullable|array',
            'row_leftover_id' => 'nullable|array',
            'row_leftover_id.*' => 'nullable|integer|exists:production_leftovers,id',
            'row_leftover_qty' => 'nullable|array',
            'row_leftover_qty.*' => 'nullable|numeric|min:0',
            'use_leftover_qty' => 'nullable|array',
        ], [
            'department_id.required' => 'Select the production department first. Production happens in a department, so finished goods stay there.',
        ]);

        try {
            DB::beginTransaction();

            $currentBranchId = active_branch_id();
            // Production output stays in the production department. The form no longer
            // asks for a source or target warehouse; goods move later by department routing.
            $targetWarehouseId = null;
            $departmentId = $this->resolveDepartmentId($request, (int)$currentBranchId);

            $baseEntryNo = 'PROD-' . date('Ymd-His');
            $entryNo = $baseEntryNo;
            $suffix = 1;
            while (DB::table('production_entries')->where('entry_no', $entryNo)->exists()) {
                $entryNo = $baseEntryNo . '-' . $suffix++;
            }

            $entryId = DB::table('production_entries')->insertGetId([
                'branch_id' => $currentBranchId,
                'department_id' => $departmentId,
                'entry_no' => $entryNo,
                'production_date' => $request->production_date,
                'source' => $request->source ?? 'kitchen',
                'warehouse_id' => $targetWarehouseId,
                'notes' => $request->notes,
                'production_cost' => 0,
                'raw_material_cost' => 0,
                'labour_cost' => 0,
                'extra_cost' => 0,
                'created_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $costs = $this->syncProductionItemsAndMaterials($entryId, $request, $currentBranchId, $targetWarehouseId, true, $departmentId);

            DB::table('production_entries')->where('id', $entryId)->update([
                'raw_material_cost' => $costs['raw_material_cost'],
                'labour_cost' => $costs['labour_cost'],
                'extra_cost' => $costs['extra_cost'],
                'production_cost' => $costs['production_cost'],
                'updated_at' => now(),
            ]);

            // ── 1. Validate & deduct any previous leftover batches used in this production ──
            $totalUsedLeftoverKg = 0.0;
            $requestedLeftovers = [];

            // Inline row leftover inputs from Recipes (Multiple Batches) table
            $rowLoIds  = is_array($request->input('row_leftover_id')) ? $request->input('row_leftover_id') : [];
            $rowLoQtys = is_array($request->input('row_leftover_qty')) ? $request->input('row_leftover_qty') : [];
            foreach ($rowLoIds as $rIdx => $rawLoId) {
                $loId = (int) $rawLoId;
                $useQty = round((float) ($rowLoQtys[$rIdx] ?? 0), 3);
                if ($loId > 0 && $useQty > 0) {
                    $requestedLeftovers[$loId] = round(($requestedLeftovers[$loId] ?? 0.0) + $useQty, 3);
                }
            }

            // Legacy/modal leftover inputs (if used without inline rows)
            $useLeftovers = $request->input('use_leftover_qty', []);
            if (is_array($useLeftovers)) {
                foreach ($useLeftovers as $loId => $rawUseQty) {
                    $loId = (int) $loId;
                    $useQty = round((float) $rawUseQty, 3);
                    if ($loId > 0 && $useQty > 0) {
                        $requestedLeftovers[$loId] = round(($requestedLeftovers[$loId] ?? 0.0) + $useQty, 3);
                    }
                }
            }

            if (!empty($requestedLeftovers) && \Illuminate\Support\Facades\Schema::hasTable('production_leftovers')) {
                $hasUsedQtyCol = \Illuminate\Support\Facades\Schema::hasColumn('production_leftovers', 'used_qty');
                $hasUsageTable = \Illuminate\Support\Facades\Schema::hasTable('production_leftover_usages');

                foreach ($requestedLeftovers as $loId => $reqQty) {
                    $lo = \App\Models\ProductionLeftover::with('product')->lockForUpdate()->findOrFail($loId);

                    if (!is_all_branches() && $lo->branch_id && (int) $lo->branch_id !== (int) $currentBranchId) {
                        throw new \Exception("Selected leftover {$lo->leftover_no} does not belong to the active branch.");
                    }

                    if ($lo->status !== \App\Models\ProductionLeftover::STATUS_AVAILABLE) {
                        throw new \Exception("Leftover {$lo->leftover_no} is no longer available.");
                    }

                    $remaining = $lo->remainingQty();
                    if ($reqQty > $remaining + 0.0001) {
                        $pName = $lo->product?->item_name ?? $lo->leftover_no;
                        $unit  = $lo->unit ?: 'KG';
                        $remFmt = rtrim(rtrim(number_format($remaining, 3), '0'), '.');
                        $reqFmt = rtrim(rtrim(number_format($reqQty, 3), '0'), '.');
                        throw new \Exception("Insufficient leftover for {$pName} ({$lo->leftover_no}). Available: {$remFmt} {$unit}, requested: {$reqFmt} {$unit}.");
                    }

                    if ($hasUsedQtyCol) {
                        $newUsed = round((float) ($lo->used_qty ?? 0) + $reqQty, 3);
                        if ($newUsed >= (float) $lo->qty - 0.0001) {
                            $lo->used_qty = (float) $lo->qty;
                            $lo->status = \App\Models\ProductionLeftover::STATUS_REUSED;
                        } else {
                            $lo->used_qty = $newUsed;
                        }
                    } else {
                        $newQty = max(0, round((float) $lo->qty - $reqQty, 3));
                        $lo->qty = $newQty;
                        $lo->qty_stock = $newQty;
                        if ($newQty <= 0.0001) {
                            $lo->status = \App\Models\ProductionLeftover::STATUS_REUSED;
                        }
                    }

                    $lo->notes = trim(($lo->notes ? $lo->notes . ' | ' : '') . "Reused {$reqQty} KG in Entry #{$entryNo}");
                    $lo->save();

                    if ($hasUsageTable) {
                        \App\Models\ProductionLeftoverUsage::create([
                            'production_entry_id'    => $entryId,
                            'production_leftover_id' => $lo->id,
                            'qty_used'               => $reqQty,
                            'unit'                   => $lo->unit ?: 'KG',
                            'notes'                  => "Reused in Entry #{$entryNo}",
                            'created_by'             => Auth::id(),
                        ]);
                    }

                    $totalUsedLeftoverKg = round($totalUsedLeftoverKg + $reqQty, 3);
                }
            }

            // ── 2. Self Packing: Save Remaining KG as Available Leftover & Damage as Disposed ──
            $leftoverSavedMsg = '';
            if ($request->input('batch_action_mode') === 'self_packing' && \Illuminate\Support\Facades\Schema::hasTable('production_leftovers')) {
                $totalRecipeKg = 0.0;
                $recipeIds = is_array($request->recipe_id) ? $request->recipe_id : [];
                $batchCounts = is_array($request->batch_count) ? $request->batch_count : [];
                foreach ($recipeIds as $idx => $rid) {
                    if (!$rid) continue;
                    $bCount = max(0, (float) ($batchCounts[$idx] ?? 0));
                    if ($bCount <= 0) continue;
                    $rcp = \App\Models\Recipe::find((int) $rid);
                    if ($rcp) {
                        $totalRecipeKg += ((float) $rcp->batch_weight_kg) * $bCount;
                    }
                }
                $totalAvailableKg = $totalRecipeKg + $totalUsedLeftoverKg;

                // Support both multi-row array inputs (sp_brand_id[], sp_recipe_ref[], ...) and legacy single inputs
                $spBrands   = is_array($request->sp_brand_id) ? $request->sp_brand_id : [$request->input('sp_brand_id')];
                $spRecipes  = is_array($request->sp_recipe_ref) ? $request->sp_recipe_ref : [$request->input('sp_recipe_ref', 'all')];
                $spBagWts   = is_array($request->sp_bag_weight_kg) ? $request->sp_bag_weight_kg : [$request->input('sp_bag_weight_kg', 0)];
                $spBagCnts  = is_array($request->sp_bags_count) ? $request->sp_bags_count : [$request->input('sp_bags_count', 0)];
                $spDamages  = is_array($request->sp_damage_qty) ? $request->sp_damage_qty : [$request->input('sp_damage_qty', 0)];

                $packedKg = 0.0;
                $damageKg = 0.0;
                $spSummaryParts = [];
                $spDamageParts  = [];

                $brandIdsClean = array_values(array_filter(array_map('intval', $spBrands)));
                $brandsMap = !empty($brandIdsClean)
                    ? \App\Models\Brand::whereIn('id', $brandIdsClean)->pluck('name', 'id')
                    : collect();

                $recipeIdsClean = array_values(array_filter(array_map('intval', $recipeIds)));
                $recipesMap = !empty($recipeIdsClean)
                    ? \App\Models\Recipe::whereIn('id', $recipeIdsClean)->pluck('name', 'id')
                    : collect();

                $rowCount = max(count($spBrands), count($spBagWts), count($spBagCnts), count($spDamages));
                for ($si = 0; $si < $rowCount; $si++) {
                    $bWt   = max(0, (float) ($spBagWts[$si] ?? 0));
                    $bCnt  = max(0, (int) ($spBagCnts[$si] ?? 0));
                    $rDmg  = max(0, round((float) ($spDamages[$si] ?? 0), 3));
                    $rPack = round($bWt * $bCnt, 3);
                    if ($rPack <= 0 && $rDmg <= 0) continue;

                    $bId   = (int) ($spBrands[$si] ?? 0);
                    $bName = $bId ? ($brandsMap[$bId] ?? '') : '';
                    $ref   = (string) ($spRecipes[$si] ?? 'all');
                    $rLabel = 'All Recipes';
                    if ($ref === 'leftover') {
                        $rLabel = 'Reused Leftover';
                    } elseif (preg_match('/^row_\d+_(\d+)$/', $ref, $m)) {
                        $rLabel = $recipesMap[(int)$m[1]] ?? ('Recipe #' . $m[1]);
                    }

                    $packedKg += $rPack;
                    $damageKg += $rDmg;

                    if ($rPack > 0) {
                        $spSummaryParts[] = ($bName ?: 'No Brand') . " [{$rLabel}]: {$bCnt} bags x {$bWt} KG";
                    }
                    if ($rDmg > 0) {
                        $spDamageParts[] = ($bName ?: 'No Brand') . " [{$rLabel}]: {$rDmg} KG";
                    }
                }

                $packedKg    = round($packedKg, 3);
                $damageKg    = round($damageKg, 3);
                $remainingKg = max(0, round($totalAvailableKg - $packedKg - $damageKg, 3));

                $fallbackProductId = null;
                $firstRecipeId = collect($recipeIds)->filter()->first();
                if ($firstRecipeId) {
                    $firstRecipe = \App\Models\Recipe::find((int) $firstRecipeId);
                    if ($firstRecipe && !empty($firstRecipe->product_id)) {
                        $fallbackProductId = (int) $firstRecipe->product_id;
                    }
                }
                if (!$fallbackProductId) {
                    $fallbackProductId = (int) (\App\Models\Product::value('id') ?? 0);
                }

                if ($damageKg > 0 && $fallbackProductId > 0) {
                    \App\Models\ProductionLeftover::create([
                        'leftover_no'         => \App\Models\ProductionLeftover::generateLeftoverNo(),
                        'branch_id'           => $currentBranchId,
                        'production_entry_id' => $entryId,
                        'product_id'          => $fallbackProductId,
                        'department_id'       => $departmentId,
                        'leftover_date'       => $request->production_date ?: now()->toDateString(),
                        'unit'                => 'KG',
                        'qty'                 => $damageKg,
                        'qty_stock'           => $damageKg,
                        'reason'              => 'wastage',
                        'status'              => \App\Models\ProductionLeftover::STATUS_DISPOSED,
                        'notes'               => "Self Packing Damage ({$entryNo}" . (!empty($spDamageParts) ? ' • ' . implode('; ', $spDamageParts) : '') . ")",
                        'created_by'          => Auth::id(),
                    ]);
                }

                if ($remainingKg > 0 && $fallbackProductId > 0) {
                    $newLo = \App\Models\ProductionLeftover::create([
                        'leftover_no'         => \App\Models\ProductionLeftover::generateLeftoverNo(),
                        'branch_id'           => $currentBranchId,
                        'production_entry_id' => $entryId,
                        'product_id'          => $fallbackProductId,
                        'department_id'       => $departmentId,
                        'leftover_date'       => $request->production_date ?: now()->toDateString(),
                        'unit'                => 'KG',
                        'qty'                 => $remainingKg,
                        'qty_stock'           => $remainingKg,
                        'reason'              => 'packing_remaining',
                        'status'              => \App\Models\ProductionLeftover::STATUS_AVAILABLE,
                        'notes'               => "Self Packing Remaining ({$entryNo}" . (!empty($spSummaryParts) ? ' • ' . implode('; ', $spSummaryParts) : '') . ")",
                        'created_by'          => Auth::id(),
                    ]);
                    $leftoverSavedMsg = " Remaining {$remainingKg} KG saved to Leftover ({$newLo->leftover_no}).";
                }
            }

            DB::commit();
            return redirect()->route('production.index')->with('success', 'Production entry saved with raw material & labour costing!' . $leftoverSavedMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Error: ' . $e->getMessage()]);
        }
    }

    public function edit($id)
    {
        $entry = DB::table('production_entries')->where('id', $id)->first();
        if (!$entry) abort(404);

        $items = DB::table('production_entry_items as pei')
            ->leftJoin('products as p', 'p.id', '=', 'pei.product_id')
            ->where('pei.production_entry_id', $id)
            ->select('pei.*', 'p.item_name', 'p.item_code', 'p.unit_type')
            ->get();

        $rawMaterialUsage = DB::table('production_raw_material_usage as rmu')
            ->leftJoin('raw_materials as rm', 'rm.id', '=', 'rmu.raw_material_id')
            ->where('rmu.production_entry_id', $id)
            ->select('rmu.*', 'rm.conversion_factor')
            ->get();

        $products = Product::with(['unit', 'variants'])->orderBy('item_name')->get();
        $this->attachResolvedLabourCosts($products);
        $rawMaterials = RawMaterial::with('stock')->orderBy('name')->get();

        $departments = Department::active()
            ->where('branch_id', active_branch_id())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin_panel.production.edit', compact('entry', 'items', 'products', 'rawMaterials', 'rawMaterialUsage', 'departments'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'production_date' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'initial_department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|array',
            'qty' => 'nullable|array',
            'recipe_id' => 'nullable|array',
            'batch_count' => 'nullable|array',
            'row_leftover_id' => 'nullable|array',
            'row_leftover_id.*' => 'nullable|integer|exists:production_leftovers,id',
            'row_leftover_qty' => 'nullable|array',
            'row_leftover_qty.*' => 'nullable|numeric|min:0',
            'use_leftover_qty' => 'nullable|array',
        ], [
            'department_id.required' => 'Select the production department first. Production happens in a department, so finished goods stay there.',
        ]);

        try {
            DB::beginTransaction();
            $currentBranchId = active_branch_id();

            // Fetch old production entry header BEFORE update to get old warehouse_id & branch_id
            $oldEntryHeader = DB::table('production_entries')->where('id', $id)->first();
            $oldWarehouseId = $oldEntryHeader ? $oldEntryHeader->warehouse_id : null;
            // No warehouse field on the form any more: keep the stored location so the
            // old stock reversal and the new stock add hit the same place.
            $targetWarehouseId = $oldWarehouseId;
            $oldBranchId = $oldEntryHeader ? ($oldEntryHeader->branch_id ?? $currentBranchId) : $currentBranchId;

            // 1. Reverse old finished goods stock from OLD warehouse/branch location
            $oldItems = DB::table('production_entry_items')->where('production_entry_id', $id)->get();
            foreach ($oldItems as $oi) {
                $stockQuery = Stock::where('product_id', $oi->product_id)
                    ->where('branch_id', $oldBranchId);

                if (!empty($oldWarehouseId)) {
                    $stockQuery->where('warehouse_id', $oldWarehouseId);
                } else {
                    $stockQuery->whereNull('warehouse_id');
                }

                if ($oi->variant_id) {
                    $stockQuery->where('variant_id', $oi->variant_id);
                    $deductStock = (float)$oi->qty_entered;
                } else {
                    $stockQuery->whereNull('variant_id');
                    $deductStock = (float)$oi->qty_stock;
                }

                $stock = $stockQuery->first();
                if ($stock) {
                    $stock->qty -= $deductStock;
                    $stock->save();
                }
            }

            // 2. Reverse old raw material / product ingredient stock from OLD warehouse/branch location
            $oldRmUsage = DB::table('production_raw_material_usage')->where('production_entry_id', $id)->get();
            foreach ($oldRmUsage as $rmu) {
                if ($rmu->ingredient_product_id) {
                    $pModel = Product::find($rmu->ingredient_product_id);
                    $isKg = $pModel && ($pModel->unit_type === 'kg');
                    $addStockQty = $isKg ? ($rmu->qty_used * 1000) : $rmu->qty_used;

                    $prodStockQuery = Stock::where('product_id', $rmu->ingredient_product_id)
                        ->where('branch_id', $oldBranchId)
                        ->whereNull('variant_id');

                    if (!empty($oldWarehouseId)) {
                        $prodStockQuery->where('warehouse_id', $oldWarehouseId);
                    } else {
                        $prodStockQuery->whereNull('warehouse_id');
                    }

                    $prodStock = $prodStockQuery->first();
                    if ($prodStock) {
                        $prodStock->qty += $addStockQty;
                        $prodStock->save();
                    } else {
                        Stock::create([
                            'product_id' => $rmu->ingredient_product_id,
                            'branch_id' => $oldBranchId,
                            'warehouse_id' => $oldWarehouseId,
                            'variant_id' => null,
                            'qty' => $addStockQty,
                        ]);
                    }
                } elseif ($rmu->raw_material_id) {
                    if (($rmu->stock_source ?? 'warehouse') === 'department' && !empty($rmu->department_id)) {
                        $deptStock = DepartmentRawMaterialStock::firstOrCreate(
                            [
                                'raw_material_id' => $rmu->raw_material_id,
                                'department_id' => $rmu->department_id,
                                'branch_id' => $oldBranchId,
                            ],
                            ['qty' => 0]
                        );
                        $deptStock->qty += $rmu->qty_used;
                        $deptStock->save();
                    } elseif (!empty($oldWarehouseId)) {
                        $rmStock = RawMaterialStock::firstOrCreate(
                            [
                                'raw_material_id' => $rmu->raw_material_id,
                                'warehouse_id' => $oldWarehouseId,
                            ],
                            [
                                'branch_id' => $oldBranchId,
                                'qty' => 0
                            ]
                        );
                        $rmStock->qty += $rmu->qty_used;
                        $rmStock->save();
                    } else {
                        $rmStock = RawMaterialStock::firstOrCreate(
                            [
                                'raw_material_id' => $rmu->raw_material_id,
                                'warehouse_id' => null,
                                'branch_id' => $oldBranchId,
                            ],
                            ['qty' => 0]
                        );
                        $rmStock->qty += $rmu->qty_used;
                        $rmStock->save();
                    }
                }
            }

            // 3. Delete old items + raw material usage
            DB::table('production_entry_items')->where('production_entry_id', $id)->delete();
            DB::table('production_raw_material_usage')->where('production_entry_id', $id)->delete();

            // 4. Re-insert items, RM consumption & compute RM + Labour costs
            $departmentId = $this->resolveDepartmentId($request, (int)$currentBranchId);
            $costs = $this->syncProductionItemsAndMaterials((int)$id, $request, $currentBranchId, $targetWarehouseId, false, $departmentId);

            // 5. Update entry header
            DB::table('production_entries')->where('id', $id)->update([
                'production_date' => $request->production_date,
                'department_id' => $departmentId,
                'source' => $oldEntryHeader->source ?? 'kitchen',
                'warehouse_id' => $targetWarehouseId,
                'notes' => $request->notes,
                'raw_material_cost' => $costs['raw_material_cost'],
                'labour_cost' => $costs['labour_cost'],
                'extra_cost' => $costs['extra_cost'],
                'production_cost' => $costs['production_cost'],
                'updated_at' => now(),
            ]);

            DB::commit();
            return redirect()->route('production.index')->with('success', 'Production entry updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors('Error: ' . $e->getMessage());
        }
    }

    private function recordProductionCosts(ProductionBatch $batch, ?int $departmentId, int $sourceId, float $materialCost, float $labourCost, float $extraCost): void
    {
        $rows = [
            'material' => $materialCost,
            'labour'   => $labourCost,
            'extra'    => $extraCost,
        ];

        foreach ($rows as $costType => $amount) {
            if ($amount <= 0) {
                continue;
            }

            BatchCostEntry::create([
                'batch_id'     => $batch->id,
                'department_id'=> $departmentId,
                'cost_type'    => $costType,
                'amount'       => round($amount, 4),
                'notes'        => 'Production input cost',
                'source_type'  => 'production_entry_item',
                'source_id'    => $sourceId,
                'created_by'   => Auth::id(),
            ]);
        }
    }

    private function attachResolvedLabourCosts($products): void
    {
        $costService = app(ProductCostService::class);
        foreach ($products as $p) {
            $p->resolved_labour_cost = $costService->resolveLabourCost($p, null);
            foreach ($p->variants as $v) {
                $v->resolved_labour_cost = $costService->resolveLabourCost($p, $v);
            }
        }
    }

    private function resolveDepartmentId(Request $request, int $currentBranchId): ?int
    {
        if (!$request->filled('department_id')) {
            return null;
        }

        $department = Department::findOrFail((int) $request->department_id);

        if ($department->branch_id && (int) $department->branch_id !== $currentBranchId) {
            throw new \Exception('Selected production department does not belong to the active branch.');
        }

        if (!$department->is_active) {
            throw new \Exception('Selected production department is inactive.');
        }

        return (int) $department->id;
    }

    /**
     * Persist finished goods, raw material usage, and per-item/batch RM + labour costs.
     */
    private function syncProductionItemsAndMaterials(int $entryId, Request $request, $currentBranchId, ?int $targetWarehouseId, bool $isCreate = false, ?int $departmentId = null): array
    {
        $costService = app(ProductCostService::class);

        // 1. Insert raw material / product ingredient usage & deduct stock, summing total RM cost
        $totalRmCost = 0.0;
        if ($request->has('rm_id')) {
            foreach (($request->rm_id ?? []) as $ri => $rmId) {
                if (!$rmId) continue;
                $qtyUsed = (float)($request->rm_qty[$ri] ?? 0);
                if ($qtyUsed <= 0) continue;

                $costPerUnit = (float)($request->rm_cost[$ri] ?? 0);
                $rmType = $request->rm_type[$ri] ?? 'rm';
                if ($costPerUnit <= 0) {
                    if ($rmType === 'product') {
                        $pModel = Product::find($rmId);
                        $costPerUnit = (float)($pModel->price ?? 0);
                    } else {
                        $rmModel = RawMaterial::find($rmId);
                        $costPerUnit = $rmModel ? (float)$rmModel->lastPurchaseCost() : 0;
                    }
                }
                $factor = isset($request->rm_factor[$ri]) ? (float)$request->rm_factor[$ri] : 1;
                if ($factor <= 0) $factor = 1;

                // When production happens inside a department, raw materials are consumed
                // from what was issued to that department. Cost comes from department stock
                // (weighted issue rate) when it is available, else existing request rate.
                $deptStock = null;
                if ($departmentId && $rmType !== 'product') {
                    $deptStock = DepartmentRawMaterialStock::where('raw_material_id', $rmId)
                        ->where('department_id', $departmentId)
                        ->where('branch_id', $currentBranchId)
                        ->lockForUpdate()
                        ->first();

                    if ((float)($deptStock->avg_rate ?? 0) > 0) {
                        $costPerUnit = (float)$deptStock->avg_rate;
                    }

                    $availableStock = $deptStock ? (float)$deptStock->qty : 0;
                    if ($availableStock + 0.0001 < $qtyUsed) {
                        $materialName = RawMaterial::find($rmId)?->name ?? ('Material #' . $rmId);
                        throw new \Exception(
                            'Insufficient department stock for ' . $materialName . '. Available: '
                            . number_format($availableStock, 4) . ', required: ' . number_format($qtyUsed, 4)
                            . '. Please issue raw material to the department first.'
                        );
                    }
                }

                $rowRmCost = $qtyUsed * ($costPerUnit / $factor);
                $totalRmCost += $rowRmCost;

                if ($rmType === 'product') {
                    DB::table('production_raw_material_usage')->insert([
                        'production_entry_id' => $entryId,
                        'raw_material_id' => null,
                        'ingredient_product_id' => $rmId,
                        'qty_used' => $qtyUsed,
                        'cost_per_unit' => $costPerUnit,
                        'total_cost' => $rowRmCost,
                        'branch_id' => $currentBranchId,
                        'department_id' => $departmentId,
                        'stock_source' => $departmentId ? 'department' : 'warehouse',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $pModel = Product::find($rmId);
                    $isKg = $pModel && ($pModel->unit_type === 'kg');
                    $deductStockQty = $isKg ? ($qtyUsed * 1000) : $qtyUsed;

                    $prodStock = Stock::firstOrCreate(
                        [
                            'product_id' => $rmId,
                            'branch_id' => $currentBranchId,
                            'warehouse_id' => $targetWarehouseId,
                            'variant_id' => null,
                        ],
                        ['qty' => 0]
                    );
                    $prodStock->qty -= $deductStockQty;
                    $prodStock->save();
                } else {
                    DB::table('production_raw_material_usage')->insert([
                        'production_entry_id' => $entryId,
                        'raw_material_id' => $rmId,
                        'ingredient_product_id' => null,
                        'qty_used' => $qtyUsed,
                        'cost_per_unit' => $costPerUnit,
                        'total_cost' => $rowRmCost,
                        'branch_id' => $currentBranchId,
                        'department_id' => $departmentId,
                        'stock_source' => $departmentId ? 'department' : 'warehouse',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($departmentId) {
                        $deptStock->qty = max(0, (float)$deptStock->qty - $qtyUsed);
                        $deptStock->save();
                    } elseif ($targetWarehouseId) {
                        $rmStock = RawMaterialStock::firstOrCreate(
                            [
                                'raw_material_id' => $rmId,
                                'warehouse_id' => $targetWarehouseId,
                            ],
                            [
                                'branch_id' => $currentBranchId,
                                'qty' => 0
                            ]
                        );
                        $rmStock->qty -= $qtyUsed;
                        $rmStock->save();
                    } else {
                        $rmStock = RawMaterialStock::firstOrCreate(
                            [
                                'raw_material_id' => $rmId,
                                'warehouse_id' => null,
                                'branch_id' => $currentBranchId,
                            ],
                            ['qty' => 0]
                        );
                        $rmStock->qty -= $qtyUsed;
                        $rmStock->save();
                    }
                }
            }
        }

        // 2. Collect produced finished items, calculate labour & extra costs, and update finished stock
        $preparedItems = [];
        $totalLabourCost = 0.0;
        $totalExtraCost = 0.0;

        foreach (($request->product_id ?? []) as $index => $productId) {
            $qtyTyped = (float)($request->qty[$index] ?? 0);
            if ($qtyTyped <= 0) continue;

            $variantId = $request->variant_id[$index] ?? null;
            if ($variantId === '') $variantId = null;

            $product = Product::with(['unit', 'bom.rawMaterial', 'bom.ingredientProduct', 'variants'])->find($productId);
            if (!$product) continue;

            $vModel = $variantId ? ProductVariant::find($variantId) : null;

            $unitName = strtolower($product->unit->name ?? '');
            $prodName = strtolower($product->item_name);
            $isGram = str_contains($unitName, 'gram') || str_contains($unitName, 'gm') ||
                      str_contains($prodName, 'gram') || str_contains($prodName, ' gm') ||
                      $product->unit_type === 'kg';

            $qtyStock = $qtyTyped;
            $dbVariantId = $variantId;

            if ($isGram) {
                if ($vModel) {
                    $kgSize = floatval($vModel->size_value);
                    if ($vModel->size_unit === 'kg') {
                        $qtyStock = ($kgSize * $qtyTyped * 1000);
                    } else {
                        $qtyStock = ($kgSize * $qtyTyped);
                    }
                } else {
                    $qtyStock = $qtyTyped * 1000;
                }
            }

            // Resolve labour cost (form input override -> default configured rate)
            $hasPerPcInput = $request->has("item_labour_per_pc.$index") && $request->item_labour_per_pc[$index] !== null && $request->item_labour_per_pc[$index] !== '';
            $hasTotalInput = $request->has("item_labour_total.$index") && $request->item_labour_total[$index] !== null && $request->item_labour_total[$index] !== '';

            $labourPerPc = $hasPerPcInput
                ? max(0, round((float)$request->item_labour_per_pc[$index], 2))
                : $costService->resolveLabourCost($product, $vModel);

            if ($hasTotalInput) {
                $itemLabourTotal = max(0, round((float)$request->item_labour_total[$index], 2));
                $labourPerPc = $qtyTyped > 0 ? round($itemLabourTotal / $qtyTyped, 2) : $labourPerPc;
            } else {
                $itemLabourTotal = round($qtyTyped * $labourPerPc, 2);
            }
            $totalLabourCost += $itemLabourTotal;

            $itemExtraCost = max(0, round((float)($request->item_cost[$index] ?? 0), 2));
            $itemExtraRemark = trim((string)($request->item_extra_remark[$index] ?? ''));
            $totalExtraCost += $itemExtraCost;

            // Compute expected BOM RM weight for proportional RM allocation across multiple items in one batch
            $bomWeight = 0.0;
            $breakdown = $costService->buildBomCostBreakdown(collect([$product]));
            $vKey = $product->id . '_' . ($variantId ?: 0);
            $pKey = $product->id . '_0';
            $unitBomMat = (float)($breakdown['material'][$vKey] ?? $breakdown['material'][$pKey] ?? 0);
            if ($unitBomMat > 0) {
                $bomWeight = $unitBomMat * $qtyTyped;
            }

            $preparedItems[] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'unit' => $product->unit->name ?? ($product->unit_type ? strtoupper($product->unit_type) : 'Pc'),
                'qty_entered' => $qtyTyped,
                'qty_stock' => $qtyStock,
                'labour_cost_per_pc' => $labourPerPc,
                'total_labour_cost' => $itemLabourTotal,
                'extra_cost' => $itemExtraCost,
                'extra_cost_remark' => $itemExtraRemark !== '' ? $itemExtraRemark : null,
                'material_cost' => 0,
                'notes' => $request->item_note[$index] ?? null,
                'bom_weight' => $bomWeight,
            ];

            // Update Stock (target selected warehouse, only immediately if direct mode or editing)
            $qtyToAdd = $qtyTyped;
            if (!$dbVariantId && $isGram) {
                $qtyToAdd = $qtyStock; // in grams for loose product
            }

            $preparedItems[count($preparedItems) - 1]['qty_to_add'] = $qtyToAdd;

            $routingMode = $isCreate ? $request->input('routing_mode', 'wip') : 'direct';

            if ($routingMode === 'direct') {
                $stockQuery = Stock::where('product_id', $productId)
                    ->where('branch_id', $currentBranchId);

                if ($targetWarehouseId) {
                    $stockQuery->where('warehouse_id', $targetWarehouseId);
                } else {
                    $stockQuery->whereNull('warehouse_id');
                }

                if ($dbVariantId) {
                    $stockQuery->where('variant_id', $dbVariantId);
                } else {
                    $stockQuery->whereNull('variant_id');
                }

                $stock = $stockQuery->first();
                if ($stock) {
                    $stock->qty += $qtyToAdd;
                    $stock->save();
                } else {
                    Stock::create([
                        'product_id' => $productId,
                        'variant_id' => $dbVariantId,
                        'branch_id' => $currentBranchId,
                        'warehouse_id' => $targetWarehouseId,
                        'qty' => $qtyToAdd,
                    ]);
                }
            }
        }

        // 3. Allocate batch RM cost across prepared items and insert production_entry_items
        $totalRmRounded = round($totalRmCost, 2);
        $totalBomWeight = array_sum(array_column($preparedItems, 'bom_weight'));
        $totalQtyWeight = array_sum(array_column($preparedItems, 'qty_entered'));
        $itemCount = count($preparedItems);
        $allocatedSum = 0.0;

        foreach ($preparedItems as $idx => $pi) {
            if ($idx === $itemCount - 1) {
                $rmShare = round($totalRmRounded - $allocatedSum, 2);
            } elseif ($totalBomWeight > 0) {
                $rmShare = round($totalRmRounded * ($pi['bom_weight'] / $totalBomWeight), 2);
                $allocatedSum += $rmShare;
            } elseif ($totalQtyWeight > 0) {
                $rmShare = round($totalRmRounded * ($pi['qty_entered'] / $totalQtyWeight), 2);
                $allocatedSum += $rmShare;
            } else {
                $rmShare = 0.0;
            }

            $preparedItems[$idx]['material_cost'] = $rmShare;
            $pi['material_cost'] = $rmShare;

            $entryItemId = DB::table('production_entry_items')->insertGetId([
                'production_entry_id' => $entryId,
                'product_id' => $pi['product_id'],
                'variant_id' => $pi['variant_id'],
                'branch_id' => $currentBranchId,
                'unit' => $pi['unit'],
                'qty_entered' => $pi['qty_entered'],
                'qty_stock' => $pi['qty_stock'],
                'labour_cost_per_pc' => $pi['labour_cost_per_pc'],
                'total_labour_cost' => $pi['total_labour_cost'],
                'extra_cost' => $pi['extra_cost'],
                'extra_cost_remark' => $pi['extra_cost_remark'],
                'rm_cost' => $rmShare,
                'total_cost' => round($rmShare + $pi['total_labour_cost'] + $pi['extra_cost'], 2),
                'notes' => $pi['notes'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($isCreate) {
                $routingMode = $request->input('routing_mode', 'wip');
                $containerId = $request->filled('container_id') ? (int)$request->container_id : null;
                $containerQty = $request->filled('container_qty') ? (int)$request->container_qty : null;
                $qtyToAdd = (float)($pi['qty_to_add'] ?? $pi['qty_entered']);

                // Configurable department routing + actual batch costing (Step 4)
                $initialDepartmentId = $request->filled('initial_department_id')
                    ? (int) $request->initial_department_id
                    : $departmentId;

                $initialDepartment = $initialDepartmentId ? Department::find($initialDepartmentId) : null;
                if ($initialDepartment && $initialDepartment->branch_id && (int) $initialDepartment->branch_id !== (int) $currentBranchId) {
                    throw new \Exception('Selected first department does not belong to the active branch.');
                }

                // Stage is derived from the department type, not from a fixed preset list.
                $initialStage = match ($initialDepartment?->type) {
                    Department::TYPE_PACKAGING => ProductionBatch::STAGE_PACKING,
                    Department::TYPE_FINISHING => ProductionBatch::STAGE_FINISHING,
                    default                   => ProductionBatch::STAGE_FLOOR_HOLD,
                };

                $materialCost = round((float)($pi['material_cost'] ?? 0), 4);
                $labourCost = round((float)($pi['total_labour_cost'] ?? 0), 4);
                $extraCost = round((float)($pi['extra_cost'] ?? 0), 4);
                $totalCost = round($materialCost + $labourCost + $extraCost, 4);
                $qtyTotal = (float)($pi['qty_entered'] ?? 0);
                $costPerUnit = $qtyTotal > 0 ? round($totalCost / $qtyTotal, 4) : 0;

                if ($routingMode === 'direct') {
                    $batch = ProductionBatch::create([
                        'branch_id'                => $currentBranchId,
                        'production_entry_id'      => $entryId,
                        'production_entry_item_id' => $entryItemId,
                        'batch_no'                 => ProductionBatch::generateBatchNo(),
                        'product_id'               => $pi['product_id'],
                        'variant_id'               => $pi['variant_id'],
                        'warehouse_id'             => $targetWarehouseId,
                        'produced_date'            => $request->production_date,
                        'unit'                     => $pi['unit'],
                        'qty_total'                => $pi['qty_entered'],
                        'qty_stock_total'          => $qtyToAdd,
                        'qty_wip'                  => 0,
                        'qty_warehouse'            => $pi['qty_entered'],
                        'qty_stock_warehouse'      => $qtyToAdd,
                        'current_stage'            => ProductionBatch::STAGE_WAREHOUSE,
                        'current_department_id'    => $initialDepartmentId,
                        'material_cost'            => $materialCost,
                        'labour_cost'              => $labourCost,
                        'extra_cost'               => $extraCost,
                        'department_costs'         => 0,
                        'total_cost'               => $totalCost,
                        'cost_per_unit'            => $costPerUnit,
                        'container_id'             => $containerId,
                        'container_qty'            => $containerQty,
                        'status'                   => 'completed',
                        'notes'                    => $pi['notes'] ?? $request->notes,
                        'created_by'               => Auth::id(),
                    ]);

                    BatchRoutingLog::create([
                        'batch_id'        => $batch->id,
                        'from_stage'      => null,
                        'to_stage'        => ProductionBatch::STAGE_WAREHOUSE,
                        'from_department_id' => $initialDepartmentId,
                        'to_department_id'   => null,
                        'department_id'      => $initialDepartmentId,
                        'container_id'    => $containerId,
                        'container_qty'   => $containerQty,
                        'qty_moved'       => $pi['qty_entered'],
                        'stock_qty_moved' => $qtyToAdd,
                        'warehouse_id'    => $targetWarehouseId,
                        'remarks'         => 'Direct to Warehouse on Production',
                        'moved_by'        => Auth::id(),
                        'moved_at'        => now(),
                    ]);

                    $this->recordProductionCosts($batch, $initialDepartmentId, (int)$entryItemId, $materialCost, $labourCost, $extraCost);

                    // Direct-to-stock output: merge accumulated production cost into stock cost_price.
                    $addedStockQty = (float)($pi['qty_to_add'] ?? $pi['qty_entered'] ?? 0);
                    if ($addedStockQty > 0 && $totalCost > 0) {
                        $directStockQuery = Stock::where('product_id', $pi['product_id'])
                            ->where('branch_id', $currentBranchId);

                        if ($targetWarehouseId) {
                            $directStockQuery->where('warehouse_id', $targetWarehouseId);
                        } else {
                            $directStockQuery->whereNull('warehouse_id');
                        }

                        if ($pi['variant_id']) {
                            $directStockQuery->where('variant_id', $pi['variant_id']);
                        } else {
                            $directStockQuery->whereNull('variant_id');
                        }

                        $directStock = $directStockQuery->first();
                        if ($directStock) {
                            $currentStockQty = (float) $directStock->qty;
                            $oldStockQty = max(0, $currentStockQty - $addedStockQty);
                            $oldStockCost = (float) ($directStock->cost_price ?? 0);
                            $incomingStockCost = $totalCost / $addedStockQty;

                            if ($currentStockQty > 0) {
                                $directStock->cost_price = round(
                                    (($oldStockQty * $oldStockCost) + ($addedStockQty * $incomingStockCost)) / $currentStockQty,
                                    4
                                );
                                $directStock->save();
                            }
                        }
                    }
                } else {
                    $batch = ProductionBatch::create([
                        'branch_id'                => $currentBranchId,
                        'production_entry_id'      => $entryId,
                        'production_entry_item_id' => $entryItemId,
                        'batch_no'                 => ProductionBatch::generateBatchNo(),
                        'product_id'               => $pi['product_id'],
                        'variant_id'               => $pi['variant_id'],
                        'warehouse_id'             => $targetWarehouseId,
                        'produced_date'            => $request->production_date,
                        'unit'                     => $pi['unit'],
                        'qty_total'                => $pi['qty_entered'],
                        'qty_stock_total'          => $qtyToAdd,
                        'qty_wip'                  => $pi['qty_entered'],
                        'qty_warehouse'            => 0,
                        'qty_stock_warehouse'      => 0,
                        'current_stage'            => $initialStage,
                        'current_department_id'    => $initialDepartmentId,
                        'material_cost'            => $materialCost,
                        'labour_cost'              => $labourCost,
                        'extra_cost'               => $extraCost,
                        'department_costs'         => 0,
                        'total_cost'               => $totalCost,
                        'cost_per_unit'            => $costPerUnit,
                        'container_id'             => $containerId,
                        'container_qty'            => $containerQty,
                        'status'                   => 'in_progress',
                        'notes'                    => $pi['notes'] ?? $request->notes,
                        'created_by'               => Auth::id(),
                    ]);

                    BatchRoutingLog::create([
                        'batch_id'        => $batch->id,
                        'from_stage'      => null,
                        'to_stage'        => $initialStage,
                        'from_department_id' => null,
                        'to_department_id'   => $initialDepartmentId,
                        'department_id'      => $initialDepartmentId,
                        'container_id'    => $containerId,
                        'container_qty'   => $containerQty,
                        'qty_moved'       => $pi['qty_entered'],
                        'stock_qty_moved' => 0,
                        'warehouse_id'    => $targetWarehouseId,
                        'remarks'         => 'Produced & held in WIP (' . $batch->stageLabel($initialStage) . ')',
                        'moved_by'        => Auth::id(),
                        'moved_at'        => now(),
                    ]);

                    $this->recordProductionCosts($batch, $initialDepartmentId, (int)$entryItemId, $materialCost, $labourCost, $extraCost);
                }
            }
        }

        $totalLabourRounded = round($totalLabourCost, 2);
        $totalExtraRounded = round($totalExtraCost, 2);
        $totalProdCost = round($totalRmRounded + $totalLabourRounded + $totalExtraRounded, 2);

        return [
            'raw_material_cost' => $totalRmRounded,
            'labour_cost' => $totalLabourRounded,
            'extra_cost' => $totalExtraRounded,
            'production_cost' => $totalProdCost,
        ];
    }

    public function gatepass($id)
    {
        $entry = DB::table('production_entries as pe')
            ->leftJoin('users as u', 'u.id', '=', 'pe.created_by')
            ->where('pe.id', $id)
            ->select('pe.*', 'u.name as user_name')
            ->first();

        if (!$entry) abort(404);

        $items = DB::table('production_entry_items as pei')
            ->leftJoin('products as p', 'p.id', '=', 'pei.product_id')
            ->leftJoin('product_variants as pv', 'pv.id', '=', 'pei.variant_id')
            ->where('pei.production_entry_id', $id)
            ->select('pei.*', 'p.item_name', 'p.item_code', 'p.unit_type', 'pv.size_label', 'pv.variant_name')
            ->get();

        $rawMaterialUsage = DB::table('production_raw_material_usage as rmu')
            ->leftJoin('raw_materials as rm', 'rm.id', '=', 'rmu.raw_material_id')
            ->leftJoin('products as p', 'p.id', '=', 'rmu.ingredient_product_id')
            ->where('rmu.production_entry_id', $id)
            ->select('rmu.*', 'rm.name as rm_name', 'rm.unit', 'p.item_name as p_name', 'p.item_code as p_code')
            ->get();

        return view('admin_panel.production.gatepass', compact('entry', 'items', 'rawMaterialUsage'));
    }

    public function getBomRawMaterials($id, Request $request)
    {
        $variantId = $request->query('variant_id');

        $bom = collect();
        if (!empty($variantId)) {
            $bom = ProductRawMaterialBom::with(['rawMaterial', 'ingredientProduct'])
                ->where('product_id', $id)
                ->where('variant_id', $variantId)
                ->get();
        }

        $isCustomVariantBom = true;
        if ($bom->isEmpty()) {
            $isCustomVariantBom = false;
            $bom = ProductRawMaterialBom::with(['rawMaterial', 'ingredientProduct'])
                ->where('product_id', $id)
                ->whereNull('variant_id')
                ->get();
        }

        foreach ($bom as $item) {
            $item->is_custom_variant_bom = $isCustomVariantBom;
            if ($item->rawMaterial) {
                $purchaseCost = (float)$item->rawMaterial->lastPurchaseCost();
                $factor = (float)($item->rawMaterial->conversion_factor ?? 1);
                $item->conversion_factor = $factor > 0 ? $factor : 1;
                $item->purchase_cost = $purchaseCost;
                $item->unit_cost = $purchaseCost;
            } elseif ($item->ingredientProduct) {
                $item->conversion_factor = 1;
                $item->purchase_cost = (float)($item->ingredientProduct->price ?? 0);
                $item->unit_cost = (float)($item->ingredientProduct->price ?? 0);
            } else {
                $item->conversion_factor = 1;
                $item->purchase_cost = 0;
                $item->unit_cost = 0;
            }
        }
        return response()->json($bom);
    }
}
