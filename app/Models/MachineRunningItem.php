<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MachineRunningItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty_produced' => 'float',
        'started_at'   => 'datetime',
        'ended_at'     => 'datetime',
    ];

    public function scopeRunning($query)
    {
        return $query->where('status', 'running');
    }

    public function machine()
    {
        return $this->belongsTo(ProductionMachine::class, 'machine_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function batch()
    {
        return $this->belongsTo(ProductionBatch::class, 'batch_id');
    }

    public function starter()
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function ender()
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    public function productLabel(): string
    {
        $var = $this->variant ? trim((string) ($this->variant->size_label ?: $this->variant->variant_name)) : '';
        return ($this->product->item_name ?? 'Unknown') . ($var !== '' ? ' (' . $var . ')' : '');
    }
}
