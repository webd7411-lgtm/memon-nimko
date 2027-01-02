<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionLeftoverUsage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty_used' => 'float',
    ];

    public function leftover()
    {
        return $this->belongsTo(ProductionLeftover::class, 'production_leftover_id');
    }

    public function productionEntry()
    {
        return $this->belongsTo(ProductionEntry::class, 'production_entry_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
