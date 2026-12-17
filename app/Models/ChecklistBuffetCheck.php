<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChecklistBuffetCheck extends Model
{
    protected $fillable = [
        'restaurant_id',
        'section_id',
        'employee_id',
        'date',
        'scheduled_time',
        'scheduled_hour',
        'checked_at',
        'status',
        'verified_by',
        'verified_at',
        'verification_note',
    ];

    protected $casts = [
        'date' => 'date',
        'scheduled_time' => 'string',
        'scheduled_hour' => 'integer',
        'checked_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ChecklistSection::class, 'section_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ChecklistBuffetAnswer::class, 'buffet_check_id');
    }

    public function temperatures(): HasMany
    {
        return $this->hasMany(ChecklistBuffetTemperature::class, 'buffet_check_id');
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
