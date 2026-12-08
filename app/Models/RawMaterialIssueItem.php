<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawMaterialIssueItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'conversion_factor' => 'float',
        'qty'               => 'float',
        'qty_stock'         => 'float',
        'rate'              => 'float',
        'value'             => 'float',
    ];

    public function issue()
    {
        return $this->belongsTo(RawMaterialIssue::class, 'issue_id');
    }

    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }
}
