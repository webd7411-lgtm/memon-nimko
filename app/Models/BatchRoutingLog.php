<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchRoutingLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'moved_at'        => 'datetime',
        'qty_moved'       => 'float',
        'stock_qty_moved' => 'float',
        'stage_cost'      => 'float',
    ];

    public function batch()
    {
        return $this->belongsTo(ProductionBatch::class, 'batch_id');
    }

    public function container()
    {
        return $this->belongsTo(BatchContainer::class, 'container_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function mover()
    {
        return $this->belongsTo(User::class, 'moved_by');
    }

    public function fromDepartment()
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    public function toDepartment()
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
}
