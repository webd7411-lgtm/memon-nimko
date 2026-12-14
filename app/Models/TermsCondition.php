<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TermsCondition extends Model
{
    protected $fillable = ['title', 'category', 'content', 'effective_date', 'is_active'];

    protected $casts = [
        'effective_date' => 'date',
        'is_active' => 'boolean',
    ];
}
