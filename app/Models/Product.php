<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\Stock;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Product extends Model
{
    use HasFactory, SoftDeletes;
    protected $guarded = [];

    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->where('is_active', true);
    }

    public function assignedDistributors()
    {
        return $this->belongsToMany(Distributor::class, 'distributor_products')->withTimestamps();
    }

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function scopeForShop($query)
    {
        return $query->whereNull('distributor_id');
    }

    public function scopeForDistributor($query, int $distributorId)
    {
        return $query->where('distributor_id', $distributorId);
    }

    public function defaultVariant()
    {
        return $this->hasOne(ProductVariant::class)->where('is_default', true);
    }

    public function allVariants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeDiscount()
    {
        return $this->hasOne(ProductDiscount::class, 'product_id')
            ->where('status', 1)
            ->where(function ($q) {
                $q->where('branch_id', active_branch_id())
                  ->orWhereNull('branch_id');
            });
    }

    public function discountProduct()
    {
        return $this->hasOne(ProductDiscount::class, 'product_id', 'id')
            ->where('status', 1)
            ->where(function ($q) {
                $q->where('branch_id', active_branch_id())
                  ->orWhereNull('branch_id');
            });
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function category_relation()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function sub_category_relation()
    {
        return $this->belongsTo(Subcategory::class, 'sub_category_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function stock()
    {
        return $this->hasOne(Stock::class)->orderByRaw('variant_id IS NULL DESC, id DESC');
    }

    public function baseStock()
    {
        $query = $this->hasOne(Stock::class, 'product_id')
            ->whereNull('variant_id')
            ->where(function($q) {
                $q->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
            });
        if (!is_all_branches()) {
            $query->where('branch_id', active_branch_id());
        }
        return $query;
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function distributorStocks()
    {
        return $this->hasMany(DistributorStock::class, 'product_id');
    }

    public function bom()
    {
        return $this->hasMany(ProductRawMaterialBom::class, 'product_id');
    }

    /**
     * Get real branch stock for a product or specific variant,
     * unifying base stock (variant_id IS NULL) with default variant stock consistently.
     * - For KG products:
     *   - When $variantId is specified: returns pack count for that variant.
     *   - When $variantId is null: returns total stock in grams (base grams + sum of variant packs * variant grams).
     * - For non-KG products: returns unit/pack count for the requested (or default) variant.
     */
    public function getBranchStock($variantId = null, $branchId = null, $warehouseId = null)
    {
        $branchId = $branchId ?? active_branch_id();
        $isKg = strtolower($this->unit_type ?? '') === 'kg';

        $applyWarehouseFilter = function ($q) use ($warehouseId) {
            if ($warehouseId) {
                $q->where('warehouse_id', $warehouseId);
            } else {
                $q->where(function ($wq) {
                    $wq->whereNull('warehouse_id')->orWhere('warehouse_id', 0);
                });
            }
        };

        $variants = $this->relationLoaded('variants') ? $this->variants : $this->variants()->get();

        if ($isKg) {
            if ($variantId) {
                $q = Stock::where('product_id', $this->id)
                    ->where('branch_id', $branchId)
                    ->where('variant_id', $variantId);
                $applyWarehouseFilter($q);
                return (float) $q->sum('qty');
            }

            // Return total KG stock in grams (base grams + variant packs converted to grams)
            $baseQ = Stock::where('product_id', $this->id)
                ->where('branch_id', $branchId)
                ->where(function ($sq) {
                    $sq->whereNull('variant_id')->orWhere('variant_id', 0);
                });
            $applyWarehouseFilter($baseQ);
            $totalGrams = (float) $baseQ->sum('qty');

            if ($variants && $variants->isNotEmpty()) {
                $varRowsQ = Stock::where('product_id', $this->id)
                    ->where('branch_id', $branchId)
                    ->whereNotNull('variant_id')
                    ->where('variant_id', '>', 0);
                $applyWarehouseFilter($varRowsQ);
                $varMap = $varRowsQ->selectRaw('variant_id, SUM(qty) as total_qty')
                    ->groupBy('variant_id')
                    ->pluck('total_qty', 'variant_id');

                foreach ($variants as $v) {
                    $vQty = (float) ($varMap[$v->id] ?? 0);
                    if ($vQty == 0) continue;
                    $vSize = (float) ($v->size_value ?? 0);
                    $vGrams = in_array(strtolower($v->size_unit ?? ''), ['g', 'gm', 'gram', 'grams'], true)
                        ? ($vSize > 0 ? $vSize : 1000)
                        : ($vSize > 0 ? $vSize * 1000 : 1000);
                    $totalGrams += $vQty * $vGrams;
                }
            }

            return $totalGrams;
        }

        if (!$variants || $variants->isEmpty()) {
            $q = Stock::where('product_id', $this->id)
                ->where('branch_id', $branchId);
            $applyWarehouseFilter($q);
            return (float) $q->sum('qty');
        }

        // Non-KG product with variants
        $defaultVariant = $variants->firstWhere('is_default', 1) ?? $variants->first();
        $variant = $variantId ? $variants->firstWhere('id', $variantId) : $defaultVariant;

        if (!$variant) {
            return 0.0;
        }

        $vStockQ = Stock::where('product_id', $this->id)
            ->where('branch_id', $branchId)
            ->where('variant_id', $variant->id);
        $applyWarehouseFilter($vStockQ);
        $stock = (float) $vStockQ->sum('qty');

        // Merge unallocated base product stock (variant_id IS NULL or 0) ONLY into the single canonical default variant
        if ($defaultVariant && $variant->id == $defaultVariant->id) {
            $baseStockQ = Stock::where('product_id', $this->id)
                ->where('branch_id', $branchId)
                ->where(function ($sq) {
                    $sq->whereNull('variant_id')->orWhere('variant_id', 0);
                });
            $applyWarehouseFilter($baseStockQ);
            $stock += (float) $baseStockQ->sum('qty');
        }

        return $stock;
    }

    /**
     * Automatically sync any unsynced base stocks into default variants (NON-KG products only).
     * KG products store bulk grams under variant_id IS NULL and must NEVER be merged into pack-count variant rows.
     */
    public static function autoSyncVariantStocks(): void
    {
        try {
            $hasUnsynced = Stock::where(function ($q) {
                    $q->whereNull('variant_id')->orWhere('variant_id', 0);
                })
                ->where('qty', '!=', 0)
                ->whereIn('product_id', function ($sq) {
                    $sq->select('pv.product_id')
                        ->from('product_variants as pv')
                        ->join('products as p', 'p.id', '=', 'pv.product_id')
                        ->whereNull('p.deleted_at')
                        ->where(function ($uq) {
                            $uq->whereNull('p.unit_type')->orWhere('p.unit_type', '!=', 'kg');
                        });
                })
                ->exists();

            if (!$hasUnsynced) {
                return;
            }

            self::runVariantStockSync();
        } catch (\Throwable $e) {
            Log::warning('autoSyncVariantStocks error: ' . $e->getMessage());
        }
    }

    /**
     * Merge legacy/base product stocks (variant_id is null/0) into default variants for NON-KG products only.
     */
    public static function runVariantStockSync(): void
    {
        $productsWithVariants = self::whereHas('variants')
            ->where(function ($q) {
                $q->whereNull('unit_type')->orWhere('unit_type', '!=', 'kg');
            })
            ->with('variants')
            ->get();

        foreach ($productsWithVariants as $product) {
            $defaultVariant = $product->variants->where('is_default', 1)->first() ?? $product->variants->first();
            if (!$defaultVariant) {
                continue;
            }

            // A. Update production_entry_items where variant_id is null or 0
            DB::table('production_entry_items')
                ->where('product_id', $product->id)
                ->where(function($q) {
                    $q->whereNull('variant_id')->orWhere('variant_id', 0)->orWhere('variant_id', '');
                })
                ->update(['variant_id' => $defaultVariant->id]);

            // B. Sync stocks table: transfer base stock (variant_id IS NULL or 0) to defaultVariant
            $baseStocks = Stock::where('product_id', $product->id)
                ->where(function($q) {
                    $q->whereNull('variant_id')->orWhere('variant_id', 0);
                })
                ->where('qty', '!=', 0)
                ->get();

            foreach ($baseStocks as $bStock) {
                $bQty = (float)$bStock->qty;
                if ($bQty == 0) continue;

                $variantStock = Stock::firstOrCreate(
                    [
                        'product_id'   => $product->id,
                        'variant_id'   => $defaultVariant->id,
                        'branch_id'    => $bStock->branch_id,
                        'warehouse_id' => $bStock->warehouse_id,
                    ],
                    [
                        'qty' => 0,
                    ]
                );

                $variantStock->qty += $bQty;
                $variantStock->save();

                // Reset base stock to 0
                $bStock->qty = 0;
                $bStock->save();
            }
        }
    }
}
