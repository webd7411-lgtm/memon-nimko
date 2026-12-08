<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public const TYPE_PRODUCTION = 'production';
    public const TYPE_PACKAGING  = 'packaging';
    public const TYPE_FINISHING  = 'finishing';
    public const TYPE_STORE      = 'store';
    public const TYPE_OTHER      = 'other';

    public const TYPES = [
        self::TYPE_PRODUCTION => 'Production',
        self::TYPE_PACKAGING  => 'Packaging',
        self::TYPE_FINISHING  => 'Finishing',
        self::TYPE_STORE      => 'Store',
        self::TYPE_OTHER      => 'Other',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rawMaterialStocks()
    {
        return $this->hasMany(DepartmentRawMaterialStock::class, 'department_id');
    }

    public function materialIssues()
    {
        return $this->hasMany(RawMaterialIssue::class, 'department_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }
}
