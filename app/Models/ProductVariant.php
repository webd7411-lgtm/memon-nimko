<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductVariant extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Normalize comma-separated group codes into canonical ",code1,code2," format.
     */
    public static function normalizeGroupCode(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $parts = array_filter(
            array_map('trim', explode(',', $raw)),
            fn ($v) => $v !== ''
        );
        if (empty($parts)) {
            return null;
        }
        $unique = [];
        $seen = [];
        foreach ($parts as $part) {
            $key = mb_strtolower($part);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $part;
            }
        }
        return ',' . implode(',', $unique) . ',';
    }

    /**
     * Query scope to match variants containing an exact group code token.
     */
    public function scopeWhereGroupCode($query, string $code)
    {
        $clean = trim($code, " ,\t\n\r\0\x0B");
        if ($clean === '') {
            return $query->whereRaw('1 = 0');
        }
        return $query->whereRaw(
            "CONCAT(',', REPLACE(LOWER(COALESCE(group_code, '')), ' ', ''), ',') LIKE ?",
            ['%,' . mb_strtolower($clean) . ',%']
        );
    }

    /**
     * Query scope (OR) to match variants containing an exact group code token.
     */
    public function scopeOrWhereGroupCode($query, string $code)
    {
        $clean = trim($code, " ,\t\n\r\0\x0B");
        if ($clean === '') {
            return $query->orWhereRaw('1 = 0');
        }
        return $query->orWhereRaw(
            "CONCAT(',', REPLACE(LOWER(COALESCE(group_code, '')), ' ', ''), ',') LIKE ?",
            ['%,' . mb_strtolower($clean) . ',%']
        );
    }

    /**
     * Return array of individual group codes for this variant.
     */
    public function getGroupCodesAttribute(): array
    {
        if (empty($this->group_code)) {
            return [];
        }
        return array_values(array_filter(
            array_map('trim', explode(',', (string) $this->group_code)),
            fn ($v) => $v !== ''
        ));
    }

    protected $casts = [
        'size_value'      => 'float',
        'price'           => 'float',
        'wholesale_price' => 'float',
        'cost_price'      => 'float',
        'stock_qty'       => 'float',
        'is_default'      => 'boolean',
        'is_active'       => 'boolean',
        'expiry_date'     => 'date',
    ];

    public function setExpiryDateAttribute($value)
    {
        $this->attributes['expiry_date'] = (!empty($value) && trim((string)$value) !== '') ? $value : null;
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Convert kg to grams automatically
     * If size_unit is "kg", return grams equivalent
     */
    public function getGramsAttribute()
    {
        if ($this->size_unit === 'kg') {
            return $this->size_value * 1000;
        }
        return $this->size_value;
    }

    /**
     * Get display label automatically
     * e.g. "1 Pound - Rs 1000" or "500g - Rs 800"
     */
    public function getDisplayLabelAttribute()
    {
        $label = $this->size_label ?? $this->variant_name;
        return $label . ' - Rs ' . number_format($this->price);
    }

    public function stock()
    {
        $query = $this->hasOne(Stock::class, 'variant_id')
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
        return $this->hasMany(Stock::class, 'variant_id');
    }

    public function rawMaterialBoms()
    {
        return $this->hasMany(ProductRawMaterialBom::class, 'variant_id');
    }

    public function getBranchStock($branchId = null, $warehouseId = null)
    {
        $prod = $this->product;
        if (!$prod) {
            return (float)($this->stock_qty ?? 0);
        }
        return $prod->getBranchStock($this->id, $branchId, $warehouseId);
    }
}
