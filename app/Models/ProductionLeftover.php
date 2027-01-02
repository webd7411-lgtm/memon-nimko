<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionLeftover extends Model
{
    protected $guarded = [];

    protected $casts = [
        'leftover_date' => 'date',
        'qty'           => 'float',
        'used_qty'      => 'float',
        'qty_stock'     => 'float',
    ];

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_REUSED    = 'reused';
    public const STATUS_DISPOSED  = 'disposed';

    public const STATUSES = [
        self::STATUS_AVAILABLE => 'Available',
        self::STATUS_REUSED    => 'Reused',
        self::STATUS_DISPOSED  => 'Disposed',
    ];

    public const REASONS = [
        'production_remaining' => 'Production Remaining',
        'packing_remaining'    => 'Packing Remaining',
        'rejected'             => 'Rejected / QC',
        'wastage'              => 'Wastage',
        'other'                => 'Other',
    ];

    public static function generateLeftoverNo(): string
    {
        $prefix = 'LO-' . date('Ymd') . '-';
        $last = self::where('leftover_no', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last->leftover_no, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function batch()
    {
        return $this->belongsTo(ProductionBatch::class, 'batch_id');
    }

    public function productionEntry()
    {
        return $this->belongsTo(ProductionEntry::class, 'production_entry_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usages()
    {
        return $this->hasMany(ProductionLeftoverUsage::class, 'production_leftover_id');
    }

    public function remainingQty(): float
    {
        return max(0.0, round((float) $this->qty - (float) ($this->used_qty ?? 0), 3));
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst(str_replace('_', ' ', (string) $this->reason));
    }
}
