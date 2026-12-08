<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepartmentRawMaterialStock extends Model
{
    protected $guarded = [];

    protected $casts = [
        'qty' => 'float',
        'avg_rate' => 'float',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
