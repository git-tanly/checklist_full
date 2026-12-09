<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistSection extends Model
{
    protected $fillable = [
        'restaurant_id',
        'name',
        'sort_order',
        'is_active',
        'is_buffet',
        'buffet_template_seeded_at',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_buffet' => 'boolean',
        'buffet_template_seeded_at' => 'datetime',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ChecklistQuestion::class, 'section_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ChecklistSubmission::class, 'section_id');
    }

    public function buffetChecks(): HasMany
    {
        return $this->hasMany(ChecklistBuffetCheck::class, 'section_id');
    }
}
