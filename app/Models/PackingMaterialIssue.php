<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingMaterialIssue extends Model
{
    protected $guarded = [];

    protected $casts = [
        'issue_date'  => 'date',
        'total_qty'   => 'float',
        'total_value' => 'float',
    ];

    public static function generateIssueNo(): string
    {
        $prefix = 'PMI-' . date('Ymd') . '-';
        $last = self::where('issue_no', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last->issue_no, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function items()
    {
        return $this->hasMany(PackingMaterialIssueItem::class, 'issue_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
