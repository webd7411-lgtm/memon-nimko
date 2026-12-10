<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepartmentPackingMaterialStock extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty'      => 'float',
        'avg_rate' => 'float',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function packingMaterial()
    {
        return $this->belongsTo(PackingMaterial::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
