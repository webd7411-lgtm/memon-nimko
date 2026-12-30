<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    protected $fillable = [
        'name',
        'batch_weight_kg',
    ];

    public function items()
    {
        return $this->hasMany(RecipeItem::class);
    }
}
