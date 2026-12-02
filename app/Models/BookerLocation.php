<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookerLocation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'latitude'        => 'float',
        'longitude'       => 'float',
        'accuracy'        => 'float',
        'speed'           => 'float',
        'battery_level'   => 'integer',
        'is_offline_sync' => 'boolean',
        'recorded_at'     => 'datetime',
    ];

    public function booker()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }
}
