<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionMachine extends Model
{
    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeNotInactive($query)
    {
        return $query->where('status', '!=', 'inactive');
    }

    public function activeBatches()
    {
        return $this->hasMany(ProductionBatch::class, 'machine_id')
            ->where('status', 'in_progress')
            ->where('qty_wip', '>', 0)
            ->orderByDesc('updated_at');
    }

    public function runningItems()
    {
        return $this->hasMany(MachineRunningItem::class, 'machine_id')
            ->where('status', 'running')
            ->orderBy('started_at');
    }

    public function batches()
    {
        return $this->hasMany(ProductionBatch::class, 'machine_id');
    }

    public function logs()
    {
        return $this->hasMany(BatchRoutingLog::class, 'machine_id')
            ->orderByDesc('moved_at')
            ->orderByDesc('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function defaultStageName(): ?string
    {
        return $this->default_stage_code
            ? ProductionStage::nameOf($this->default_stage_code)
            : null;
    }
}
