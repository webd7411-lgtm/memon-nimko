<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingMaterialIssueItem extends Model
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
        return $this->belongsTo(PackingMaterialIssue::class, 'issue_id');
    }

    public function packingMaterial()
    {
        return $this->belongsTo(PackingMaterial::class);
    }
}
