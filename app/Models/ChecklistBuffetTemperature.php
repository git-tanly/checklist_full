<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistBuffetTemperature extends Model
{
    protected $fillable = [
        'buffet_check_id',
        'food_name',
        'temperature',
        'sort_order',
    ];

    protected $casts = [
        'temperature' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function check(): BelongsTo
    {
        return $this->belongsTo(ChecklistBuffetCheck::class, 'buffet_check_id');
    }
}
